<?php
// reports.php - list reports. Students see their own; admins see all.
// Also handles: change status (admin) and delete.
require_once "auth.php";
require_login();

$is_admin = $_SESSION["user_type"] === "admin";
$uid      = (int)$_SESSION["user_id"];
$statuses = ["Pending", "In Progress", "Resolved"];
$message  = "";
$message_type = "ok";

// ---------- Handle status change and delete ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $rid    = (int)($_POST["id"] ?? 0);

    $stmt = $conn->prepare("SELECT user_id, status, photo FROM reports WHERE id = ?");
    $stmt->bind_param("i", $rid);
    $stmt->execute();
    $target = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$target) {
        $message = "Report not found.";
        $message_type = "error";
    } elseif ($action === "status") {
        $new_status = $_POST["status"] ?? "";
        if (!$is_admin || !in_array($new_status, $statuses)) {
            $message = "You cannot change this status.";
            $message_type = "error";
        } else {
            $stmt = $conn->prepare("UPDATE reports SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $new_status, $rid);
            $stmt->execute();
            $stmt->close();
            $message = "Status changed to " . $new_status . ".";
        }
    } elseif ($action === "delete") {
        // Admins can delete any report; students only their own Pending reports
        if ($is_admin || ($target["user_id"] == $uid && $target["status"] === "Pending")) {
            $stmt = $conn->prepare("DELETE FROM reports WHERE id = ?");
            $stmt->bind_param("i", $rid);
            $stmt->execute();
            $stmt->close();
            if ($target["photo"] !== "" && file_exists("uploads/" . $target["photo"])) {
                unlink("uploads/" . $target["photo"]);
            }
            $message = "Report deleted.";
        } else {
            $message = "You can only delete your own Pending reports.";
            $message_type = "error";
        }
    }
}
if (isset($_GET["saved"])) {
    $message = "Report saved.";
}

// ---------- Load the reports (optional status filter) ----------
$filter = $_GET["status"] ?? "";
if (!in_array($filter, $statuses)) {
    $filter = "";
}

$sql = "SELECT r.id, r.user_id, r.title, r.description, r.location, r.photo, r.status, r.created_at,
               c.name AS category, u.first_name, u.last_name
        FROM reports r
        JOIN categories c ON c.id = r.category_id
        JOIN users u ON u.id = r.user_id
        WHERE 1 = 1";
$types  = "";
$params = [];
if (!$is_admin) {
    $sql .= " AND r.user_id = ?";
    $types .= "i";
    $params[] = $uid;
}
if ($filter !== "") {
    $sql .= " AND r.status = ?";
    $types .= "s";
    $params[] = $filter;
}
$sql .= " ORDER BY r.id DESC";

$stmt = $conn->prepare($sql);
if ($types !== "") {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$reports = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $is_admin ? "All reports" : "My reports" ?> - CampusCare</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include "nav.php"; ?>

<main class="page wide-page">
    <div class="toolbar">
        <h1><?= $is_admin ? "All reports" : "My reports" ?></h1>
        <a href="report_form.php" class="btn primary">New report</a>
    </div>

    <?php if ($message !== ""): ?><div class="notice <?= $message_type ?>"><?= e($message) ?></div><?php endif; ?>

    <nav class="filters" aria-label="Filter by status">
        <a href="reports.php" class="<?= $filter === "" ? "active" : "" ?>">All</a>
        <?php foreach ($statuses as $s): ?>
            <a href="reports.php?status=<?= urlencode($s) ?>" class="<?= $filter === $s ? "active" : "" ?>"><?= e($s) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (count($reports) === 0): ?>
        <div class="panel empty">
            <p>No reports here yet.</p>
            <a href="report_form.php" class="btn primary">Report a problem</a>
        </div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Photo</th><th>Problem</th><th>Category</th><th>Location</th>
                    <?php if ($is_admin): ?><th>Reported by</th><?php endif; ?>
                    <th>Status</th><th>Date</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($reports as $r):
                $slug = strtolower(str_replace(" ", "-", $r["status"]));
                $can_change = $is_admin || ($r["user_id"] == $uid && $r["status"] === "Pending");
            ?>
                <tr>
                    <td>
                        <?php if ($r["photo"] !== ""): ?>
                            <img src="uploads/<?= e($r["photo"]) ?>" alt="Photo of <?= e($r["title"]) ?>" class="thumb">
                        <?php else: ?><span class="muted">None</span><?php endif; ?>
                    </td>
                    <td><strong><?= e($r["title"]) ?></strong>
                        <?php if ($r["description"] !== ""): ?><div class="muted small"><?= e($r["description"]) ?></div><?php endif; ?>
                    </td>
                    <td><?= e($r["category"]) ?></td>
                    <td><?= e($r["location"]) ?></td>
                    <?php if ($is_admin): ?><td><?= e($r["first_name"] . " " . $r["last_name"]) ?></td><?php endif; ?>
                    <td>
                        <?php if ($is_admin): ?>
                            <form method="post" class="inline-form">
                                <input type="hidden" name="action" value="status">
                                <input type="hidden" name="id" value="<?= (int)$r["id"] ?>">
                                <select name="status" aria-label="Status for <?= e($r["title"]) ?>">
                                    <?php foreach ($statuses as $s): ?>
                                        <option value="<?= e($s) ?>" <?= $r["status"] === $s ? "selected" : "" ?>><?= e($s) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn small">Save</button>
                            </form>
                        <?php else: ?>
                            <span class="chip <?= $slug ?>"><?= e($r["status"]) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="nowrap"><?= e(date("d M Y", strtotime($r["created_at"]))) ?></td>
                    <td class="nowrap">
                        <?php if ($can_change): ?>
                            <a href="report_form.php?id=<?= (int)$r["id"] ?>" class="btn small ghost">Edit</a>
                            <form method="post" class="inline-form" onsubmit="return confirm('Delete this report?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$r["id"] ?>">
                                <button type="submit" class="btn small danger">Delete</button>
                            </form>
                        <?php else: ?><span class="muted small">Locked</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</main>
</body>
</html>
