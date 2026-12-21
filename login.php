<?php
// login.php - log in with username and password, optional "remember me" cookie
require_once "auth.php";
check_session_expiry();

if (isset($_SESSION["user_id"])) {          // already logged in
    header("Location: dashboard.php");
    exit;
}

$error = "";
$username = $_COOKIE["remember_username"] ?? "";   // pre-fill from the cookie

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {
        $error = "Enter your username and password.";
    } else {
        $stmt = $conn->prepare("SELECT id, first_name, last_name, username, password, user_type, status FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($password, $user["password"])) {
            $error = "Wrong username or password.";
        } elseif ($user["status"] !== "active") {
            $error = "Your account is not active. Contact the administrator.";
        } else {
            session_regenerate_id(true);     // prevents session fixation
            $_SESSION["user_id"]       = $user["id"];
            $_SESSION["username"]      = $user["username"];
            $_SESSION["full_name"]     = $user["first_name"] . " " . $user["last_name"];
            $_SESSION["user_type"]     = $user["user_type"];
            $_SESSION["last_activity"] = time();

            // Remember me: keep the username in a cookie for 30 days
            if (isset($_POST["remember"])) {
                setcookie("remember_username", $user["username"], time() + 60 * 60 * 24 * 30, "/", "", false, true);
            } else {
                setcookie("remember_username", "", time() - 3600, "/");
            }
            header("Location: dashboard.php");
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
    <title>Log in - CampusCare</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
<main class="auth-card">
    <h1>CampusCare</h1>
    <p class="muted">Report campus problems and follow each one until it is fixed. <a href="index.php">Home</a></p>

    <?php if (isset($_GET["expired"])): ?>
        <div class="notice warn">Your session expired after 5 minutes of inactivity. Log in again to continue.</div>
    <?php elseif (isset($_GET["registered"])): ?>
        <div class="notice ok">Account created. You can log in now.</div>
    <?php elseif (isset($_GET["loggedout"])): ?>
        <div class="notice ok">You are logged out.</div>
    <?php elseif (isset($_GET["reset"])): ?>
        <div class="notice ok">Password changed. Log in with your new password.</div>
    <?php elseif (isset($_GET["required"])): ?>
        <div class="notice warn">Log in to open that page.</div>
    <?php endif; ?>
    <?php if ($error !== ""): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>

    <form method="post" novalidate>
        <div class="field">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?= e($username) ?>" required autofocus>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="row-between">
            <label class="check"><input type="checkbox" name="remember" <?= isset($_COOKIE["remember_username"]) ? "checked" : "" ?>> Remember me</label>
            <a href="forgot_password.php">Forgot password?</a>
        </div>
        <div class="actions">
            <button type="submit" class="btn primary">Log in</button>
            <a href="register.php" class="btn ghost">Sign up</a>
        </div>
    </form>
</main>
</body>
</html>
