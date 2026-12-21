<?php
// forgot_password.php - reset a password in two steps:
// 1) confirm username + email  2) choose a new password
require_once "auth.php";

$error = "";
$step  = isset($_SESSION["reset_user_id"]) ? 2 : 1;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if ($step === 1) {
        $username = trim($_POST["username"] ?? "");
        $email    = trim($_POST["email"] ?? "");

        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user) {
            $_SESSION["reset_user_id"] = $user["id"];
            $step = 2;
        } else {
            $error = "No account matches that username and email.";
        }
    } else {
        $password = $_POST["password"] ?? "";
        $confirm  = $_POST["confirm_password"] ?? "";

        if (strlen($password) < 6) {
            $error = "Password must be at least 6 characters.";
        } elseif ($password !== $confirm) {
            $error = "Passwords do not match.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hash, $_SESSION["reset_user_id"]);
            $stmt->execute();
            $stmt->close();
            unset($_SESSION["reset_user_id"]);
            header("Location: login.php?reset=1");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset password - CampusCare</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
<main class="auth-card">
    <h1>Reset password</h1>
    <p class="muted"><?= $step === 1 ? "Enter your username and the email you registered with." : "Choose a new password." ?></p>
    <?php if ($error !== ""): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>

    <form method="post" novalidate>
        <?php if ($step === 1): ?>
            <div class="field"><label for="username">Username</label><input type="text" id="username" name="username" required autofocus></div>
            <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" required></div>
            <div class="actions"><button type="submit" class="btn primary">Continue</button><a href="login.php" class="btn ghost">Back to log in</a></div>
        <?php else: ?>
            <div class="field"><label for="password">New password</label><input type="password" id="password" name="password" required autofocus></div>
            <div class="field"><label for="confirm_password">Confirm new password</label><input type="password" id="confirm_password" name="confirm_password" required></div>
            <div class="actions"><button type="submit" class="btn primary">Change password</button></div>
        <?php endif; ?>
    </form>
</main>
</body>
</html>
