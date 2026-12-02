<?php
include "session.inc";
if (($_SESSION["role"] ?? "") !== "admin" || empty($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require "connection.php";
mysqli_report(MYSQLI_REPORT_OFF);

// Work out whether this admin signed in from the admin table (full rights)
// or was promoted from the user table (view only).
if (!isset($_SESSION["auth_source"])) {
    $sourceCheck = mysqli_prepare($conn, "SELECT username FROM admin WHERE username = ? LIMIT 1");
    if ($sourceCheck) {
        $sessionUsername = (string)($_SESSION["username"] ?? "");
        mysqli_stmt_bind_param($sourceCheck, "s", $sessionUsername);
        mysqli_stmt_execute($sourceCheck);
        $_SESSION["auth_source"] = mysqli_fetch_assoc(mysqli_stmt_get_result($sourceCheck)) ? "admin_table" : "user_table";
    }
}
$isFullAdmin = ($_SESSION["auth_source"] ?? "") === "admin_table";

function memberEscape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function memberRedirect(string $message): void
{
    header("Location: view_member.php?message=" . urlencode($message));
    exit;
}

if (empty($_SESSION["admin_csrf"])) {
    $_SESSION["admin_csrf"] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION["admin_csrf"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!isset($_POST["csrf_token"]) || !hash_equals($csrf, (string)$_POST["csrf_token"])) {
        http_response_code(400);
        exit("Invalid form token. Return to the <a href='view_member.php'>members page</a> and try again.");
    }
    if (!$isFullAdmin) {
        memberRedirect("You do not have permission to manage member accounts.");
    }

    $action = (string)($_POST["action"] ?? "");
    $id = (int)($_POST["id"] ?? 0);

    if ($action === "save") {
        $name     = trim((string)($_POST["name"] ?? ""));
        $contact  = trim((string)($_POST["contact_number"] ?? ""));
        $address  = trim((string)($_POST["address"] ?? ""));
        $username = trim((string)($_POST["username"] ?? ""));
        $password = (string)($_POST["password"] ?? "");
        $role     = (($_POST["role"] ?? "user") === "admin") ? "admin" : "user";
        $creating = ($id === 0);

        if (!preg_match("/^[A-Za-z ]{1,51}$/", $name)) {
            memberRedirect("Name must be 1 to 51 letters or spaces.");
        }
        if (!preg_match("/^[0-9]{1,10}$/", $contact)) {
            memberRedirect("Contact number must be digits only, maximum 10.");
        }
        if ($address === "" || mb_strlen($address) > 100) {
            memberRedirect("Address is required and must be 100 characters or fewer.");
        }
        if ($username === "" || mb_strlen($username) > 50) {
            memberRedirect("Username is required and must be 50 characters or fewer.");
        }
        if (($creating && $password === "") || ($password !== "" && (strlen($password) < 8 || strlen($password) > 20))) {
            memberRedirect("Password must be 8 to 20 characters.");
        }

        // The username must not clash with a website administrator account.
        $adminCheck = mysqli_prepare($conn, "SELECT id FROM admin WHERE LOWER(username) = LOWER(?) LIMIT 1");
        mysqli_stmt_bind_param($adminCheck, "s", $username);
        mysqli_stmt_execute($adminCheck);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($adminCheck))) {
            memberRedirect("That username is reserved.");
        }

        if ($creating) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO `user` (name, contact_number, address, username, password, role) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssssss", $name, $contact, $address, $username, $hash, $role);
        } elseif ($password !== "") {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "UPDATE `user` SET name=?, contact_number=?, address=?, username=?, password=?, role=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, "ssssssi", $name, $contact, $address, $username, $hash, $role, $id);
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE `user` SET name=?, contact_number=?, address=?, username=?, role=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, "sssssi", $name, $contact, $address, $username, $role, $id);
        }

        if (!mysqli_stmt_execute($stmt)) {
            memberRedirect(mysqli_errno($conn) === 1062 ? "That username is already in use." : "The account could not be saved.");
        }
        memberRedirect($creating ? "Account created." : "Account updated.");
    } elseif ($action === "delete") {
        $stmt = mysqli_prepare($conn, "DELETE FROM `user` WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) !== 1) {
            memberRedirect("That account could not be deleted.");
        }
        memberRedirect("Account deleted.");
    } else {
        memberRedirect("Choose a valid action.");
    }
}

