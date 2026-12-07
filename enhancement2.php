<?php
    include "session.inc";
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="keywords" content="enhancement">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Enhancements used">
    <meta name="author" content="Tiaw Le-San, Chin Jii Ann, Suvasis Giri">
<title>Enhancement</title>

<link rel="stylesheet" href="styles/style.css">
</head>
<body class="enhancement-page">
    <?php
        include("header.php");
        ?>

    <section class="enhancement-format" id="#">
        <h1>Enhancements 2</h1>
        <p>Below are the enhancements applied.</p>
    </section>

    <section class="enhancement-format" id="plant-identification">
        <h2>Plant Identification </h2>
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

    <section class="enhancement-format" id="web-ui-testing">
        <h2>Web UI Testing Tool &ndash; Selenium WebDriver</h2>
        <ul>
            <li><strong>How it goes beyond the requirements:</strong>
                Instead of relying solely on repetitive manual form clicking after code updates, this enhancement integrates an automated end-to-end Web UI testing suite using Selenium WebDriver with Python and Apple&rsquo;s native <code>safaridriver</code> on macOS. Running against the live local Apache and MySQL application, the external script (<code>test_plantify_safari.py</code>) launches an isolated Safari automation window and executes five automated assertions: verifying logged-out access gating on <code>identify.php</code>, checking invalid login error banners (<code>.admin-error</code>) on <code>login.php</code>, confirming authenticated session redirection to <code>index.php</code>, validating multi-filter species queries (<code>Sarawak</code>, <code>leaves</code>, <code>vatica</code>) inside <code>#identify-results</code>, and confirming non-plant keywords (<code>eg: sock</code>) return zero matches.
            </li>
            <li><strong>What a programmer needs to do:</strong>
                <ol>
                    <li>Enable the <em>Develop</em> menu in Safari and check <em>Allow Remote Automation</em> under <em>Develop &gt; Developer Settings</em>.</li>
                    <li>Authorize Apple&rsquo;s built-in WebDriver binary once in Terminal via <code>sudo /usr/bin/safaridriver --enable</code> and install the Python client via <code>pip3 install selenium</code> in an external folder outside the PHP web root.</li>
                    <li>Write a Python test script using <code>webdriver.Safari()</code> and <code>WebDriverWait</code> to locate form inputs and result containers by ID and CSS selector (<code>#identifier-location</code>, <code>#identifier-notes</code>, <code>.admin-error</code>, <code>#identify-results .family-row</code>).</li>
                    <li>Execute the script against <code>http://localhost/WebTechnologyProject/</code> after updates to verify that all five test cases report <code>PASS 1/5</code> through <code>PASS 5/5</code>.</li>
                </ol>
            </li>
            <li><strong>Video Tutorial:</strong>
                <a href="https://www.youtube.com/watch?v=3_iM4BsKDas">Automated Web UI Testing Tutorial on Plantify (Selenium WebDriver + Safari)</a>
            </li>
            <li>Applied to:
                <div class="ack-button">
                    <a href="login.php#form">Login page</a>
                    <a href="identify.php#identify-form">Identify page</a>
                    <a href="index.php">Index redirect</a>
                    <a href="enhancement2.php#web-ui-testing">Enhancement 2</a>
                </div>
            </li>
            <li>Reference(s):
                <a href="https://www.selenium.dev/documentation/webdriver/">Selenium WebDriver Documentation</a>
                <a href="https://developer.apple.com/documentation/webkit/testing-with-webdriver-in-safari">Apple Developer &ndash; Testing with WebDriver in Safari</a>
            </li>
        </ul>
    </section>

    <section class="enhancement-format" id="anti-spam">
        <h2>Anti-Spam Feature </h2>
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
        <h2>Plants Search Feature </h2>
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

<!-- Suvasis- Updated Identify Section here -->
    <section class="enhancement-format">
        <h2>Dynamic MySQL Plant Identification &amp; Photo Upload</h2>
        <ul>
            <li>Logged-in users can upload a plant photograph (checked on the server via <code>finfo</code> MIME validation and a 5 MB limit) and search the <code>plantify_db</code> database by location, main visible feature, and observation keywords using parameterized <code>mysqli</code> prepared statements, returning ranked matches from both seeded species and approved community contributions.</li>
            <li>Applied to:
                <div class="ack-button">
                    <a href="identify.php#identify-form">Identify form</a>
                </div>
            </li>
            <li>Reference(s):
                <a href="https://www.php.net/manual/en/mysqli.prepare.php">PHP Manual &ndash; mysqli::prepare</a>,
                <a href="https://www.php.net/manual/en/class.finfo.php">PHP Manual &ndash; Fileinfo</a>
            </li>
        </ul>
    </section>

    <section class="enhancement-format">
        <h2>Role-Based Database Login Authentication</h2>
        <ul>
            <li>Users and administrators sign in through a single login form checked against the MySQL <code>user</code> and <code>admin</code> tables using prepared statements and <code>password_verify()</code>, regenerating the session ID and redirecting based on account role.</li>
            <li>Applied to:
                <div class="ack-button">
                    <a href="login.php#form">Login</a>
                </div>
            </li>
            <li>Reference(s):
                <a href="https://www.php.net/manual/en/function.password-verify.php">PHP Manual &ndash; password_verify</a>
            </li>
        </ul>
    </section>

    <section class="enhancement-format">
        <h2>Dropdown bar</h2>
        <ul>
            <li>Users hover over the designated words using their mouse to "Dropdown" the list of text, which will bring the user to the other pages once clicked because it is linked to other php pages. </li>
            <li>Applied to:
                <div class="ack-button">
                    <a href="index.php#header">Index header</a>
                    <a href="explore1.php#header">Explore header</a>
                    <a href="families.php#header">Families header</a>
                    <a href="genera.php#header">Genera header</a>
                    <a href="species.php#header">Species header</a>
                    <a href="contribute.php#header">Contribute header</a>
                    <a href="contribute_form.php#header">Contribute form header</a>
                    <a href="Aboutus.php#header">About Us header</a>
                    <a href="enquiry.php#header">Enquiry header</a>
                    <a href="login.php#header">Login header</a>
                    <a href="identify.php#header">Identify header</a>
                    <a href="register.php#header">Register header</a>
                    <a href="acknowledge.php#header">Acknowledgement header</a>
                    <a href="enhancement.php#header">Enhancement header</a>
                    <a href="user1.php#header">User 1 header</a>
                    <a href="user2.php#header">User 2 header</a>
                    <a href="user3.php#header">User 3 header</a>
                    <a href="user4.php#header">User 4 header</a>
                </div>
            </li>
            <li>Reference(s): <a href="https://www.w3schools.com/css/css_dropdowns.asp">CSS Dropdowns</a></li>
        </ul>
    </section>    
    
    <section class="enhancement-format">
        <h2>Text/Image/Table/Button Hover Effect</h2>
        <ul>
            <li>Users can see interactive hover effects on text links and buttons. These effects provide visual feedback, such as changing colours, showing an underline, highlighting the background, or lifting the element slightly when users hover over them with their mouse or navigate to them with the keyboard.</li>
            <li>Applied to:
                <h3>Main navigation links (animated underline, colour fade)</h3>
                <div class="enh-button">
                    <a href="index.php#header">Index</a>
                    <a href="explore1.php#header">Explore</a>
                    <a href="families.php#header">Families</a>
                    <a href="genera.php#header">Genera</a>
                    <a href="species.php#header">Species</a>
                    <a href="contribute.php#header">Contribute</a>
                    <a href="contribute_form.php#header">Contribute form</a>
                    <a href="Aboutus.php#header">About Us</a>
                    <a href="enquiry.php#header">Enquiry</a>
                    <a href="login.php#header">Login</a>
                    <a href="identify.php#header">Identify</a>
                    <a href="register.php#header">Register</a>
                    <a href="acknowledge.php#header">Acknowledgement</a>
                    <a href="enhancement.php#header">Enhancement</a>
                    <a href="user1.php#header">User 1</a>
                    <a href="user2.php#header">User 2</a>
                    <a href="user3.php#header">User 3</a>
                    <a href="user4.php#header">User 4</a>
                </div>

                <h3>Footer links (underline)</h3>
                <div class="enh-button">
                    <a href="index.php#footer">Index</a>
                    <a href="explore1.php#footer">Explore</a>
                    <a href="families.php#footer">Families</a>
                    <a href="genera.php#footer">Genera</a>
                    <a href="species.php#footer">Species</a>
                    <a href="contribute.php#footer">Contribute</a>
                    <a href="contribute_form.php#footer">Contribute form</a>
                    <a href="Aboutus.php#footer">About Us</a>
                    <a href="enquiry.php#footer">Enquiry</a>
                    <a href="login.php#footer">Login</a>
                    <a href="identify.php#footer">Identify</a>
                    <a href="register.php#footer">Register</a>
                    <a href="acknowledge.php#footer">Acknowledgement</a>
                    <a href="enhancement.php#footer">Enhancement</a>
                    <a href="user1.php#footer">User 1</a>
                    <a href="user2.php#footer">User 2</a>
                    <a href="user3.php#footer">User 3</a>
                    <a href="user4.php#footer">User 4</a>
                </div>

                <h3>Side rail links (text turns green)</h3>
                <div class="enh-button">
                    <a href="families.php#rail">Explore</a>
                    <a href="families.php#rail">Families</a>
                    <a href="genera.php#rail">Genera</a>
                    <a href="species.php#rail">Species</a>
                    <a href="user1.php#rail">User 1</a>
                    <a href="user2.php#rail">User 2</a>
                    <a href="user3.php#rail">User 3</a>
                    <a href="user4.php#rail">User 4</a>
                </div>

                <h3>Jump links (green background, white text, lifts up)</h3>
                <div class="enh-button">
                    <a href="families.php#jump-links">Families</a>
                    <a href="genera.php#jump-links">Genera</a>
                    <a href="species.php#jump-links">Species</a>
                </div>

                <h3>"Explore on iNaturalist" links (underline)</h3>
                <div class="enh-button">
                    <a href="families.php#dipterocarpaceae-family">Families</a>
                    <a href="genera.php#dipterocarpaceae-genera">Genera</a>
                    <a href="species.php#vatica-species">Species</a>
                    <a href="explore1.php#taxonomy-map">Explore</a>
                </div>

                <h3>Explore page links and buttons</h3>
                <div class="enh-button">
                    <a href="explore1.php#categories">Category cards</a>
                    <a href="explore1.php#tools">Tool links</a>
                    <a href="explore1.php#taxonomy-map">Genus and species links</a>
                    <a href="explore1.php#back-to-overview">Back to overview</a>
                </div>

                <h3>Buttons</h3>
                <div class="enh-button">
                    <a href="index.php#home-explore">Index Explore button</a>
                    <a href="index.php#register">Join the Community</a>
                    <a href="contribute.php#contribute-btn">Contribute a Plant</a>
                    <a href="identify.php">Get Started button</a>
                    <a href="user1.php#email-button">Email Me (User 1)</a>
                    <a href="user2.php#email-button">Email Me (User 2)</a>
                    <a href="user3.php#email-button">Email Me (User 3)</a>
                    <a href="user4.php#email-button">Email Me (User 4)</a>
                </div>

                <h3>Profile table rows (highlight, text shifts right)</h3>
                <div class="enh-button">
                    <a href="user1.php#profile-table">User 1</a>
                    <a href="user2.php#profile-table">User 2</a>
                    <a href="user3.php#profile-table">User 3</a>
                    <a href="user4.php#profile-table">User 4</a>
                </div>

                <h3>Link chips (darker background)</h3>
                <div class="enh-button">
                    <a href="acknowledge.php#ack-links">Acknowledgement</a>
                    <a href="enhancement.php#header">Enhancement</a>
                </div>

                <h3>Form buttons (colour change, glow)</h3>
                <div class="enh-button">
                    <a href="login.php#form">Login</a>
                    <a href="contribute_form.php#form">Contribute form</a>
                    <a href="enquiry.php#form">Enquiry</a>
                    <a href="register.php#form">Register</a>
                </div>
            </li>
            <li>Reference(s):
                <a href="https://developer.mozilla.org/en-US/docs/Web/CSS/:hover">MDN Web Docs &ndash; &colon;hover&comma;</a>
                <a href="https://developer.mozilla.org/en-US/docs/Web/CSS/transition">MDN Web Docs &ndash; CSS Transitions</a>
            </li>
        </ul>
    </section>

    <section class="enhancement-format">
        <h2>Google Map</h2>
        <ul>
            <li>Users can see a Google Map at the footer, where the Plantify home base is located.</li>
            <li>Applied to: 
                <div class="ack-button">
                <a href="index.php#footer">Index footer</a>
                <a href="Aboutus.php#footer">About Us footer</a>
                <a href="acknowledge.php#footer">Acknowledgement footer</a>
                <a href="contribute_form.php#footer">Contribute form footer</a>
                <a href="contribute.php#footer">Contribute footer</a>
                <a href="enhancement.php#footer">Enhancement footer</a>
                <a href="enquiry.php#footer">Enquiry footer</a>
                <a href="explore1.php#footer">Explore footer</a>
                <a href="families.php#footer">Families footer</a>
                <a href="genera.php#footer">Genera footer</a>
                <a href="login.php#footer">Login footer</a>
                <a href="identify.php#footer">Identify footer</a>
                <a href="register.php#footer">Register footer</a>
                <a href="species.php#footer">Species footer</a>
                <a href="user1.php#footer">User 1 footer</a>
                <a href="user2.php#footer">User 2 footer</a>
                <a href="user3.php#footer">User 3 footer</a>
                <a href="user4.php#footer">User 4 footer</a>
                </div>            
            </li>
            <li>Reference(s): 
                <a href="https://www.educative.io/answers/how-to-embed-a-google-map-into-php">Embed a Google Map into php</a>
            </li>
        </ul>
    </section>

    <section class="enhancement-format">
        <h2>Background Video</h2>
        <ul>
            <li>Users can see a video playing in the background without having to click any button to play or pause the video.</li>
            <li>Applied to:
                <div class="ack-button">
                    <a href="index.php#bg-video">Index home video</a>
                </div>
            </li>
            <li>Reference(s): <a href="https://developer.mozilla.org/en-US/docs/Web/php/Reference/Elements/video">php Video Embed Element</a> </li>
        </ul>
    </section>

    <section class="enhancement-format">
        <h2>Back to top button</h2>
        <ul>
            <li>Users can click a button to bring them back to the top of the page.</li>
            <li>Applied to:
                <div class="ack-button">
                    <a href="explore1.php#back-to-overview">Explore &ndash; Back to Overview</a>
                </div>
            </li>
            <li>Reference(s): <a href="https://moderncss.dev/pure-css-smooth-scroll-back-to-top/">Create a Scroll Back to Top Button</a></li>
        </ul>
    </section>

    <section class="enhancement-format">
        <h2>Reveal on hover header</h2>
        <ul>
            <li>Users can hover over the top part of the screen, whereby the header will appear when doing so.</li>
            <li>Applied to:
                <div class="ack-button">
                    <a href="index.php#header">Index</a>
                    <a href="explore1.php#header">Explore</a>
                    <a href="families.php#header">Families</a>
                    <a href="genera.php#header">Genera</a>
                    <a href="species.php#header">Species</a>
                    <a href="contribute.php#header">Contribute</a>
                    <a href="contribute_form.php#header">Contribute form</a>
                    <a href="Aboutus.php#header">About Us</a>
                    <a href="enquiry.php#header">Enquiry</a>
                    <a href="login.php#header">Login</a>
                    <a href="register.php#header">Register</a>
                    <a href="acknowledge.php#header">Acknowledgement</a>
                    <a href="enhancement.php#header">Enhancement</a>
                    <a href="user1.php#header">User 1</a>
                    <a href="user2.php#header">User 2</a>
                    <a href="user3.php#header">User 3</a>
                    <a href="user4.php#header">User 4</a>
                </div>
            </li>
            <li>Reference(s): <a href="https://www.w3schools.com/howto/howto_css_display_element_hover.asp">Display an Element on Hover</a></li>
        </ul>
    </section>
<?php
    include("footer.php");
    ?>

</body>
</html>