<?php

include "layout.php";

require_login();

$name = "";
$email = "";
$phone = "";
$department = "";
$error = "";

if (isset($_POST["submit"])) {
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $department = trim($_POST["department"] ?? "");

    if ($name === "" || $email === "" || $phone === "" || $department === "") {
        $error = "All fields except photo are required.";
    } else {
        [$uploadOk, $photoPath, $uploadError] = upload_employee_photo("photo");

        if (!$uploadOk) {
            $error = $uploadError;
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO employees (name, email, phone, department, photo) VALUES (?, ?, ?, ?, ?)");

            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "sssss", $name, $email, $phone, $department, $photoPath);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                header("Location: index.php");
                exit;
            }

            $error = "Unable to save employee.";
        }
    }
}

render_app_start("Add Employee", "Create a new employee profile and optionally upload a profile photo.", "add");
?>

<section class="card form-card-wide">
    <?php if ($error !== "") { ?>
        <div class="alert alert-error"><?php echo e($error); ?></div>
    <?php } ?>

    <form method="POST" enctype="multipart/form-data">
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
                <label for="photo">Employee Photo</label>
                <input id="photo" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp">
                <small class="subtle">Allowed: JPG, PNG, WEBP. Max size: 2MB.</small>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" name="submit">Save Employee</button>
            <a class="btn btn-secondary" href="index.php">Cancel</a>
        </div>
    </form>
</section>

<?php render_app_end(); ?>
