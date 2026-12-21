<?php
// nav.php - top bar shared by all logged-in pages (auth.php must be loaded first)
$is_admin_nav = ($_SESSION["user_type"] ?? "") === "admin";
?>
<header class="topbar">
    <strong>CampusCare</strong>
    <nav>
        <a href="index.php">Home</a>
        <a href="dashboard.php">Dashboard</a>
        <a href="reports.php"><?= $is_admin_nav ? "All reports" : "My reports" ?></a>
        <a href="report_form.php">New report</a>
        <?php if ($is_admin_nav): ?>
            <a href="users.php">Users</a>
            <a href="categories.php">Categories</a>
        <?php endif; ?>
        <a href="user_form.php" title="Edit your profile">My profile (<?= e($_SESSION["full_name"]) ?>)</a>
        <a href="logout.php">Log out</a>
    </nav>
</header>
<script>
// After 5 minutes without a page load, reload: the server then ends the session
setTimeout(function () { window.location.href = window.location.href; }, <?= SESSION_TIMEOUT * 1000 + 2000 ?>);
</script>
