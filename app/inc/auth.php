<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

function logged_in(): bool
{
    return !empty($_SESSION['admin']);
}

function require_login(): void
{
    if (!logged_in()) {
        header('Location: /admin/login.php');
        exit;
    }
}
