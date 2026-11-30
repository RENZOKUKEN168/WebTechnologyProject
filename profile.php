<?php
session_start();
require "connection.php";

// Only logged-in users may see this page
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Load this user's details from the database (never the password)
$stmt = mysqli_prepare($conn,
    "SELECT profile_picture, name, contact_number, address, username
     FROM `user` WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $_SESSION["user_id"]);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $profile_picture, $name, $contact_number, $address, $username);
$found = mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);
mysqli_close($conn);

// The account no longer exists (for example it was deleted): end the session
if (!$found) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8"/>
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta name="description" content="Your Plantify profile" />
	<title>My Profile</title>
	<link rel="stylesheet" href="styles/style.css">
</head>
<body class="account-page">
	<?php include("header.php"); ?>

	<main class="account-card">
		<h2>My Profile</h2>
		<p class="form-intro">Your personal information</p>

		<div class="account-avatar-wrap">
			<img class="account-avatar"
				 src="<?php echo htmlspecialchars($profile_picture); ?>"
				 alt="Profile picture of <?php echo htmlspecialchars($name); ?>"
				 width="130" height="130">
		</div>

		<dl class="account-details">
			<div>
				<dt>Name</dt>
				<dd><?php echo htmlspecialchars($name); ?></dd>
			</div>
			<div>
				<dt>Contact number</dt>
				<dd><?php echo htmlspecialchars($contact_number); ?></dd>
			</div>
			<div>
				<dt>Address</dt>
				<dd><?php echo htmlspecialchars($address); ?></dd>
			</div>
			<div>
				<dt>Username</dt>
				<dd><?php echo htmlspecialchars($username); ?></dd>
			</div>
		</dl>

		<p class="account-actions">
			<a class="account-button-secondary" href="index.php">Back to home</a>
			<a class="account-button-primary" href="logout.php">Log out</a>
		</p>
	</main>

	<?php include("footer.php"); ?>
</body>
</html>