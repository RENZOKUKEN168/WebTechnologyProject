<?php
include "session.inc";
// Already logged in: no need to register again.
if (!empty($_SESSION["user_id"])) {
    header("Location: " . (($_SESSION["role"] ?? "") === "admin" ? "admin.php" : "profile.php"));
    exit;
}
include "createdatabase_table.php";
require "connection.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// only accept data from the register.php
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: register.php");
    exit;
}

$firstname      = trim($_POST["firstname"] ?? "");
$lastname       = trim($_POST["lastname"] ?? "");
$phone          = trim($_POST["phone"] ?? "");
$username       = trim($_POST["username"] ?? "");
$password       = $_POST["password"] ?? "";          
$street_address = trim($_POST["street_address"] ?? "");
$city           = trim($_POST["city"] ?? "");
$state          = trim($_POST["state"] ?? "");
$postcode       = trim($_POST["postcode"] ?? "");

// server side validation
$errors = [];

if (!preg_match("/^[A-Za-z ]{1,25}$/", $firstname)) {
    $errors[] = "First name must be 1 to 25 alphabetic characters.";
}
if (!preg_match("/^[A-Za-z ]{1,25}$/", $lastname)) {
    $errors[] = "Last name must be 1 to 25 alphabetic characters.";
}
if (!preg_match("/^\d{1,10}$/", $phone)) {
    $errors[] = "Phone number must contain digits only, maximum 10 digits.";
}
if ($username === "" || mb_strlen($username) > 50) {
    $errors[] = "Username/email is required and must be 50 characters or fewer.";
}
if (strlen($password) < 8 || strlen($password) > 20) {
    $errors[] = "Password must be between 8 and 20 characters.";
}
if ($street_address === "" || mb_strlen($street_address) > 40) {
    $errors[] = "Street address is required and must be 40 characters or fewer.";
}
if ($city === "" || mb_strlen($city) > 20) {
    $errors[] = "City/Town is required and must be 20 characters or fewer.";
}
if (!preg_match("/^\d{5}$/", $postcode)) {
    $errors[] = "Postcode must be exactly 5 digits.";
}

if (strtolower($username) === "admin") {
    $errors[] = "That username is reserved.";
}

// checks if username is already taken
if (empty($errors)) {
    $check = mysqli_prepare($conn, "SELECT id FROM `user` WHERE username = ?");
    mysqli_stmt_bind_param($check, "s", $username);
    mysqli_stmt_execute($check);
    mysqli_stmt_store_result($check);
    if (mysqli_stmt_num_rows($check) > 0) {
        $errors[] = "That username/email is already registered. Please use another.";
    }
    mysqli_stmt_close($check);
}

// saves data to table
$success = false;

if (empty($errors)) {
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // user table
    $name    = $firstname . " " . $lastname;
    $address = $street_address . ", " . $city . ", " . $postcode . " " . $state;

    try {
    mysqli_begin_transaction($conn);

    // register table: everything EXCEPT username and password
    $stmt = mysqli_prepare($conn,
        "INSERT INTO register
            (firstname, lastname, phone, street_address, city, state, postcode)
            VALUES (?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sssssss",
        $firstname, $lastname, $phone, $street_address, $city, $state, $postcode);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // user table: name, contact number, address, username, password
    $stmt2 = mysqli_prepare($conn,
        "INSERT INTO `user` (name, contact_number, address, username, password, role)
            VALUES (?, ?, ?, ?, ?, 'user')");
    mysqli_stmt_bind_param($stmt2, "sssss",
        $name, $phone, $address, $username, $password_hash);
    mysqli_stmt_execute($stmt2);
    mysqli_stmt_close($stmt2);

    mysqli_commit($conn);
    $success = true;
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($conn);
        $errors[] = "Sorry, your registration could not be saved. Please try again later.";
    }
}

mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8"/>
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta name="description" content="Registration confirmation page" />
	<meta name="keywords" content="register, confirmation, plantify" />
	<title>Registration Confirmation Page</title>
	<link rel="stylesheet" href="styles/style.css">
</head>
<body class="register-page">
	<?php include("header.php"); ?>

		<main class="account-card">
		<?php if ($success): ?>

			<h2>Registration Successful</h2>
			<p class="form-intro">Welcome, <?php echo htmlspecialchars($firstname) . ' ' . htmlspecialchars($lastname); ?>. Your account has been registered.</p>

			<dl class="account-details">
				<div>
					<dt>Username</dt>
					<dd><?php echo htmlspecialchars($username); ?></dd>
				</div>
				<div>
					<dt>Phone number</dt>
					<dd><?php echo htmlspecialchars($phone); ?></dd>
				</div>
			</dl>

			<p class="account-actions">
				<a class="account-button-secondary" href="index.php">Back to home</a>
				<a class="account-button-primary" href="login.php">Sign in</a>
			</p>

		<?php else: ?>

			<h2>Registration Failed</h2>
			<p class="form-intro">Please fix the following and try again.</p>

			<div class="account-error">
				<ul>
					<?php foreach ($errors as $error): ?>
						<li><?php echo htmlspecialchars($error); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>

			<p class="account-actions">
				<a class="account-button-primary" href="register.php">Back to the registration form</a>
			</p>

		<?php endif; ?>
	</main>

	<?php include("footer.php"); ?>
</body>
</html>