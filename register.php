<?php
// register.php - user registration with server-side validation
require_once "auth.php";
check_session_expiry();

$is_admin = isset($_SESSION["user_id"]) && $_SESSION["user_type"] === "admin";
$errors = [];
$old = ["first_name"=>"", "last_name"=>"", "sex"=>"", "username"=>"", "phone"=>"", "email"=>"", "user_type"=>"student", "status"=>"active"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    foreach ($old as $key => $v) {
        $old[$key] = trim($_POST[$key] ?? $v);
    }
    $password = $_POST["password"] ?? "";
    $confirm  = $_POST["confirm_password"] ?? "";

    // Public visitors can only create active student accounts
    if (!$is_admin) {
        $old["user_type"] = "student";
        $old["status"]    = "active";
    }

    // ----- Validation -----
    if (!preg_match("/^[A-Za-z' -]{2,50}$/", $old["first_name"])) $errors["first_name"] = "Enter a first name using letters only.";
    if (!preg_match("/^[A-Za-z' -]{2,50}$/", $old["last_name"]))  $errors["last_name"]  = "Enter a last name using letters only.";
    if (!in_array($old["sex"], ["Male", "Female"]))               $errors["sex"]        = "Select your sex.";
    if (!preg_match("/^[A-Za-z0-9_]{3,20}$/", $old["username"]))  $errors["username"]   = "Use 3-20 letters, numbers or underscores.";
    if (!preg_match("/^[0-9+]{7,15}$/", $old["phone"]))           $errors["phone"]      = "Enter a phone number of 7-15 digits.";
    if (!filter_var($old["email"], FILTER_VALIDATE_EMAIL))        $errors["email"]      = "Enter a valid email address.";
    if (strlen($password) < 6)                                    $errors["password"]   = "Password must be at least 6 characters.";
    if ($password !== $confirm)                                   $errors["confirm_password"] = "Passwords do not match.";
    if (!in_array($old["user_type"], ["student", "admin"]))       $errors["user_type"]  = "Select a user type.";
    if (!in_array($old["status"], ["active", "not active"]))      $errors["status"]     = "Select a status.";

    // ----- Username and email must be unique -----
    if (!isset($errors["username"]) && !isset($errors["email"])) {
        $stmt = $conn->prepare("SELECT username, email FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $old["username"], $old["email"]);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            if (strtolower($row["username"]) === strtolower($old["username"])) $errors["username"] = "This username is already taken.";
            if (strtolower($row["email"])    === strtolower($old["email"]))    $errors["email"]    = "This email is already registered.";
        }
        $stmt->close();
    }

    // ----- Profile picture (optional, JPG or PNG, max 2 MB) -----
    $picture = "";
    if (isset($_FILES["profile_picture"]) && $_FILES["profile_picture"]["error"] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES["profile_picture"];
        $info = ($file["error"] === UPLOAD_ERR_OK) ? @getimagesize($file["tmp_name"]) : false;
        $types = [IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png"];

        if ($info === false || !isset($types[$info[2]]))  $errors["profile_picture"] = "Upload a JPG or PNG image.";
        elseif ($file["size"] > 2 * 1024 * 1024)          $errors["profile_picture"] = "The image must be 2 MB or smaller.";
        else $picture = bin2hex(random_bytes(8)) . "." . $types[$info[2]];
    }

    // ----- Save the user -----
    if (empty($errors)) {
        if ($picture !== "") {
            move_uploaded_file($_FILES["profile_picture"]["tmp_name"], "uploads/" . $picture);
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);   // never store plain passwords

        $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, sex, username, password, phone, email, profile_picture, user_type, status)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssssss", $old["first_name"], $old["last_name"], $old["sex"], $old["username"],
                          $hash, $old["phone"], $old["email"], $picture, $old["user_type"], $old["status"]);
        if ($stmt->execute()) {
            header("Location: " . ($is_admin ? "users.php?saved=1" : "login.php?registered=1"));
            exit;
        }
        $errors["form"] = "Registration failed. Please try again.";
    }
}

// Show a field's error message under it
function field_error($errors, $name) {
    return isset($errors[$name]) ? '<div class="field-error">' . e($errors[$name]) . '</div>' : "";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create account - CampusCare</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
<main class="auth-card wide">
    <h1>Create your account</h1>
    <?php if ($is_admin): ?>
    <p class="muted"><a href="users.php">&larr; Back to users</a></p>
    <?php else: ?>
    <p class="muted">Already registered? <a href="login.php">Log in</a></p>
    <?php endif; ?>

    <?php if (isset($errors["form"])): ?><div class="notice error"><?= e($errors["form"]) ?></div><?php endif; ?>

    <form method="post" enctype="multipart/form-data" novalidate>
        <div class="grid-2">
            <div class="field">
                <label for="first_name">First name</label>
                <input type="text" id="first_name" name="first_name" value="<?= e($old["first_name"]) ?>" required>
                <?= field_error($errors, "first_name") ?>
            </div>
            <div class="field">
                <label for="last_name">Last name</label>
                <input type="text" id="last_name" name="last_name" value="<?= e($old["last_name"]) ?>" required>
                <?= field_error($errors, "last_name") ?>
            </div>
        </div>

        <div class="grid-2">
            <div class="field">
                <label>Sex</label>
                <div class="inline-options">
                    <label><input type="radio" name="sex" value="Male" <?= $old["sex"] === "Male" ? "checked" : "" ?>> Male</label>
                    <label><input type="radio" name="sex" value="Female" <?= $old["sex"] === "Female" ? "checked" : "" ?>> Female</label>
                </div>
                <?= field_error($errors, "sex") ?>
            </div>
            <div class="field">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= e($old["username"]) ?>" required>
                <?= field_error($errors, "username") ?>
            </div>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
                <?= field_error($errors, "password") ?>
            </div>
            <div class="field">
                <label for="confirm_password">Confirm password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
                <?= field_error($errors, "confirm_password") ?>
            </div>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="phone">Phone</label>
                <input type="tel" id="phone" name="phone" value="<?= e($old["phone"]) ?>" required>
                <?= field_error($errors, "phone") ?>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e($old["email"]) ?>" required>
                <?= field_error($errors, "email") ?>
            </div>
        </div>

        <div class="field">
            <label for="profile_picture">Profile picture (optional, JPG or PNG)</label>
            <input type="file" id="profile_picture" name="profile_picture" accept="image/jpeg,image/png">
            <?= field_error($errors, "profile_picture") ?>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="user_type">User type</label>
                <select id="user_type" name="user_type" <?= $is_admin ? "" : "disabled" ?>>
                    <option value="student" <?= $old["user_type"] === "student" ? "selected" : "" ?>>Student</option>
                    <option value="admin" <?= $old["user_type"] === "admin" ? "selected" : "" ?>>Admin</option>
                </select>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status" <?= $is_admin ? "" : "disabled" ?>>
                    <option value="active" <?= $old["status"] === "active" ? "selected" : "" ?>>Active</option>
                    <option value="not active" <?= $old["status"] === "not active" ? "selected" : "" ?>>Not active</option>
                </select>
            </div>
        </div>

        <div class="actions">
            <button type="submit" class="btn primary">Create account</button>
            <button type="reset" class="btn ghost">Reset</button>
        </div>
    </form>
</main>
</body>
</html>
