<?php

include "layout.php";

require_login();

$id = max(1, (int) ($_GET["id"] ?? 0));
$error = "";

$stmt = mysqli_prepare($conn, "SELECT * FROM employees WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$employee = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if (!$employee) {
    header("Location: index.php");
    exit;
}

$name = $employee["name"];
$email = $employee["email"];
$phone = $employee["phone"];
$department = $employee["department"];
$photoPath = $employee["photo"];

if (isset($_POST["update"])) {
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $department = trim($_POST["department"] ?? "");

    if ($name === "" || $email === "" || $phone === "" || $department === "") {
        $error = "All fields except photo are required.";
    } else {
        [$uploadOk, $updatedPhotoPath, $uploadError] = upload_employee_photo("photo", $photoPath);

        if (!$uploadOk) {
            $error = $uploadError;
        } else {
            $photoPath = $updatedPhotoPath;
            $updateStmt = mysqli_prepare($conn, "UPDATE employees SET name = ?, email = ?, phone = ?, department = ?, photo = ? WHERE id = ?");
            mysqli_stmt_bind_param($updateStmt, "sssssi", $name, $email, $phone, $department, $photoPath, $id);
            mysqli_stmt_execute($updateStmt);
            mysqli_stmt_close($updateStmt);
            header("Location: index.php");
            exit;
        }
    }
}

render_app_start("Edit Employee", "Update employee details, replace the photo, and keep directory information current.", "dashboard");
?>

<section class="card form-card-wide">
    <?php if ($error !== "") { ?>
        <div class="alert alert-error"><?php echo e($error); ?></div>
    <?php } ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="profile-banner">
            <?php if (!empty($photoPath)) { ?>
                <img class="profile-preview" src="<?php echo e($photoPath); ?>" alt="<?php echo e($name); ?>">
            <?php } else { ?>
                <div class="profile-preview profile-preview-fallback"><?php echo strtoupper(substr($name, 0, 1)); ?></div>
            <?php } ?>
            <div>
                <h2><?php echo e($name); ?></h2>
                <p class="subtle">Replace the current image or update the employee profile information below.</p>
            </div>
        </div>

        <div class="form-grid">
            <div class="field">
                <label for="name">Full Name</label>
                <input id="name" type="text" name="name" value="<?php echo e($name); ?>" required>
            </div>

            <div class="field">
                <label for="email">Email Address</label>
                <input id="email" type="email" name="email" value="<?php echo e($email); ?>" required>
            </div>

            <div class="field">
                <label for="phone">Phone Number</label>
                <input id="phone" type="text" name="phone" value="<?php echo e($phone); ?>" required>
            </div>

            <div class="field">
                <label for="department">Department</label>
                <input id="department" type="text" name="department" value="<?php echo e($department); ?>" required>
            </div>

            <div class="field field-full">
                <label for="photo">Replace Photo</label>
                <input id="photo" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp">
                <small class="subtle">Leave empty to keep the current image.</small>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" name="update">Update Employee</button>
            <a class="btn btn-secondary" href="index.php">Cancel</a>
        </div>
    </form>
</section>

<?php render_app_end(); ?>
