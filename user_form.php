<?php
// user_form.php - edit a user.
//   user_form.php        -> your own profile (any logged-in user)
//   user_form.php?id=5   -> an admin edits another user (can also set type and status)
require_once "auth.php";
require_login();

$my_id    = (int)$_SESSION["user_id"];
$is_admin = $_SESSION["user_type"] === "admin";
$id       = (int)($_GET["id"] ?? $_POST["id"] ?? $my_id);

if ($id !== $my_id && !$is_admin) {
    http_response_code(403);
    die("Access denied.");
}
$own          = ($id === $my_id);
$can_set_role = $is_admin && !$own;     // admins cannot change their own type or status (avoids lock-out)

$stmt = $conn->prepare("SELECT first_name, last_name, sex, username, phone, email, profile_picture, user_type, status FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$user) {
    die("User not found.");
}

$old = [];
foreach (["first_name", "last_name", "sex", "username", "phone", "email", "user_type", "status"] as $f) {
    $old[$f] = $user[$f];
}
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    foreach (["first_name", "last_name", "sex", "username", "phone", "email"] as $f) {
        $old[$f] = trim($_POST[$f] ?? "");
    }
    if ($can_set_role) {
        $old["user_type"] = trim($_POST["user_type"] ?? "");
        $old["status"]    = trim($_POST["status"] ?? "");
    }
    $password = $_POST["password"] ?? "";
    $confirm  = $_POST["confirm_password"] ?? "";

    // ----- Validation -----
    if (!preg_match("/^[A-Za-z' -]{2,50}$/", $old["first_name"])) $errors["first_name"] = "Enter a first name using letters only.";
    if (!preg_match("/^[A-Za-z' -]{2,50}$/", $old["last_name"]))  $errors["last_name"]  = "Enter a last name using letters only.";
    if (!in_array($old["sex"], ["Male", "Female"]))               $errors["sex"]        = "Select sex.";
    if (!preg_match("/^[A-Za-z0-9_]{3,20}$/", $old["username"]))  $errors["username"]   = "Use 3-20 letters, numbers or underscores.";
    if (!preg_match("/^[0-9+]{7,15}$/", $old["phone"]))           $errors["phone"]      = "Enter a phone number of 7-15 digits.";
    if (!filter_var($old["email"], FILTER_VALIDATE_EMAIL))        $errors["email"]      = "Enter a valid email address.";
    if (!in_array($old["user_type"], ["student", "admin"]))       $errors["user_type"]  = "Select a user type.";
    if (!in_array($old["status"], ["active", "not active"]))      $errors["status"]     = "Select a status.";
    if ($password !== "") {                                       // password is optional when editing
        if (strlen($password) < 6)       $errors["password"] = "Password must be at least 6 characters.";
        elseif ($password !== $confirm)  $errors["confirm_password"] = "Passwords do not match.";
    }

    // ----- Username and email must not belong to someone else -----
    if (!isset($errors["username"]) && !isset($errors["email"])) {
        $stmt = $conn->prepare("SELECT username, email FROM users WHERE (username = ? OR email = ?) AND id <> ?");
        $stmt->bind_param("ssi", $old["username"], $old["email"], $id);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            if (strtolower($row["username"]) === strtolower($old["username"])) $errors["username"] = "This username is already taken.";
            if (strtolower($row["email"])    === strtolower($old["email"]))    $errors["email"]    = "This email is already registered.";
        }
        $stmt->close();
    }

    // ----- New profile picture (optional, JPG or PNG, max 2 MB) -----
    $new_picture = "";
    if (isset($_FILES["profile_picture"]) && $_FILES["profile_picture"]["error"] !== UPLOAD_ERR_NO_FILE) {
        $file  = $_FILES["profile_picture"];
        $info  = ($file["error"] === UPLOAD_ERR_OK) ? @getimagesize($file["tmp_name"]) : false;
        $types = [IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png"];
        if ($info === false || !isset($types[$info[2]])) $errors["profile_picture"] = "Upload a JPG or PNG image.";
        elseif ($file["size"] > 2 * 1024 * 1024)         $errors["profile_picture"] = "The image must be 2 MB or smaller.";
        else $new_picture = bin2hex(random_bytes(8)) . "." . $types[$info[2]];
    }

    // ----- Save -----
    if (empty($errors)) {
        $picture = $user["profile_picture"];
        if ($new_picture !== "") {
            move_uploaded_file($_FILES["profile_picture"]["tmp_name"], "uploads/" . $new_picture);
            if ($picture !== "" && file_exists("uploads/" . $picture)) {
                unlink("uploads/" . $picture);
            }
            $picture = $new_picture;
        }

        $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, sex = ?, username = ?, phone = ?, email = ?,
                                profile_picture = ?, user_type = ?, status = ? WHERE id = ?");
        $stmt->bind_param("sssssssssi", $old["first_name"], $old["last_name"], $old["sex"], $old["username"], $old["phone"],
                          $old["email"], $picture, $old["user_type"], $old["status"], $id);
        $ok = $stmt->execute();
        $stmt->close();

        if ($ok && $password !== "") {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hash, $id);
            $stmt->execute();
            $stmt->close();
        }

        if ($ok) {
            if ($own) {   // keep the session in step with the new name
                $_SESSION["full_name"] = $old["first_name"] . " " . $old["last_name"];
                $_SESSION["username"]  = $old["username"];
            }
            header("Location: " . ($own ? "user_form.php?saved=1" : "users.php?saved=1"));
            exit;
        }
        $errors["form"] = "Could not save the changes. Please try again.";
    }
}

