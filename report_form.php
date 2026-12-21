<?php
// report_form.php - create a new report, or edit one (report_form.php?id=5)
require_once "auth.php";
require_login();

$is_admin = $_SESSION["user_type"] === "admin";
$id       = (int)($_GET["id"] ?? $_POST["id"] ?? 0);
$editing  = $id > 0;
$errors   = [];
$old      = ["category_id" => "", "title" => "", "description" => "", "location" => ""];
$current_photo = "";

// When editing: load the report and check the user may change it
if ($editing) {
    $stmt = $conn->prepare("SELECT user_id, category_id, title, description, location, photo, status FROM reports WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $report = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$report) {
        die("Report not found.");
    }
    if (!$is_admin && ($report["user_id"] != $_SESSION["user_id"] || $report["status"] !== "Pending")) {
        http_response_code(403);
        die("You can only edit your own reports while they are Pending.");
    }
    $current_photo = $report["photo"];
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        foreach ($old as $key => $v) {
            $old[$key] = $report[$key];
        }
    }
}

// Categories for the drop-down list
$categories = [];
$res = $conn->query("SELECT id, name FROM categories ORDER BY name");
while ($row = $res->fetch_assoc()) {
    $categories[$row["id"]] = $row["name"];
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    foreach ($old as $key => $v) {
        $old[$key] = trim($_POST[$key] ?? "");
    }

    // ----- Validation -----
    if (!isset($categories[(int)$old["category_id"]])) $errors["category_id"] = "Select a category.";
    if (strlen($old["title"]) < 3 || strlen($old["title"]) > 120)       $errors["title"]       = "Title must be 3-120 characters.";
    if (strlen($old["location"]) < 3 || strlen($old["location"]) > 120) $errors["location"]    = "Enter where the problem is (3-120 characters).";
    if (strlen($old["description"]) > 1000)                             $errors["description"] = "Description can be 1000 characters at most.";

    // ----- Photo (optional, JPG or PNG, max 2 MB) -----
    $new_photo = "";
    if (isset($_FILES["photo"]) && $_FILES["photo"]["error"] !== UPLOAD_ERR_NO_FILE) {
        $file  = $_FILES["photo"];
        $info  = ($file["error"] === UPLOAD_ERR_OK) ? @getimagesize($file["tmp_name"]) : false;
        $types = [IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png"];

        if ($info === false || !isset($types[$info[2]])) $errors["photo"] = "Upload a JPG or PNG photo.";
        elseif ($file["size"] > 2 * 1024 * 1024)         $errors["photo"] = "The photo must be 2 MB or smaller.";
        else $new_photo = bin2hex(random_bytes(8)) . "." . $types[$info[2]];
    }

    // ----- Save -----
    if (empty($errors)) {
        $photo = $current_photo;
        if ($new_photo !== "") {
            move_uploaded_file($_FILES["photo"]["tmp_name"], "uploads/" . $new_photo);
            if ($current_photo !== "" && file_exists("uploads/" . $current_photo)) {
                unlink("uploads/" . $current_photo);       // remove the old photo
            }
            $photo = $new_photo;
        }
        $category_id = (int)$old["category_id"];

        if ($editing) {
            $stmt = $conn->prepare("UPDATE reports SET category_id = ?, title = ?, description = ?, location = ?, photo = ? WHERE id = ?");
            $stmt->bind_param("issssi", $category_id, $old["title"], $old["description"], $old["location"], $photo, $id);
        } else {
            $stmt = $conn->prepare("INSERT INTO reports (user_id, category_id, title, description, location, photo) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iissss", $_SESSION["user_id"], $category_id, $old["title"], $old["description"], $old["location"], $photo);
        }
        if ($stmt->execute()) {
            header("Location: reports.php?saved=1");
            exit;
        }
        $errors["form"] = "Could not save the report. Please try again.";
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
    <title><?= $editing ? "Edit report" : "New report" ?> - CampusCare</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include "nav.php"; ?>

<main class="page">
    <div class="panel">
        <h1><?= $editing ? "Edit report" : "Report a problem" ?></h1>
        <p class="muted">Tell us what is broken and where, so it can be fixed.</p>

        <?php if (isset($errors["form"])): ?><div class="notice error"><?= e($errors["form"]) ?></div><?php endif; ?>

        <form method="post" enctype="multipart/form-data" novalidate>
            <?php if ($editing): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

            <div class="grid-2">
                <div class="field">
                    <label for="category_id">Category</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Select a category</option>
                        <?php foreach ($categories as $cid => $cname): ?>
                            <option value="<?= $cid ?>" <?= (int)$old["category_id"] === $cid ? "selected" : "" ?>><?= e($cname) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($errors, "category_id") ?>
                </div>
                <div class="field">
                    <label for="location">Location</label>
                    <input type="text" id="location" name="location" value="<?= e($old["location"]) ?>" placeholder="e.g. Block B, Room 204" required>
                    <?= field_error($errors, "location") ?>
                </div>
            </div>

            <div class="field">
                <label for="title">Title</label>
                <input type="text" id="title" name="title" value="<?= e($old["title"]) ?>" placeholder="e.g. Projector does not turn on" required>
                <?= field_error($errors, "title") ?>
            </div>

            <div class="field">
                <label for="description">Details (optional)</label>
                <textarea id="description" name="description" rows="4"><?= e($old["description"]) ?></textarea>
                <?= field_error($errors, "description") ?>
            </div>

            <div class="field">
                <label for="photo">Photo (optional, JPG or PNG)</label>
                <?php if ($current_photo !== ""): ?>
                    <img src="uploads/<?= e($current_photo) ?>" alt="Current photo of the problem" class="thumb large">
                    <p class="muted small">Choose a new photo only if you want to replace this one.</p>
                <?php endif; ?>
                <input type="file" id="photo" name="photo" accept="image/jpeg,image/png">
                <?= field_error($errors, "photo") ?>
            </div>

            <div class="actions">
                <button type="submit" class="btn primary"><?= $editing ? "Save changes" : "Submit report" ?></button>
                <a href="reports.php" class="btn ghost">Cancel</a>
            </div>
        </form>
    </div>
</main>
</body>
</html>
