<?php

include_once "db.php";

function is_logged_in(): bool
{
    return isset($_SESSION["admin_id"]);
}

function require_login(): void
{
    if (!is_logged_in()) {
        header("Location: login.php");
        exit;
    }
}

function redirect_if_logged_in(): void
{
    if (is_logged_in()) {
        header("Location: index.php");
        exit;
    }
}

function current_admin_name(): string
{
    return $_SESSION["admin_username"] ?? "Admin";
}

?>
