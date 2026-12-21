<?php
// categories.php - admin only: add, rename and delete report categories
require_once "auth.php";
require_admin();

$message = "";
$message_type = "ok";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $cid    = (int)($_POST["id"] ?? 0);
    $name   = trim($_POST["name"] ?? "");

    if ($action === "add" || $action === "rename") {
        if (strlen($name) < 2 || strlen($name) > 60) {
            $message = "Category name must be 2-60 characters.";
            $message_type = "error";
        } else {
            // The name must not already belong to another category
            $stmt = $conn->prepare("SELECT id FROM categories WHERE name = ? AND id <> ?");
            $stmt->bind_param("si", $name, $cid);
            $stmt->execute();
            $exists = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if ($exists) {
                $message = "That category already exists.";
                $message_type = "error";
            } elseif ($action === "add") {
                $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
                $stmt->bind_param("s", $name);
                $stmt->execute();
                $stmt->close();
                $message = "Category added.";
            } else {
                $stmt = $conn->prepare("UPDATE categories SET name = ? WHERE id = ?");
                $stmt->bind_param("si", $name, $cid);
                $stmt->execute();
                $stmt->close();
                $message = "Category renamed.";
            }
        }
    } elseif ($action === "delete") {
        // A category that still has reports cannot be deleted
        $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM reports WHERE category_id = ?");
        $stmt->bind_param("i", $cid);
        $stmt->execute();
        $total = (int)$stmt->get_result()->fetch_assoc()["total"];
        $stmt->close();

        if ($total > 0) {
            $message = "This category has " . $total . " report(s). Delete or edit those reports first.";
            $message_type = "error";
        } else {
            $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->bind_param("i", $cid);
            $stmt->execute();
            $stmt->close();
            $message = "Category deleted.";
        }
    }
}

$categories = $conn->query(
    "SELECT c.id, c.name, COUNT(r.id) AS total
     FROM categories c LEFT JOIN reports r ON r.category_id = c.id
     GROUP BY c.id, c.name ORDER BY c.name"
)->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage categories - CampusCare</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include "nav.php"; ?>

<main class="page">
    <h1>Manage categories</h1>

    <?php if ($message !== ""): ?><div class="notice <?= $message_type ?>"><?= e($message) ?></div><?php endif; ?>

    <div class="panel" style="margin-bottom:1.5rem">
        <form method="post" class="inline-form" novalidate>
            <input type="hidden" name="action" value="add">
            <label for="new_name"><strong>New category</strong></label>
            <input type="text" id="new_name" name="name" placeholder="e.g. Air conditioning" required>
            <button type="submit" class="btn primary small">Add</button>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Reports</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td>
                        <form method="post" class="inline-form">
                            <input type="hidden" name="action" value="rename">
                            <input type="hidden" name="id" value="<?= (int)$c["id"] ?>">
                            <input type="text" name="name" value="<?= e($c["name"]) ?>" aria-label="Category name" required>
                            <button type="submit" class="btn small ghost">Rename</button>
                        </form>
                    </td>
                    <td><?= (int)$c["total"] ?></td>
                    <td>
                        <form method="post" class="inline-form" onsubmit="return confirm('Delete this category?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$c["id"] ?>">
                            <button type="submit" class="btn small danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
</body>
</html>
