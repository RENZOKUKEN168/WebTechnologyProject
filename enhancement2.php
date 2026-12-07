<?php
    include "session.inc";
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="keywords" content="enhancement, PHP, MySQL, anti-spam, search, plant identification">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="PHP and MySQL enhancements that go beyond the specified requirements of Plantify.">
    <meta name="author" content="Chin Jii Ann">
    <title>PHP and MySQL Enhancements - Plantify</title>

    <link rel="stylesheet" href="styles/style.css">
</head>
<body class="enhancement-page">
    <?php
        include("header.php");
        ?>

    <section class="enhancement-format" id="top">
        <h1>PHP &amp; MySQL Enhancements</h1>
        <p>Below are the PHP / MySQL enhancements that go beyond the specified requirements. For each one we explain how it goes beyond the requirements and what a programmer needs to do to implement it.</p>
        <div class="ack-button">
            <a href="#anti-spam">Anti-Spam Feature</a>
            <a href="#plant-search">Plants Search Feature</a>
            <a href="#plant-identification">Plant Identification</a>
        </div>
    </section>

    <section class="enhancement-format" id="anti-spam">
        <h2>1. Anti-Spam Feature </h2>
        <ul>
            <li><strong>How it goes beyond the requirements:</strong>
                The specified enquiry form only saves what a visitor sends. With this enhancement the website also protects itself from spam. If the same visitor submits the enquiry form too many times in a short period (more than 3 submissions within 5 minutes), access to the whole website is disabled for that visitor for 10 minutes. The visitor sees an &ldquo;Access temporarily disabled&rdquo; page telling them how many minutes remain, and the server replies with HTTP status 429 and a <code>Retry-After</code> header. Administrators who are already logged in are not blocked.</li>
            <li><strong>What a programmer needs to do:</strong>
                <ol>
                    <li>Create a MySQL table <code>spam_block</code> with the columns <code>ip</code> (primary key), <code>attempts</code>, <code>window_start</code> and <code>blocked_until</code>. This is done in <code>createdatabase_table.php</code>.</li>
                    <li>Create <code>antispam.php</code> with the limits (maximum attempts, time window and block length) and functions to read the visitor's IP address (<code>$_SERVER["REMOTE_ADDR"]</code>), record an attempt with <code>REPLACE INTO</code>, return the seconds left on a block, and show the block page.</li>
                    <li>In <code>enquiry_process.php</code>, call <code>spam_record_attempt()</code> before the enquiry is validated and saved, and stop with the block page if it returns a number of seconds.</li>
                    <li>In <code>header.php</code>, which every page includes, call <code>spam_seconds_left()</code> and show the block page if the visitor is still blocked, so the whole website is disabled for the block period.</li>
                </ol>
            </li>
            <li>Applied to:
                <div class="ack-button">
                    <a href="enquiry.php#form">Enquiry form</a>
                    <a href="enhancement2.php#header">Site-wide header check</a>
                </div>
            </li>
            <li>Reference(s):
                <a href="https://www.php.net/manual/en/mysqli.prepare.php">PHP Manual &ndash; mysqli::prepare</a>
                <a href="https://developer.mozilla.org/en-US/docs/Web/HTTP/Status/429">MDN Web Docs &ndash; 429 Too Many Requests</a>
            </li>
        </ul>
    </section>

    <section class="enhancement-format" id="plant-search">
        <h2>2. Plants Search Feature </h2>
        <ul>
            <li><strong>How it goes beyond the requirements:</strong>
                Visitors can search the website from a search box in the header. They can search by keyword (scientific name, common name, family, genus, description, keywords or habitat) and narrow the results with two filters: plant family and main feature (leaves, flowers, fruit or bark). The results show matching plants from the database together with matching website pages. While typing, the search box suggests page names and plant names, and choosing an exact name goes straight to that page or species.</li>
            <li><strong>What a programmer needs to do:</strong>
                <ol>
                    <li>Create a MySQL table <code>plant</code> holding the searchable plant details (names, family, genus, main feature, habitat, keywords, image and species page link) and fill it with the plants.</li>
                    <li>Create <code>search_pages.inc</code>, a list of the website's pages with titles, links and keywords, so pages can be found by the same search.</li>
                    <li>Create <code>search.php</code>. It reads the keyword, family and feature from the query string, runs one prepared <code>SELECT ... LIKE ?</code> statement against the <code>plant</code> table, searches the page list, and shows the results as cards. Using prepared statements prevents SQL injection.</li>
                    <li>In <code>header.php</code>, turn the search box into a form that sends <code>q</code> to <code>search.php</code>, and fill a <code>&lt;datalist&gt;</code> with page and plant names from the database for the suggestions.</li>
                </ol>
            </li>
            <li>Applied to:
                <div class="ack-button">
                    <a href="search.php">Search page</a>
                    <a href="enhancement2.php#header">Header search box</a>
                </div>
            </li>
            <li>Reference(s):
                <a href="https://www.php.net/manual/en/mysqli-stmt.bind-param.php">PHP Manual &ndash; mysqli_stmt::bind_param</a>
                <a href="https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/datalist">MDN Web Docs &ndash; datalist</a>
            </li>
        </ul>
    </section>

    <section class="enhancement-format" id="plant-identification">
        <h2>3. Plant Identification </h2>
        <ul>
            <li><strong>How it goes beyond the requirements:</strong>
                The Identify page is more than a static form. A logged-in user describes a plant they found (location, main visible feature and observation keywords) and may upload a photograph. The page searches the <code>plant</code> table in MySQL, and also the approved community contributions, and shows the matching plants with their details, such as common name, family, genus, habitat, description and care instructions. Users who are not logged in are asked to log in first. Uploaded photographs are checked on the server (real file type and a 5 MB limit) before they are accepted.</li>
            <li><strong>What a programmer needs to do:</strong>
                <ol>
                    <li>Create the MySQL table <code>plant</code> and fill it with the plants, including care instructions and an image path for each one.</li>
                    <li>On <code>identify.php</code>, check that the user is logged in using the session before processing the form.</li>
                    <li>Validate the submitted values on the server: the feature must be one of the allowed options, and an uploaded photo must be a real image checked with <code>finfo</code> and under 5 MB.</li>
                    <li>Build the <code>WHERE</code> clause from whichever fields the user filled in, run it as a prepared statement, and also search the approved rows of the <code>contribute</code> table.</li>
                    <li>Display each match with its photo and details, or a friendly message when nothing matches.</li>
                </ol>
            </li>
            <li>Applied to:
                <div class="ack-button">
                    <a href="identify.php#identify-form">Identify form</a>
                </div>
            </li>
            <li>Reference(s):
                <a href="https://www.php.net/manual/en/class.finfo.php">PHP Manual &ndash; Fileinfo</a>
                <a href="https://www.php.net/manual/en/mysqli.prepare.php">PHP Manual &ndash; mysqli::prepare</a>
            </li>
        </ul>
    </section>

<?php
    include("footer.php");
    ?>

</body>
</html>