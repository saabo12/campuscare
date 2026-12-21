<?php
// logout.php - destroy the session and the remember-me cookie
require_once "auth.php";

logout_user();
setcookie("remember_username", "", time() - 3600, "/");   // delete the cookie

header("Location: login.php?loggedout=1");
exit;
