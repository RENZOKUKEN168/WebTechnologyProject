<?php
include "session.inc";
require "connection.php";
mysqli_report(MYSQLI_REPORT_OFF);

function searchEscape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$query = trim((string)($_GET["q"] ?? ""));
$family = trim((string)($_GET["family"] ?? ""));
$feature = trim((string)($_GET["feature"] ?? ""));
$features = ["leaves" => "Leaves", "flowers" => "Flowers", "fruit" => "Fruit", "bark" => "Bark"];
if (!isset($features[$feature])) $feature = "";
$hasSearch = $query !== "" || $family !== "" || $feature !== "";

// Website pages that can be found by name or keyword.
include "search_pages.inc";

// An exact page or plant name (e.g. picked from the search suggestions) goes straight to that page.
if ($query !== "" && $family === "" && $feature === "") {
    foreach ($searchPages as $page) {
        if (strcasecmp($page[0], $query) === 0) {
            header("Location: " . $page[1]);
            exit;
        }
    }
    $exactStmt = mysqli_prepare($conn, "SELECT species_link FROM plant WHERE LOWER(scientific_name) = LOWER(?) OR LOWER(common_name) = LOWER(?) LIMIT 1");
    if ($exactStmt) {
        mysqli_stmt_bind_param($exactStmt, "ss", $query, $query);
        mysqli_stmt_execute($exactStmt);
        mysqli_stmt_bind_result($exactStmt, $speciesLink);
        if (mysqli_stmt_fetch($exactStmt) && $speciesLink) {
            header("Location: " . $speciesLink);
            exit;
        }
        mysqli_stmt_close($exactStmt);
    }
}

$pageMatches = [];
if ($query !== "") {
    foreach ($searchPages as $page) {
        if (stripos($page[0] . " " . $page[3], $query) !== false) $pageMatches[] = $page;
    }
}

// Plants from the database, filtered by keyword, family and main feature.
$plants = [];
$families = [];
$familyRows = mysqli_query($conn, "SELECT DISTINCT family FROM plant ORDER BY family");
if ($familyRows) {
    while ($row = mysqli_fetch_assoc($familyRows)) $families[] = $row["family"];
}
if (!in_array($family, $families, true)) $family = "";

if ($hasSearch) {
    $like = "%" . $query . "%";
    $stmt = mysqli_prepare(
        $conn,
        "SELECT scientific_name, common_name, family, genus, main_feature, habitat_location, image_path, species_link
         FROM plant
         WHERE (? = '' OR scientific_name LIKE ? OR common_name LIKE ? OR family LIKE ? OR genus LIKE ?
                OR keywords LIKE ? OR description LIKE ? OR habitat_location LIKE ?)
           AND (? = '' OR family = ?)
           AND (? = '' OR main_feature = ?)
         ORDER BY scientific_name"
    );
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ssssssssssss", $query, $like, $like, $like, $like, $like, $like, $like, $family, $family, $feature, $feature);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($result && $row = mysqli_fetch_assoc($result)) $plants[] = $row;
        mysqli_stmt_close($stmt);
    }
}
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Search Plantify plants and pages">
    <meta name="keywords" content="Plantify, search, plants, family, species">
    <meta name="author" content="Plantify Team">
    <title>Search - Plantify</title>
    <link rel="stylesheet" href="styles/style.css">
</head>
<body class="contribute-page search-page">

    <?php include "header.php"; ?>

    <main class="search-main">
        <h1>Search Plantify</h1>

        <form class="search-form" action="search.php" method="get">
            <p>
                <label for="search-q">Keyword</label>
                <input type="search" id="search-q" name="q" maxlength="100" placeholder="e.g. Vatica, nutmeg, Sarawak" value="<?= searchEscape($query) ?>">
            </p>
            <p>
                <label for="search-family">Family</label>
                <select id="search-family" name="family">
                    <option value="">All families</option>
                    <?php foreach ($families as $name): ?>
                        <option value="<?= searchEscape($name) ?>" <?= $name === $family ? "selected" : "" ?>><?= searchEscape($name) ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <p>
                <label for="search-feature">Main feature</label>
                <select id="search-feature" name="feature">
                    <option value="">Any feature</option>
                    <?php foreach ($features as $value => $label): ?>
                        <option value="<?= $value ?>" <?= $value === $feature ? "selected" : "" ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <p class="search-actions">
                <input type="submit" value="Search">
                <a href="search.php">Clear</a>
            </p>
        </form>

        <?php if (!$hasSearch): ?>
            <p class="search-summary">Type a keyword or choose a filter to find plants and pages.</p>
        <?php else: ?>
            <p class="search-summary">
                <?= count($plants) ?> plant<?= count($plants) === 1 ? "" : "s" ?><?= $query !== "" ? " and " . count($pageMatches) . " page" . (count($pageMatches) === 1 ? "" : "s") : "" ?> found<?= $query !== "" ? " for &ldquo;" . searchEscape($query) . "&rdquo;" : "" ?>.
            </p>

            <?php if ($pageMatches): ?>
                <section aria-labelledby="page-results">
                    <h2 id="page-results">Pages</h2>
                    <ul class="search-pages">
                        <?php foreach ($pageMatches as $page): ?>
                            <li><a href="<?= searchEscape($page[1]) ?>"><strong><?= searchEscape($page[0]) ?></strong><span><?= searchEscape($page[2]) ?></span></a></li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <?php if ($plants || !$pageMatches): ?>
            <section aria-labelledby="plant-results">
                <h2 id="plant-results">Plants</h2>
                <?php if (!$plants): ?>
                    <p class="search-empty">No plants match your search. Try a broader keyword or choose fewer filters.</p>
                <?php else: ?>
                    <div class="search-grid">
                        <?php foreach ($plants as $plant): ?>
                            <article class="search-card">
                                <img src="<?= searchEscape($plant["image_path"]) ?>" alt="<?= searchEscape($plant["scientific_name"]) ?>">
                                <div>
                                    <p class="search-card-label"><?= searchEscape($plant["family"]) ?> · <?= searchEscape($features[$plant["main_feature"]] ?? $plant["main_feature"]) ?></p>
                                    <h3><i><?= searchEscape($plant["scientific_name"]) ?></i></h3>
                                    <p><?= searchEscape($plant["common_name"]) ?></p>
                                    <p class="search-card-place"><?= searchEscape($plant["habitat_location"]) ?></p>
                                    <a href="<?= searchEscape($plant["species_link"]) ?>">View species</a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <?php include "footer.php"; ?>

</body>
</html>
