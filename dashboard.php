<?php
// dashboard.php - first version: proves login, sessions and expiry work.
// Reports, categories and user management are added in the next steps.
require_once "auth.php";
require_login();

// Load the logged-in user from the database
$stmt = $conn->prepare("SELECT first_name, last_name, email, phone, profile_picture, user_type FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION["user_id"]);
$stmt->execute();
$me = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Count reports by status (admins see all, students see their own)
$counts = ["Pending" => 0, "In Progress" => 0, "Resolved" => 0];
if ($_SESSION["user_type"] === "admin") {
    $result = $conn->query("SELECT status, COUNT(*) AS total FROM reports GROUP BY status");
} else {
    $uid = (int)$_SESSION["user_id"];
    $result = $conn->query("SELECT status, COUNT(*) AS total FROM reports WHERE user_id = $uid GROUP BY status");
}
while ($row = $result->fetch_assoc()) {
    $counts[$row["status"]] = $row["total"];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - CampusCare</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include "nav.php"; ?>

<main class="page">
    <section class="profile">
        <?php if ($me["profile_picture"] !== ""): ?>
            <img src="uploads/<?= e($me["profile_picture"]) ?>" alt="Your profile picture" class="avatar">
        <?php else: ?>
            <div class="avatar initials"><?= e(strtoupper(substr($me["first_name"], 0, 1) . substr($me["last_name"], 0, 1))) ?></div>
        <?php endif; ?>
        <div>
            <h1>Welcome, <?= e($me["first_name"]) ?></h1>
            <p class="muted"><?= e($me["email"]) ?> &middot; <?= e($me["phone"]) ?></p>
        </div>
    </section>

    <section class="status-row">
        <div class="status-card pending"><span class="num"><?= (int)$counts["Pending"] ?></span> Pending</div>
        <div class="status-card progress"><span class="num"><?= (int)$counts["In Progress"] ?></span> In Progress</div>
        <div class="status-card resolved"><span class="num"><?= (int)$counts["Resolved"] ?></span> Resolved</div>
    </section>

    <p><a href="report_form.php" class="btn primary">Report a problem</a></p>

    <p class="muted" id="timer-note">You will be logged out after 5 minutes without activity.</p>
</main>

</body>
</html>
