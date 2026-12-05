<?php
/**
 * Filename: user4.php
 * Author: Suvasis Giri (106759735)
 * Purpose: Individual developer profile page for Suvasis Giri 
 */
include "session.inc";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Individual developer profile page for Suvasis Giri on Plantify.">
    <meta name="keywords" content="Plantify, user profile, Suvasis Giri, developer">
    <meta name="author" content="Suvasis Giri">
    <title>User 4 Profile - Suvasis Giri | Plantify</title>

    <link rel="stylesheet" href="styles/style.css">
</head>

<body class="contribute-page user-page">

    <!-- Shared Navigation Header -->
    <?php include("header.php"); ?>

    <!-- Main User Profile Content -->
    <main class="explore-main classification-main">
        <!-- Side Profile Rail Navigation -->
        <aside class="userprofile-rail" id="rail">
            <p class="userprofile-title">User Profile<br>Levels</p>

            <nav aria-label="User Profile pages">
                <a href="user1.php">User 1</a>
                <a href="user2.php">User 2</a>
                <a href="user3.php">User 3</a>
                <a href="user4.php" aria-current="page">User 4</a>
            </nav>
        </aside>

        <!-- Profile Summary and Personal Details Table -->
        <section class="userprofile-content">
            <h1>User Profile</h1>

            <section class="profile-summary">
                <p class="profile-name">Suvasis Giri</p>
                <img class="profile-photo" src="images/user/User4.jpeg" alt="Photo of Suvasis Giri">
                <p><strong>Student Number:</strong> 106759735</p>
                <p class="course"><strong>Course:</strong> Bachelor of Computer Science in Software Development</p>
            </section>

            <section class="personal-profile">
                <h2>Personal Profile</h2>

                <table class="profile-table" id="profile-table">
                    <thead>
                        <tr>
                            <th>Information</th>
                            <th>About Me</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Demographic Information</td>
                            <td>Hey, I'm Suvasis, currently pursuing to enter the realms of Computer Science and hopefully not end up homeless. The reason why I dived into this realm is because of tech videos and software obsession during lockdown. Until then, I feel free as a bird!!</td>
                        </tr>
                        <tr>
                            <td>Hometown</td>
                            <td>Kathmandu, Nepal</td>
                        </tr>
                        <tr>
                            <td>Hobbies</td>
                            <td>Speedrun Minecraft, read Manga, flipbooks and traveling to new areas.</td>
                        </tr>
                        <tr>
                            <td>Fun Facts</td>
                            <td>I enjoy finding the best food deals, sometimes probably more than I should.</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2">
                                For more information <a class="email-button" id="email-button" href="mailto:suvasisgiri.10@gmail.com">Email Me</a>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </section>
        </section>
    </main>

    <?php include("footer.php"); ?>

</body>

</html>