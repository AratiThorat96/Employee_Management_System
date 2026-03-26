<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$user = "root";
$password = "";
$database = "employee_db";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

function ensure_column(mysqli $conn, string $table, string $column, string $definition): void
{
    $table = mysqli_real_escape_string($conn, $table);
    $column = mysqli_real_escape_string($conn, $column);
    $result = mysqli_query($conn, "SHOW COLUMNS FROM `$table` LIKE '$column'");

    if ($result && mysqli_num_rows($result) === 0) {
        mysqli_query($conn, "ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    }
}

mysqli_query(
    $conn,
    "CREATE TABLE IF NOT EXISTS employees (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(120) NOT NULL,
        phone VARCHAR(30) NOT NULL,
        department VARCHAR(80) NOT NULL,
        photo VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

ensure_column($conn, "employees", "photo", "VARCHAR(255) DEFAULT NULL");
ensure_column($conn, "employees", "created_at", "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");

mysqli_query(
    $conn,
    "CREATE TABLE IF NOT EXISTS admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

$adminCountResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM admin_users");
$adminCount = $adminCountResult ? (int) mysqli_fetch_assoc($adminCountResult)["total"] : 0;

if ($adminCount === 0) {
    $defaultUsername = "admin";
    $defaultPassword = password_hash("admin123", PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($conn, "INSERT INTO admin_users (username, password) VALUES (?, ?)");

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ss", $defaultUsername, $defaultPassword);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

?>
