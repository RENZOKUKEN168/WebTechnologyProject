<?php
	include "session.inc";
	?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta name="description" content="Demonstrates some basic HTML form elements" />
	<meta name="keywords" content="HTML, Form, tags" />
	<meta name="author" content="Chin Jii Ann"  />
	<link rel="stylesheet" href="styles/style.css">
	<title>About Us</title>
</head>
<body class="aboutus-page">
    <?php
        include("header.php");
        ?>
    <section class="user-profile">
    <h1>User Profile</h1>
    <div class="user-list">

        <div class="user">
            <a class="user-flip" href="user1.php" aria-label="View Darren Chong Khai Chen's profile">
                <span class="user-flip-inner">
                    <img class="user-flip-front" src="images/user/user1.jpeg" alt="Photo of Darren Chong Khai Chen">
                    <span class="user-flip-back" aria-hidden="true">Darren Chong Khai Chen<small>View profile</small></span>
                </span>
            </a>
            <h2>Darren Chong Khai Chen</h2>
        </div>

        <div class="user">
            <a class="user-flip" href="user2.php" aria-label="View Chin Jii Ann's profile">
                <span class="user-flip-inner">
                    <img class="user-flip-front" src="images/user/user2.jpeg" alt="Photo of Chin Jii Ann">
                    <span class="user-flip-back" aria-hidden="true">Chin Jii Ann<small>View profile</small></span>
                </span>
            </a>
            <h2>Chin Jii Ann</h2>
        </div>

        <div class="user">
            <a class="user-flip" href="user3.php" aria-label="View Tiaw Le-San's profile">
                <span class="user-flip-inner">
                    <img class="user-flip-front" src="images/user/user3.jpeg" alt="Photo of Tiaw Le-San">
                    <span class="user-flip-back" aria-hidden="true">Tiaw Le-San<small>View profile</small></span>
                </span>
            </a>
            <h2>Tiaw Le-San</h2>
        </div>

        <div class="user">
            <a class="user-flip" href="user4.php" aria-label="View Suvasis Giri's profile">
                <span class="user-flip-inner">
                    <img class="user-flip-front" src="images/user/User4.jpeg" alt="Photo of Suvasis Giri">
                    <span class="user-flip-back" aria-hidden="true">Suvasis Giri<small>View profile</small></span>
                </span>
            </a>
            <h2>Suvasis Giri</h2>
        </div>
    </div>
</section>
    <?php
        include("footer.php");
        ?>
</body>
</html>