function field_error($errors, $name) {
    return isset($errors[$name]) ? '<div class="field-error">' . e($errors[$name]) . '</div>' : "";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $own ? "My profile" : "Edit user" ?> - CampusCare</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include "nav.php"; ?>

<main class="page">
    <div class="panel">
        <h1><?= $own ? "My profile" : "Edit user" ?></h1>
        <p class="muted"><?= $own ? "Update your details. Leave the password blank to keep it." : "Editing " . e($user["username"]) . ". Leave the password blank to keep it." ?></p>

        <?php if (isset($_GET["saved"])): ?><div class="notice ok">Changes saved.</div><?php endif; ?>
        <?php if (isset($errors["form"])): ?><div class="notice error"><?= e($errors["form"]) ?></div><?php endif; ?>

        <form method="post" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="id" value="<?= $id ?>">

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

            <div class="grid-2">
                <div class="field">
                    <label for="password">New password (optional)</label>
                    <input type="password" id="password" name="password" autocomplete="new-password">
                    <?= field_error($errors, "password") ?>
                </div>
                <div class="field">
                    <label for="confirm_password">Confirm new password</label>
                    <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password">
                    <?= field_error($errors, "confirm_password") ?>
                </div>
            </div>

            <div class="field">
                <label for="profile_picture">Profile picture (JPG or PNG)</label>
                <?php if ($user["profile_picture"] !== ""): ?>
                    <img src="uploads/<?= e($user["profile_picture"]) ?>" alt="Current profile picture" class="avatar" style="margin-bottom:.5rem">
                <?php endif; ?>
                <input type="file" id="profile_picture" name="profile_picture" accept="image/jpeg,image/png">
                <?= field_error($errors, "profile_picture") ?>
            </div>

            <?php if ($can_set_role): ?>
            <div class="grid-2">
                <div class="field">
                    <label for="user_type">User type</label>
                    <select id="user_type" name="user_type">
                        <option value="student" <?= $old["user_type"] === "student" ? "selected" : "" ?>>Student</option>
                        <option value="admin" <?= $old["user_type"] === "admin" ? "selected" : "" ?>>Admin</option>
                    </select>
                    <?= field_error($errors, "user_type") ?>
                </div>
                <div class="field">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="active" <?= $old["status"] === "active" ? "selected" : "" ?>>Active</option>
                        <option value="not active" <?= $old["status"] === "not active" ? "selected" : "" ?>>Not active</option>
                    </select>
                    <?= field_error($errors, "status") ?>
                </div>
            </div>
            <?php else: ?>
                <p class="muted small">Account type: <?= e($user["user_type"]) ?> &middot; Status: <?= e($user["status"]) ?></p>
            <?php endif; ?>

            <div class="actions">
                <button type="submit" class="btn primary">Save changes</button>
                <a href="<?= $own ? "dashboard.php" : "users.php" ?>" class="btn ghost">Cancel</a>
            </div>
        </form>
    </div>
</main>
</body>
</html>
