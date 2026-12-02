<?php
/*
    A visitor who submits the enquiry form too many times in a short period has access to the whole site disabled for a while
*/

const SPAM_MAX_ATTEMPTS   = 3;
const SPAM_WINDOW_SECONDS = 300;   // within this many seconds (5 minutes)
const SPAM_BLOCK_SECONDS  = 600;   // how long access is disabled (10 minutes)

// The visitor's IP address, as seen by the web server
function spam_client_ip()
{
    return $_SERVER["REMOTE_ADDR"] ?? "unknown";
}

// Opens its own database connection (pages may already have closed theirs)
function spam_connect()
{
    include_once __DIR__ . "/createdatabase_table.php";   // makes sure the database and spam_block table exist
    require __DIR__ . "/connection.php";                  // gives this function its own $conn
    return $conn;
}

// Reads this IP address's record, or null if it has none
function spam_get_row($conn, $ip)
{
    $stmt = mysqli_prepare($conn,
        "SELECT attempts, window_start, blocked_until FROM spam_block WHERE ip = ?");
    mysqli_stmt_bind_param($stmt, "s", $ip);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $attempts, $windowStart, $blockedUntil);
    $found = mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    if (!$found) {
        return null;
    }
    return [
        "attempts"      => (int) $attempts,
        "window_start"  => (int) $windowStart,
        "blocked_until" => (int) $blockedUntil
    ];
}

// Seconds this visitor is still blocked for (0 = not blocked)
function spam_seconds_left()
{
    try {
        $conn = spam_connect();
        $row  = spam_get_row($conn, spam_client_ip());
        mysqli_close($conn);

        if ($row && $row["blocked_until"] > time()) {
            return $row["blocked_until"] - time();
        }
    } catch (Throwable $e) {
        // if anything goes wrong, never lock visitors out
    }
    return 0;
}

// Call once for every enquiry submission.
// Returns the seconds the visitor is blocked for (0 = submission allowed).
function spam_record_attempt()
{
    try {
        $conn = spam_connect();
        $ip   = spam_client_ip();
        $now  = time();
        $row  = spam_get_row($conn, $ip);

        // Already blocked: stay blocked
        if ($row && $row["blocked_until"] > $now) {
            mysqli_close($conn);
            return $row["blocked_until"] - $now;
        }

        // Start a new counting window if there is none, it has run out, or an old block has ended
        if (!$row || $row["blocked_until"] > 0 || $now - $row["window_start"] > SPAM_WINDOW_SECONDS) {
            $attempts    = 1;
            $windowStart = $now;
        } else {
            $attempts    = $row["attempts"] + 1;
            $windowStart = $row["window_start"];
        }

        // Too many submissions in the window: disable access
        $blockedUntil = 0;
        if ($attempts > SPAM_MAX_ATTEMPTS) {
            $blockedUntil = $now + SPAM_BLOCK_SECONDS;
        }

        $stmt = mysqli_prepare($conn,
            "REPLACE INTO spam_block (ip, attempts, window_start, blocked_until) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "siii", $ip, $attempts, $windowStart, $blockedUntil);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        mysqli_close($conn);

        return $blockedUntil > 0 ? SPAM_BLOCK_SECONDS : 0;
    } catch (Throwable $e) {
        return 0;   // if anything goes wrong, never lock visitors out
    }
}

// Shows the "access disabled" message and stops the page.
// $fullPage is true when nothing has been sent to the browser yet,
// and false when it is called from header.php (the page has already started).
function spam_show_block_page($secondsLeft, $fullPage)
{
    $minutes = max(1, (int) ceil($secondsLeft / 60));
    $unit    = ($minutes === 1) ? "minute" : "minutes";

    if (!headers_sent()) {
        http_response_code(429);
        header("Retry-After: " . (int) $secondsLeft);
    }

    if ($fullPage) {
        echo '<!DOCTYPE html>';
        echo '<html lang="en"><head>';
        echo '<meta charset="utf-8">';
        echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
        echo '<title>Access Disabled</title>';
        echo '<link rel="stylesheet" href="styles/style.css">';
        echo '</head><body>';
    }

    echo '<main class="spam-block">';
    echo '<h1>Access temporarily disabled</h1>';
    echo '<p>We received too many enquiry submissions from your connection in a short time, ';
    echo 'so access to Plantify has been disabled for a while.</p>';
    echo '<p>Please try again in about ' . $minutes . ' ' . $unit . '.</p>';
    echo '</main>';
    echo '</body></html>';
    exit;
}
?>