$message = (string)($_GET["message"] ?? "");
$editing = null;
if ($isFullAdmin && isset($_GET["edit"])) {
    $editId = (int)$_GET["edit"];
    $stmt = mysqli_prepare($conn, "SELECT id, name, contact_number, address, username, role FROM `user` WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $editId);
    mysqli_stmt_execute($stmt);
    $editing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
}
$showForm = $isFullAdmin && ($editing || isset($_GET["new"]));
$members = mysqli_query($conn, "SELECT id, name, contact_number, address, username, role FROM `user` ORDER BY id DESC");
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Members | Plantify Admin</title>
    <link rel="stylesheet" href="styles/style.css?v=admin-members-crud-1">
    <style>
        /* Add / edit user form: one field per row */
        body.admin-page .admin-shell form.admin-form {
            display: grid !important;
            grid-template-columns: 1fr !important;
            gap: 18px !important;
            max-width: 560px;
        }
        body.admin-page .admin-shell form.admin-form label {
            display: flex !important;
            flex-direction: column;
            gap: 6px;
            width: 100%;
            margin: 0;
        }
        body.admin-page .admin-shell form.admin-form input,
        body.admin-page .admin-shell form.admin-form select,
        body.admin-page .admin-shell form.admin-form textarea {
            width: 100% !important;
            box-sizing: border-box;
            margin: 0;
        }
        body.admin-page .admin-shell form.admin-form .admin-actions {
            display: flex; gap: 14px; align-items: center;
        }
    </style>
</head>
<body class="admin-page">
<?php include "admin_header.php"; ?>
<main class="admin-shell">
    <h1>Members</h1>
    <p>Create, view, edit and delete member accounts.</p>
    <?php if ($message !== ""): ?><p class="admin-message" role="status"><?= memberEscape($message) ?></p><?php endif; ?>

    <section class="admin-card member-management">
        <div class="admin-section-heading">
            <h2>User accounts</h2>
            <?php if ($isFullAdmin): ?><a class="admin-button" href="view_member.php?new=1">Add user</a><?php endif; ?>
        </div>
        <?php if (!$isFullAdmin): ?>
            <p class="admin-error">You can view members but do not have permission to change them.</p>
        <?php endif; ?>

        <?php if ($showForm): ?>
            <form class="admin-form" method="post" action="view_member.php">
                <input type="hidden" name="csrf_token" value="<?= memberEscape($csrf) ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int)($editing["id"] ?? 0) ?>">
                <label>Name<input name="name" maxlength="51" pattern="[A-Za-z ]+" required value="<?= memberEscape($editing["name"] ?? "") ?>"></label>
                <label>Contact number<input name="contact_number" maxlength="10" pattern="[0-9]{1,10}" required value="<?= memberEscape($editing["contact_number"] ?? "") ?>"></label>
                <label>Address<input name="address" maxlength="100" required value="<?= memberEscape($editing["address"] ?? "") ?>"></label>
                <label>Username<input name="username" maxlength="50" required value="<?= memberEscape($editing["username"] ?? "") ?>"></label>
                <label><?= $editing ? "New password (leave blank to keep it)" : "Password" ?>
                    <input type="password" name="password" minlength="8" maxlength="20" autocomplete="new-password" <?= $editing ? "" : "required" ?>></label>
                <label>Permission
                    <select name="role">
                        <option value="user" <?= ($editing["role"] ?? "user") === "user" ? "selected" : "" ?>>Member</option>
                        <option value="admin" <?= ($editing["role"] ?? "") === "admin" ? "selected" : "" ?>>Admin (view only)</option>
                    </select>
                </label>
                <div class="admin-actions">
                    <button type="submit"><?= $editing ? "Save account" : "Add account" ?></button>
                    <a href="view_member.php">Cancel</a>
                </div>
            </form>
        <?php endif; ?>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Name</th><th>Username</th><th>Contact</th><th>Address</th><th>Permission</th><th>Actions</th></tr></thead>
                <tbody>
                <?php if ($members && mysqli_num_rows($members)): ?>
                    <?php while ($m = mysqli_fetch_assoc($members)): ?>
                        <tr>
                            <td><?= memberEscape($m["name"]) ?></td>
                            <td><?= memberEscape($m["username"]) ?></td>
                            <td><?= memberEscape($m["contact_number"]) ?></td>
                            <td><?= memberEscape($m["address"]) ?></td>
                            <td><?= $m["role"] === "admin" ? "Admin" : "Member" ?></td>
                            <td class="admin-row-actions">
                                <?php if ($isFullAdmin): ?>
                                    <a href="view_member.php?edit=<?= (int)$m["id"] ?>">Edit</a>
                                    <a href="view_member.php?confirm_delete=<?= (int)$m["id"] ?>">Delete</a>
                                <?php else: ?>
                                    <small>View only</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6">No members found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($isFullAdmin && isset($_GET["confirm_delete"])): $deleteId = (int)$_GET["confirm_delete"]; ?>
            <div class="admin-confirm">
                <p>Delete user account #<?= $deleteId ?>? This cannot be undone.</p>
                <form method="post" action="view_member.php">
                    <input type="hidden" name="csrf_token" value="<?= memberEscape($csrf) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $deleteId ?>">
                    <button class="admin-danger" type="submit">Confirm delete</button>
                    <a href="view_member.php">Cancel</a>
                </form>
            </div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>