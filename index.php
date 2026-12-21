<?php
// index.php - public home page: header, horizontal navigation, left sidebar, content area, footer.
// Everything shown comes from the database.
require_once "auth.php";
check_session_expiry();
$logged_in = isset($_SESSION["user_id"]);

// Categories with the number of reports in each (sidebar)
$categories = $conn->query(
    "SELECT c.id, c.name, COUNT(r.id) AS total
     FROM categories c LEFT JOIN reports r ON r.category_id = c.id
     GROUP BY c.id, c.name ORDER BY c.name"
)->fetch_all(MYSQLI_ASSOC);

// Optional filter: index.php?category=3
$cat = (int)($_GET["category"] ?? 0);
$cat_name = "";
foreach ($categories as $c) {
    if ((int)$c["id"] === $cat) { $cat_name = $c["name"]; }
}
if ($cat_name === "") { $cat = 0; }

// Totals by status
$counts = ["Pending" => 0, "In Progress" => 0, "Resolved" => 0];
$res = $conn->query("SELECT status, COUNT(*) AS total FROM reports GROUP BY status");
while ($row = $res->fetch_assoc()) {
    $counts[$row["status"]] = (int)$row["total"];
}

// Latest reports (optionally for one category)
$sql = "SELECT r.title, r.location, r.photo, r.status, r.created_at, c.name AS category
        FROM reports r JOIN categories c ON c.id = r.category_id";
if ($cat > 0) { $sql .= " WHERE r.category_id = ?"; }
$sql .= " ORDER BY r.id DESC LIMIT 8";
$stmt = $conn->prepare($sql);
if ($cat > 0) { $stmt->bind_param("i", $cat); }
$stmt->execute();
$latest = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CampusCare - Campus Reporting System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
    <div class="site-title">
        <h1>CampusCare</h1>
        <p>Report campus problems and follow each one until it is fixed.</p>
    </div>
    <nav class="site-nav" aria-label="Main">
        <a href="index.php">Home</a>
        <?php if ($logged_in): ?>
            <a href="dashboard.php">Dashboard</a>
            <a href="logout.php">Log out</a>
        <?php else: ?>
            <a href="login.php">Log in</a>
            <a href="register.php">Sign up</a>
        <?php endif; ?>
    </nav>
</header>

<div class="layout">
    <aside class="sidebar">
        <h2>Categories</h2>
        <ul>
            <li><a href="index.php" class="<?= $cat === 0 ? "active" : "" ?>">All problems</a></li>
            <?php foreach ($categories as $c): ?>
                <li>
                    <a href="index.php?category=<?= (int)$c["id"] ?>" class="<?= $cat === (int)$c["id"] ? "active" : "" ?>">
                        <?= e($c["name"]) ?> <span class="count"><?= (int)$c["total"] ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </aside>

    <main class="content">
        <section class="status-row">
            <div class="status-card pending"><span class="num"><?= $counts["Pending"] ?></span> Pending</div>
            <div class="status-card progress"><span class="num"><?= $counts["In Progress"] ?></span> In Progress</div>
            <div class="status-card resolved"><span class="num"><?= $counts["Resolved"] ?></span> Resolved</div>
        </section>

        <h2><?= $cat_name === "" ? "Latest reports" : "Latest reports: " . e($cat_name) ?></h2>

        <?php if (count($latest) === 0): ?>
            <p class="muted">No reports yet. <a href="<?= $logged_in ? "report_form.php" : "register.php" ?>">Be the first to report a problem.</a></p>
        <?php else: ?>
            <ul class="report-list">
            <?php foreach ($latest as $r): ?>
                <li>
                    <?php if ($r["photo"] !== ""): ?>
                        <img src="uploads/<?= e($r["photo"]) ?>" alt="Photo of <?= e($r["title"]) ?>" class="thumb">
                    <?php else: ?>
                        <div class="thumb empty-thumb" aria-hidden="true"></div>
                    <?php endif; ?>
                    <div class="report-info">
                        <strong><?= e($r["title"]) ?></strong>
                        <span class="muted small"><?= e($r["category"]) ?> &middot; <?= e($r["location"]) ?> &middot; <?= e(date("d M Y", strtotime($r["created_at"]))) ?></span>
                    </div>
                    <span class="chip <?= strtolower(str_replace(" ", "-", $r["status"])) ?>"><?= e($r["status"]) ?></span>
                </li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <p class="cta">
            <?php if ($logged_in): ?>
                <a href="report_form.php" class="btn primary">Report a problem</a>
            <?php else: ?>
                <a href="register.php" class="btn primary">Create an account to report</a>
                <a href="login.php" class="btn ghost">Log in</a>
            <?php endif; ?>
        </p>
    </main>
</div>

<footer class="site-footer">
    CampusCare - Campus Reporting System &middot; Web Application Dev: PHP &amp; MySQL, class CA23s
</footer>
</body>
</html>
