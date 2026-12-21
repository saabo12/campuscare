<?php
// users.php - admin only: list users, delete users (add -> register.php, edit -> user_form.php)
require_once "auth.php";
require_admin();

$my_id = (int)$_SESSION["user_id"];
$message = "";
$message_type = "ok";

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "delete") {
    $uid = (int)($_POST["id"] ?? 0);

    if ($uid === $my_id) {
        $message = "You cannot delete your own account.";
        $message_type = "error";
    } else {
        $stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = ?");
        $stmt->bind_param("i", $uid);
        $stmt->execute();
        $target = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$target) {
            $message = "User not found.";
            $message_type = "error";
        } else {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");   // the user's reports are deleted too
            $stmt->bind_param("i", $uid);
            $stmt->execute();
            $stmt->close();
            if ($target["profile_picture"] !== "" && file_exists("uploads/" . $target["profile_picture"])) {
                unlink("uploads/" . $target["profile_picture"]);
            }
            $message = "User deleted.";
        }
    }
}
if (isset($_GET["saved"])) {
    $message = "User saved.";
}

$users = $conn->query(
    "SELECT u.id, u.first_name, u.last_name, u.username, u.email, u.phone, u.profile_picture, u.user_type, u.status,
            COUNT(r.id) AS report_count
     FROM users u LEFT JOIN reports r ON r.user_id = u.id
     GROUP BY u.id, u.first_name, u.last_name, u.username, u.email, u.phone, u.profile_picture, u.user_type, u.status
     ORDER BY u.id"
)->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage users - CampusCare</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include "nav.php"; ?>

<main class="page wide-page">
    <div class="toolbar">
        <h1>Manage users</h1>
        <a href="register.php" class="btn primary">Add user</a>
    </div>

    <?php if ($message !== ""): ?><div class="notice <?= $message_type ?>"><?= e($message) ?></div><?php endif; ?>

    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Picture</th><th>Name</th><th>Username</th><th>Contact</th><th>Type</th><th>Status</th><th>Reports</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td>
                        <?php if ($u["profile_picture"] !== ""): ?>
                            <img src="uploads/<?= e($u["profile_picture"]) ?>" alt="Picture of <?= e($u["first_name"]) ?>" class="avatar small-avatar">
                        <?php else: ?>
                            <div class="avatar small-avatar initials"><?= e(strtoupper(substr($u["first_name"], 0, 1) . substr($u["last_name"], 0, 1))) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= e($u["first_name"] . " " . $u["last_name"]) ?></td>
                    <td><?= e($u["username"]) ?></td>
                    <td><?= e($u["email"]) ?><div class="muted small"><?= e($u["phone"]) ?></div></td>
                    <td><span class="chip <?= e($u["user_type"]) ?>"><?= e($u["user_type"]) ?></span></td>
                    <td><span class="chip <?= $u["status"] === "active" ? "active" : "not-active" ?>"><?= e($u["status"]) ?></span></td>
                    <td><?= (int)$u["report_count"] ?></td>
                    <td class="nowrap">
                        <a href="user_form.php?id=<?= (int)$u["id"] ?>" class="btn small ghost">Edit</a>
                        <?php if ((int)$u["id"] !== $my_id): ?>
                            <form method="post" class="inline-form" onsubmit="return confirm('Delete this user and all of their reports?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$u["id"] ?>">
                                <button type="submit" class="btn small danger">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
</body>
</html>
