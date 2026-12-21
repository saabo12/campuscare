<?php
// auth.php - sessions, login checks and automatic session expiry.
// Include this file at the top of every page.
require_once "config.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const SESSION_TIMEOUT = 300;   // seconds (5 minutes)

// Escape text before printing it in HTML (protects against XSS)
function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, "UTF-8");
}

// Destroy the session and its cookie properly
function logout_user() {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $p = session_get_cookie_params();
        setcookie(session_name(), "", time() - 42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
    }
    session_destroy();
}

// If the user was idle too long, log them out and send them to the login page
function check_session_expiry() {
    if (isset($_SESSION["user_id"])) {
        if (time() - ($_SESSION["last_activity"] ?? 0) > SESSION_TIMEOUT) {
            logout_user();
            header("Location: login.php?expired=1");
            exit;
        }
        $_SESSION["last_activity"] = time();   // user is active: restart the timer
    }
}

// Pages that need a logged-in user
function require_login() {
    check_session_expiry();
    if (!isset($_SESSION["user_id"])) {
        header("Location: login.php?required=1");
        exit;
    }
}

// Pages that only admins may open
function require_admin() {
    require_login();
    if ($_SESSION["user_type"] !== "admin") {
        http_response_code(403);
        die("Access denied. Admins only.");
    }
}
