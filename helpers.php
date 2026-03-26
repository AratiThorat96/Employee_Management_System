<?php

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function bind_stmt_params(mysqli_stmt $stmt, string $types, array $values): bool
{
    $refs = [];

    foreach ($values as $index => $value) {
        $values[$index] = $value;
        $refs[$index] = &$values[$index];
    }

    return mysqli_stmt_bind_param($stmt, $types, ...$refs);
}

function employee_upload_directory(): string
{
    return __DIR__ . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR . "employees";
}

function ensure_employee_upload_directory(): void
{
    $directory = employee_upload_directory();

    if (!is_dir($directory)) {
        mkdir($directory, 0777, true);
    }
}

function upload_employee_photo(string $fieldName, ?string $currentPhoto = null): array
{
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]["error"] === UPLOAD_ERR_NO_FILE) {
        return [true, $currentPhoto, null];
    }

    $file = $_FILES[$fieldName];

    if ($file["error"] !== UPLOAD_ERR_OK) {
        return [false, $currentPhoto, "Photo upload failed."];
    }

    if ($file["size"] > 2 * 1024 * 1024) {
        return [false, $currentPhoto, "Photo must be 2MB or smaller."];
    }

    $extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $allowedExtensions = ["jpg", "jpeg", "png", "webp"];

    if (!in_array($extension, $allowedExtensions, true)) {
        return [false, $currentPhoto, "Only JPG, PNG, and WEBP images are allowed."];
    }

    $imageInfo = @getimagesize($file["tmp_name"]);

    if ($imageInfo === false) {
        return [false, $currentPhoto, "Uploaded file is not a valid image."];
    }

    ensure_employee_upload_directory();

    $fileName = uniqid("employee_", true) . "." . $extension;
    $targetPath = employee_upload_directory() . DIRECTORY_SEPARATOR . $fileName;

    if (!move_uploaded_file($file["tmp_name"], $targetPath)) {
        return [false, $currentPhoto, "Unable to save uploaded photo."];
    }

    if (!empty($currentPhoto)) {
        delete_employee_photo($currentPhoto);
    }

    return [true, "uploads/employees/" . $fileName, null];
}

function delete_employee_photo(?string $photoPath): void
{
    if (empty($photoPath)) {
        return;
    }

    $normalizedPath = str_replace(["/", "\\"], DIRECTORY_SEPARATOR, $photoPath);
    $fullPath = __DIR__ . DIRECTORY_SEPARATOR . ltrim($normalizedPath, DIRECTORY_SEPARATOR);

    if (is_file($fullPath)) {
        unlink($fullPath);
    }
}

function fetch_all_employees(mysqli $conn): array
{
    $employees = [];
    $result = mysqli_query($conn, "SELECT id, name, email, phone, department, photo, created_at FROM employees ORDER BY id DESC");

    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $employees[] = $row;
        }
    }

    return $employees;
}

function pdf_text_escape(string $text): string
{
    return str_replace(["\\", "(", ")"], ["\\\\", "\\(", "\\)"], $text);
}

?>
