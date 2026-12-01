<?php
include "session.inc";
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), "", time() - 42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
}
session_destroy();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="5;url=login.php">
    <title>Logged Out | Plantify</title>
    <link rel="stylesheet" href="styles/style.css?v=logout-1">
</head>
<body class="login-page logout-page">
    <?php include "header.php"; ?>
    <main class="logout-card">
        <h1>Logout Successful</h1>
        <p>You have been logged out. You will return to the login page in 5 seconds.</p>
        <a class="logout-ok" href="login.php">OK</a>
    </main>
</body>
</html>