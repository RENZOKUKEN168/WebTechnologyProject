<?php
session_start();
require "connection.php";

// Only logged-in users can change a profile picture
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Only accept data sent from the upload form
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: profile.php");
    exit;
}

$upload_dir = "uploads/profile-pic/";
$max_size   = 2 * 1024 * 1024;   // 2 MB
$allowed    = [
    "image/jpeg" => "jpg",
    "image/png"  => "png",
    "image/gif"  => "gif",
    "image/webp" => "webp"
];

// Save an error message and go back to the profile page
function fail($message) {
    $_SESSION["profile_error"] = $message;
    header("Location: profile.php");
    exit;
}

// ---------- 1. Check the upload itself ----------
if (!isset($_FILES["profile_picture"]) || $_FILES["profile_picture"]["error"] === UPLOAD_ERR_NO_FILE) {
    fail("Please choose a picture to upload.");
}

$file = $_FILES["profile_picture"];

if ($file["error"] === UPLOAD_ERR_INI_SIZE || $file["error"] === UPLOAD_ERR_FORM_SIZE) {
    fail("That picture is too large. The maximum size is 2 MB.");
}
if ($file["error"] !== UPLOAD_ERR_OK) {
    fail("The upload failed. Please try again.");
}
if ($file["size"] > $max_size) {
    fail("That picture is too large. The maximum size is 2 MB.");
}

// ---------- 2. Check it is really an image (not just named like one) ----------
$info = @getimagesize($file["tmp_name"]);
if ($info === false || !isset($allowed[$info["mime"]])) {
    fail("The file must be a JPG, PNG, GIF or WebP image.");
}
$extension = $allowed[$info["mime"]];

// ---------- 3. Move it into uploads/profile-pic/ with a safe, unique name ----------
if (!is_dir($upload_dir) && !mkdir($upload_dir, 0755, true)) {
    fail("The upload folder could not be created.");
}

$new_name = "user" . (int) $_SESSION["user_id"] . "_" . bin2hex(random_bytes(8)) . "." . $extension;
$new_path = $upload_dir . $new_name;

if (!move_uploaded_file($file["tmp_name"], $new_path)) {
    fail("The picture could not be saved. Please try again.");
}

// ---------- 4. Remember the new picture in the database ----------
try {
    // Find the old picture first so it can be deleted afterwards
    $stmt = mysqli_prepare($conn, "SELECT profile_picture FROM `user` WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $_SESSION["user_id"]);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $old_picture);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn, "UPDATE `user` SET profile_picture = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $new_path, $_SESSION["user_id"]);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
    unlink($new_path);   // do not leave an unused file behind
    fail("Your profile picture could not be updated. Please try again later.");
}

mysqli_close($conn);

// ---------- 5. Delete the previous uploaded picture (never the default image) ----------
if (!empty($old_picture)
    && strpos($old_picture, $upload_dir) === 0
    && basename($old_picture) === substr($old_picture, strlen($upload_dir))
    && is_file($old_picture)) {
    unlink($old_picture);
}

// Update the session so the header and profile page show it straight away
$_SESSION["profile_picture"] = $new_path;
$_SESSION["profile_message"] = "Your profile picture has been updated.";

header("Location: profile.php");
exit;
?>