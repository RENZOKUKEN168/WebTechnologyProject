<?php
    include "session.inc";
    include "createdatabase_table.php";
    require "connection.php";
    mysqli_report(MYSQLI_REPORT_OFF);
    include "enquiry_options.inc";

    // Prefill the form from the logged-in user's account (they can still change it).
    $prefill = ["first" => "", "last" => "", "email" => "", "phone" => ""];
    if (($_SESSION["auth_source"] ?? "") === "user_table") {
        $userStmt = mysqli_prepare($conn, "SELECT name, contact_number, username FROM `user` WHERE id = ?");
        if ($userStmt) {
            $accountId = (int)$_SESSION["user_id"];
            mysqli_stmt_bind_param($userStmt, "i", $accountId);
            mysqli_stmt_execute($userStmt);
            mysqli_stmt_bind_result($userStmt, $accountName, $accountPhone, $accountUsername);
            if (mysqli_stmt_fetch($userStmt)) {
                $nameParts = explode(" ", trim((string)$accountName), 2);
                $prefill["first"] = $nameParts[0];
                $prefill["last"] = $nameParts[1] ?? "";
                $prefill["phone"] = (string)$accountPhone;
                if (filter_var($accountUsername, FILTER_VALIDATE_EMAIL)) $prefill["email"] = $accountUsername;
            }
            mysqli_stmt_close($userStmt);
        }
    }

    // Family, genus and species options. Each genus/species option is tagged with its parent,
    // and the CSS rules below hide the ones that do not belong to the current choice (no JavaScript).
    $familyOptions = "";
    $genusOptions = "";
    $speciesOptions = "";
    $filterCss = "";
    foreach ($enquiryPlants as $familyName => $genera) {
        $familyAttr = htmlspecialchars($familyName, ENT_QUOTES, "UTF-8");
        $familyOptions .= "<option value=\"$familyAttr\">$familyAttr</option>";
        $filterCss .= ".enquiry-form:has(#family option[value=\"$familyAttr\"]:checked) #genus option[data-family]:not([data-family=\"$familyAttr\"]) { display: none; }\n";
        foreach ($genera as $genusName => $speciesList) {
            $genusAttr = htmlspecialchars($genusName, ENT_QUOTES, "UTF-8");
            $genusOptions .= "<option value=\"$genusAttr\" data-family=\"$familyAttr\">$genusAttr</option>";
            $filterCss .= ".enquiry-form:has(#genus option[value=\"$genusAttr\"]:checked) #species option[data-genus]:not([data-genus=\"$genusAttr\"]) { display: none; }\n";
            foreach ($speciesList as $speciesName) {
                $speciesAttr = htmlspecialchars($speciesName, ENT_QUOTES, "UTF-8");
                $speciesOptions .= "<option value=\"$speciesAttr\" data-genus=\"$genusAttr\">$speciesAttr</option>";
            }
        }
    }
    ?>

<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta name="description" content="Demonstrates some basic HTML form elements" />
	<meta name="keywords" content="HTML, Form, tags" />
	<meta name="author" content="Chin Jii Ann"  />
	<link rel="stylesheet" href="styles/style.css?v=enquiry-popup-1">
	<title>Enquiry Form</title>
	<style>
		/* Genera stays locked until a family is chosen, Species until a genus is chosen. */
		.enquiry-form:has(#family option[value=""]:checked) #genus,
		.enquiry-form:has(#genus option[value=""]:checked) #species { pointer-events: none; background-color: #f1f4f0; color: #7a8a7e; }
		/* "Other" has no listed genera or species. */
		.enquiry-form:has(#family option[value="other"]:checked) #genus option[data-family],
		.enquiry-form:has(#genus option[value="other"]:checked) #species option[data-genus] { display: none; }
<?= $filterCss ?>
	</style>
</head>
<body class="enquiry-page"> 
	 <?php
        include("header.php");
        ?>
	<form id="form" method="post" action="enquiry_process.php" class="enquiry-form">
		<h2>Got any enquiries?<br>Please drop them below.</h2>
		<fieldset>
			<legend>Username</legend>
			<p>
				<label for="firstname">First Name*</label>
				<input type="text" id="firstname" name="firstname" maxlength="25" pattern="[A-Za-z ]+" title="Use alphabetic characters only." placeholder="Enter your first name" value="<?= htmlspecialchars($prefill["first"], ENT_QUOTES, "UTF-8") ?>" required>
				<label for="lastname">Last Name*</label>
				<input type="text" id="lastname" name="lastname" maxlength="25" pattern="[A-Za-z ]+" title="Use alphabetic characters only." placeholder="Enter your last name" value="<?= htmlspecialchars($prefill["last"], ENT_QUOTES, "UTF-8") ?>" required>
			</p>
			<p>
				<label for="email">Email Address*</label>
				<input type="email" id="email" name="email" placeholder="example@gmail.com" value="<?= htmlspecialchars($prefill["email"], ENT_QUOTES, "UTF-8") ?>" required>
			</p>
			<p>
				<label for="phone">Phone Number*</label>
				<input type="tel" id="phone" name="phone" maxlength="11" pattern="[0-9]{10,11}" title="Enter 10 or 11 digits, no spaces or hyphens." placeholder="e.g. 0123456789" value="<?= htmlspecialchars($prefill["phone"], ENT_QUOTES, "UTF-8") ?>" required>
			</p>
		</fieldset>
		<fieldset>
			<legend>Enquiry</legend>
			<p>
				<label for="family">Family</label>
				<select id="family" name="family">
					<option value="">Please select</option><?= $familyOptions ?><option value="other">Other</option>
				</select>
				<label for="genus">Genera</label>
				<select id="genus" name="genus">
					<option value="">Please select</option><?= $genusOptions ?><option value="other">Other</option>
				</select>
				<label for="species">Species</label>
				<select id="species" name="species">
					<option value="">Please select</option><?= $speciesOptions ?><option value="other">Other</option>
				</select>
			</p>
		</fieldset>
		<label for="comment">Comment</label><br>
		<textarea id="comment" name="comment" placeholder="Write your enquiry here..." rows="6" cols="60"></textarea>
		<input type="submit" value="Submit">
		<input type="reset" value="Reset">
	</form>
	<?php
        include("footer.php");
        ?>
</body>
</html>
