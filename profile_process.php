<?php
session_start();
require "connection.php";

// Only logged-in users can change their own account
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Only accept data sent from the profile forms
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: profile.php");
    exit;
}

// Always the logged-in user, never taken from the form
$user_id = (int) $_SESSION["user_id"];



// Profile picture
function change_picture($conn, $user_id)
{
    $upload_dir = "uploads/profile-pic/";
    $max_size   = 2 * 1024 * 1024;   // 2 MB
    $allowed    = [
        "image/jpeg" => "jpg",
        "image/png"  => "png",
        "image/gif"  => "gif",
        "image/webp" => "webp"
    ];

    // Check the upload itself
    if (!isset($_FILES["profile_picture"]) || $_FILES["profile_picture"]["error"] === UPLOAD_ERR_NO_FILE) {
        return ["", ["Please choose a picture to upload."]];
    }

    $file = $_FILES["profile_picture"];

    if ($file["error"] === UPLOAD_ERR_INI_SIZE || $file["error"] === UPLOAD_ERR_FORM_SIZE
        || $file["size"] > $max_size) {
        return ["", ["That picture is too large. The maximum size is 2 MB."]];
    }
    if ($file["error"] !== UPLOAD_ERR_OK) {
        return ["", ["The upload failed. Please try again."]];
    }

    // Check for image
    $info = @getimagesize($file["tmp_name"]);
    if ($info === false || !isset($allowed[$info["mime"]])) {
        return ["", ["The file must be a JPG, PNG, GIF or WebP image."]];
    }
    $extension = $allowed[$info["mime"]];

    // Move it into uploads/profile-pic/ with a safe, unique name
    if (!is_dir($upload_dir) && !mkdir($upload_dir, 0755, true)) {
        return ["", ["The upload folder could not be created."]];
    }

    $new_path = $upload_dir . "user" . $user_id . "_" . bin2hex(random_bytes(8)) . "." . $extension;

    if (!move_uploaded_file($file["tmp_name"], $new_path)) {
        return ["", ["The picture could not be saved. Please try again."]];
    }

    // Remember the new picture in the database
    try {
        // Find the old picture first so it can be deleted afterwards
        $stmt = mysqli_prepare($conn, "SELECT profile_picture FROM `user` WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $old_picture);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($conn, "UPDATE `user` SET profile_picture = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $new_path, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } catch (mysqli_sql_exception $e) {
        unlink($new_path);   // do not leave an unused file behind
        return ["", ["Your profile picture could not be updated. Please try again later."]];
    }

    // Delete the previous uploaded picture (never the default image)
    if (!empty($old_picture)
        && strpos($old_picture, $upload_dir) === 0
        && basename($old_picture) === substr($old_picture, strlen($upload_dir))
        && is_file($old_picture)) {
        unlink($old_picture);
    }

    // Update the session so the header and profile page show it straight away
    $_SESSION["profile_picture"] = $new_path;

    return ["Your profile picture has been updated.", []];
}

// Contact number and address
function change_details($conn, $user_id)
{
    $errors         = [];
    $contact_number = trim($_POST["contact_number"] ?? "");
    $address        = trim($_POST["address"] ?? "");

    if (!preg_match("/^\d{1,10}$/", $contact_number)) {
        $errors[] = "Contact number must contain digits only, maximum 10 digits.";
    }
    if ($address === "" || mb_strlen($address) > 100) {
        $errors[] = "Address is required and must be 100 characters or fewer.";
    }
    if (!empty($errors)) {
        return ["", $errors];
    }

    try {
        $stmt = mysqli_prepare($conn,
            "UPDATE `user` SET contact_number = ?, address = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssi", $contact_number, $address, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } catch (mysqli_sql_exception $e) {
        return ["", ["Your details could not be updated. Please try again later."]];
    }

    return ["Your contact details have been updated.", []];
}

// Password
function change_password($conn, $user_id)
{
    $errors           = [];
    $current_password = $_POST["current_password"] ?? "";
    $new_password     = $_POST["new_password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    if ($current_password === "") {
        $errors[] = "Please enter your current password.";
    }
    if (strlen($new_password) < 8 || strlen($new_password) > 20) {
        $errors[] = "New password must be between 8 and 20 characters.";
    }
    if ($new_password !== $confirm_password) {
        $errors[] = "New password and confirmation do not match.";
    }
    if ($new_password !== "" && $new_password === $current_password) {
        $errors[] = "New password must be different from your current password.";
    }
    if (!empty($errors)) {
        return ["", $errors];
    }

    try {
        // Check the current password against the stored hash
        $stmt = mysqli_prepare($conn, "SELECT password FROM `user` WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $stored_hash);
        $found = mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        if (!$found || !password_verify($current_password, $stored_hash)) {
            return ["", ["Your current password is incorrect."]];
        }

        // Save the new password as a hash
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "UPDATE `user` SET password = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $new_hash, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } catch (mysqli_sql_exception $e) {
        return ["", ["Your password could not be changed. Please try again later."]];
    }

    session_regenerate_id(true);
    return ["Your password has been changed.", []];
}



$form_type = $_POST["form_type"] ?? "";

if ($form_type === "picture") {
    [$message, $errors] = change_picture($conn, $user_id);
} elseif ($form_type === "details") {
    [$message, $errors] = change_details($conn, $user_id);
} elseif ($form_type === "password") {
    [$message, $errors] = change_password($conn, $user_id);
} else {
    $message = "";
    $errors  = ["Invalid request."];
}

mysqli_close($conn);

// Pass the result to profile.php, which shows it once
if (!empty($errors)) {
    $_SESSION["profile_error"] = $errors;
} else {
    $_SESSION["profile_message"] = $message;
}

header("Location: profile.php");
exit;
?>