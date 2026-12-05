<?php
session_start();
require "connection.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$message = $_SESSION["profile_message"] ?? "";
$errors  = $_SESSION["profile_error"] ?? [];
if (!is_array($errors)) {
    $errors = [$errors];
}
$errors = array_filter($errors);
unset($_SESSION["profile_message"], $_SESSION["profile_error"]);

$stmt = mysqli_prepare($conn,
    "SELECT profile_picture, name, contact_number, address, username
     FROM `user` WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $_SESSION["user_id"]);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $profile_picture, $name, $contact_number, $address, $username);
$found = mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// The user's own enquiries and contributions.
$myEnquiries = [];
$myContributions = [];
try {
    $accountId = (int)$_SESSION["user_id"];
    $historyStmt = mysqli_prepare($conn, "SELECT comment, family, genus, species, created_at, admin_reply, replied_at FROM enquiry WHERE user_id = ? ORDER BY created_at DESC, id DESC");
    mysqli_stmt_bind_param($historyStmt, "i", $accountId);
    mysqli_stmt_execute($historyStmt);
    $myEnquiries = mysqli_fetch_all(mysqli_stmt_get_result($historyStmt), MYSQLI_ASSOC);
    mysqli_stmt_close($historyStmt);

    $historyStmt = mysqli_prepare($conn, "SELECT plantname, comments, status, created_at FROM contribute WHERE user_id = ? ORDER BY created_at DESC, id DESC");
    mysqli_stmt_bind_param($historyStmt, "i", $accountId);
    mysqli_stmt_execute($historyStmt);
    $myContributions = mysqli_fetch_all(mysqli_stmt_get_result($historyStmt), MYSQLI_ASSOC);
    mysqli_stmt_close($historyStmt);
} catch (Throwable $e) {
    // The user_id columns are added the first time any form page loads; until then the lists stay empty.
}
mysqli_close($conn);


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
				 alt="Profile picture of <?php echo htmlspecialchars($name); ?>">
		</div>

		<?php if ($message !== ""): ?>
			<p class="account-message"><?php echo htmlspecialchars($message); ?></p>
		<?php endif; ?>
		<?php if (!empty($errors)): ?>
			<div class="account-error">
				<ul>
					<?php foreach ($errors as $error): ?>
						<li><?php echo htmlspecialchars($error); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<form class="account-upload" action="profile_process.php" method="post" enctype="multipart/form-data">
			<label for="profile_picture">Change profile picture</label>
			<input type="hidden" name="form_type" value="picture">
			<input type="file" id="profile_picture" name="profile_picture"
				   accept="image/jpeg,image/png,image/gif,image/webp" required>
			<p class="account-upload-hint">JPG, PNG, GIF or WebP, up to 2 MB.</p>
			<button type="submit">Save picture</button>
		</form>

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

		<form class="account-upload" action="profile_process.php" method="post">
			<h3>Update contact details</h3>
			<input type="hidden" name="form_type" value="details">

			<label for="contact_number">Contact number</label>
			<input type="tel" id="contact_number" name="contact_number" maxlength="10"
				   pattern="\d{1,10}" title="Digits only, maximum 10 digits"
				   value="<?php echo htmlspecialchars($contact_number); ?>" required>

			<label for="address">Address</label>
			<input type="text" id="address" name="address" maxlength="100"
				   value="<?php echo htmlspecialchars($address); ?>" required>

			<button type="submit">Save details</button>
		</form>

		<form class="account-upload" action="profile_process.php" method="post">
			<h3>Change password</h3>
			<input type="hidden" name="form_type" value="password">

			<label for="current_password">Current password</label>
			<input type="password" id="current_password" name="current_password"
				   autocomplete="current-password" required>

			<label for="new_password">New password</label>
			<input type="password" id="new_password" name="new_password"
				   minlength="8" maxlength="20" autocomplete="new-password" required>

			<label for="confirm_password">Confirm new password</label>
			<input type="password" id="confirm_password" name="confirm_password"
				   minlength="8" maxlength="20" autocomplete="new-password" required>

			<button type="submit">Change password</button>
		</form>

		<section class="account-history" aria-labelledby="my-enquiries">
			<h3 id="my-enquiries">My enquiries</h3>
			<?php if (!$myEnquiries): ?>
				<p class="account-history-empty">You have not sent any enquiries yet. <a href="enquiry.php">Send an enquiry</a></p>
			<?php else: ?>
				<?php foreach ($myEnquiries as $item): ?>
					<article class="account-history-item">
						<p class="account-history-meta">
							<span><?php echo htmlspecialchars(date("j M Y", strtotime($item["created_at"]))); ?></span>
							<?php if (!empty($item["admin_reply"])): ?>
								<span class="account-status account-status-approved">Replied</span>
							<?php else: ?>
								<span class="account-status account-status-pending">Waiting for reply</span>
							<?php endif; ?>
						</p>
						<?php $plantInfo = trim(implode(" · ", array_filter([$item["family"], $item["genus"], $item["species"]]))); ?>
						<?php if ($plantInfo !== ""): ?><p class="account-history-plant"><?php echo htmlspecialchars($plantInfo); ?></p><?php endif; ?>
						<p><?php echo nl2br(htmlspecialchars($item["comment"] !== "" && $item["comment"] !== null ? $item["comment"] : "(No message)")); ?></p>
						<?php if (!empty($item["admin_reply"])): ?>
							<div class="account-history-reply">
								<strong>Reply from Plantify</strong>
								<p><?php echo nl2br(htmlspecialchars($item["admin_reply"])); ?></p>
							</div>
						<?php endif; ?>
					</article>
				<?php endforeach; ?>
			<?php endif; ?>
		</section>

		<section class="account-history" aria-labelledby="my-contributions">
			<h3 id="my-contributions">My contributions</h3>
			<?php if (!$myContributions): ?>
				<p class="account-history-empty">You have not contributed any plants yet. <a href="contribute_form.php#contribute-form">Contribute a plant</a></p>
			<?php else: ?>
				<?php foreach ($myContributions as $item): ?>
					<article class="account-history-item">
						<p class="account-history-meta">
							<span><?php echo htmlspecialchars(date("j M Y", strtotime($item["created_at"]))); ?></span>
							<span class="account-status account-status-<?php echo htmlspecialchars($item["status"]); ?>"><?php echo htmlspecialchars(ucfirst($item["status"])); ?></span>
						</p>
						<p class="account-history-plant"><?php echo htmlspecialchars($item["plantname"]); ?></p>
						<?php if (!empty($item["comments"])): ?><p><?php echo nl2br(htmlspecialchars($item["comments"])); ?></p><?php endif; ?>
					</article>
				<?php endforeach; ?>
			<?php endif; ?>
		</section>

		<p class="account-actions">
			<a class="account-button-secondary" href="index.php">Back to home</a>
			<a class="account-button-primary" href="logout.php">Log out</a>
		</p>
	</main>

	<?php include("footer.php"); ?>
</body>
</html>