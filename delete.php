<?php

include "auth.php";
include "helpers.php";

require_login();

$id = max(1, (int) ($_GET["id"] ?? 0));

$selectStmt = mysqli_prepare($conn, "SELECT photo FROM employees WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($selectStmt, "i", $id);
mysqli_stmt_execute($selectStmt);
$result = mysqli_stmt_get_result($selectStmt);
$employee = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($selectStmt);

if ($employee) {
    delete_employee_photo($employee["photo"]);

    $deleteStmt = mysqli_prepare($conn, "DELETE FROM employees WHERE id = ?");
    mysqli_stmt_bind_param($deleteStmt, "i", $id);
    mysqli_stmt_execute($deleteStmt);
    mysqli_stmt_close($deleteStmt);
}

header("Location: index.php");
exit;

?>
