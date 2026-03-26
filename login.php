<?php

include "auth.php";
include_once "helpers.php";

redirect_if_logged_in();

$error = "";
$username = "";

if (isset($_POST["login"])) {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = mysqli_prepare($conn, "SELECT id, username, password FROM admin_users WHERE username = ? LIMIT 1");

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $admin = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);

        if ($admin && password_verify($password, $admin["password"])) {
            $_SESSION["admin_id"] = (int) $admin["id"];
            $_SESSION["admin_username"] = $admin["username"];
            header("Location: index.php");
            exit;
        }
    }

    $error = "Invalid username or password.";
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="login-body">
<div class="login-layout">
    <section class="login-panel login-copy">
        <span class="eyebrow">Secure Access</span>
        <h1>Professional employee management for daily admin work.</h1>
        <p>Sign in to access the dashboard, manage employee records, upload photos, and review workplace statistics.</p>
        <div class="login-copy-card">
            <strong>Default login</strong>
            <span>Username: admin</span>
            <span>Password: admin123</span>
        </div>
    </section>

    <section class="login-panel login-form-panel">
        <form method="POST" class="card login-card">
            <h2>Admin Login</h2>
            <p>Enter your credentials to continue.</p>

            <?php if ($error !== "") { ?>
                <div class="alert alert-error"><?php echo e($error); ?></div>
            <?php } ?>

            <div class="field">
                <label for="username">Username</label>
                <input id="username" type="text" name="username" value="<?php echo e($username); ?>" required>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required>
            </div>

            <button type="submit" name="login">Sign In</button>
        </form>
    </section>
</div>
</body>
</html>
