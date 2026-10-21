<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('ROOT', dirname(__DIR__));
define('PUBLIC_DIR', ROOT . DIRECTORY_SEPARATOR . 'public');
define('UPLOAD_DIR', PUBLIC_DIR . DIRECTORY_SEPARATOR . 'uploads');
define('UPLOAD_URL', '/uploads');

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '_', (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('Érvénytelen kérés, töltsd újra az oldalt.');
    }
}

function int_or_null(string $v): ?int
{
    return $v === '' ? null : (int) $v;
}

// Flash-üzenet (toast) — redirect után egyszer megjelenik
function flash(string $uzenet, string $tipus = 'ok'): void
{
    $_SESSION['flash'] = ['uzenet' => $uzenet, 'tipus' => $tipus];
}

function flash_get(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// Fotó-slot: ha az assets/img/<fajl> létezik, <img>-et ad vissza,
// egyébként helykitöltőt a várt fájlnévvel.
function foto(string $fajl, string $alt, string $ph = '[ FOTÓ ]'): string
{
    if (is_file(PUBLIC_DIR . '/assets/img/' . $fajl)) {
        return '<img src="/assets/img/' . e($fajl) . '" alt="' . e($alt) . '" loading="lazy">';
    }
    return '<div class="photo-ph">' . e($ph . ' — assets/img/' . $fajl) . '</div>';
}
