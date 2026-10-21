<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    // Render/proxy mögött a tényleges HTTPS az X-Forwarded-Proto-ban jön
    $https = (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' && (getenv('TRUST_PROXY') || getenv('RENDER')));
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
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

// Kliens-IP: XFF csak megbízható proxy mögött (Render / TRUST_PROXY=1) —
// ilyenkor az UTOLSó elem a proxy által látott cím (az első hamisítható).
function client_ip(): string
{
    $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $xff = trim((string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
    $ip = $remote;
    if ((getenv('TRUST_PROXY') || getenv('RENDER')) && $xff !== '') {
        $parts = explode(',', $xff);
        $ip = trim($parts[array_key_last($parts)]) ?: $remote;
    }
    return mb_substr($ip, 0, 45);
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

// Alkatrész-illusztráció: a megnevezés kulcsszavai alapján blueprint-vonalas
// SVG ikon — őszinte helykitöltő fotó helyett (nem „hamis fotó").
function part_icon(string $megnevezes): string
{
    $n = mb_strtolower($megnevezes);
    $svg = static function (string $body): string {
        return '<svg viewBox="0 0 64 64" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
            . $body . '</g></svg>';
    };
    $ik = match (true) {
        str_contains($n, 'lámpa'), str_contains($n, 'világítás'), str_contains($n, 'fényszóró')
            => $svg('<path d="M10 32c0-11 11-19 26-19h14v38H36c-15 0-26-8-26-19Z"/><path d="M54 22h6M54 32h8M54 42h6"/><path d="M34 24c-5 1-9 4-10 8"/>'),
        str_contains($n, 'lökhárító')
            => $svg('<path d="M10 30h44v9c0 4-4 7-9 7H19c-5 0-9-3-9-7v-9Z"/><path d="M16 22h32l6 8H10l6-8Z"/><circle cx="20" cy="37" r="3"/><circle cx="44" cy="37" r="3"/>'),
        str_contains($n, 'tükör')
            => $svg('<path d="M16 44v-8c0-2 1-4 3-4h3"/><rect x="24" y="14" width="26" height="20" rx="5"/><path d="M28 18l14 12"/>'),
        str_contains($n, 'ajtó')
            => $svg('<rect x="18" y="8" width="28" height="48" rx="3"/><path d="M18 24h28"/><path d="M22 32h8"/><path d="M18 44h28"/>'),
        str_contains($n, 'ablak'), str_contains($n, 'szélvédő')
            => $svg('<rect x="8" y="14" width="48" height="36" rx="4"/><path d="M12 46l40-28"/><path d="M18 50l28-20"/>'),
        str_contains($n, 'felni'), str_contains($n, 'kerék'), str_contains($n, 'dísztárcsa'), str_contains($n, 'gum')
            => $svg('<circle cx="32" cy="32" r="22"/><circle cx="32" cy="32" r="8"/><path d="M32 10v14M32 40v14M10 32h14M40 32h14"/><circle cx="32" cy="32" r="14"/>'),
        str_contains($n, 'fék'), str_contains($n, 'tárcsa'), str_contains($n, 'betét')
            => $svg('<circle cx="32" cy="32" r="20"/><circle cx="32" cy="32" r="7"/><circle cx="21" cy="24" r="2.5"/><circle cx="43" cy="24" r="2.5"/><circle cx="21" cy="40" r="2.5"/><circle cx="43" cy="40" r="2.5"/><circle cx="32" cy="47" r="2.5"/><circle cx="32" cy="17" r="2.5"/>'),
        str_contains($n, 'motor'), str_contains($n, 'henger'), str_contains($n, 'blokk')
            => $svg('<path d="M16 26h6v-6h10v6h14v6h6v10h-6v8H16v-8h-6V32h6v-6Z"/><path d="M26 14h12M32 20v-6"/><path d="M22 50v-8M42 50v-8"/>'),
        str_contains($n, 'váltó'), str_contains($n, 'sebesség'), str_contains($n, 'kuplung'), str_contains($n, 'lendkerék')
            => $svg('<circle cx="32" cy="32" r="14"/><circle cx="32" cy="32" r="5"/><path d="M32 10v7M32 47v7M10 32h7M47 32h7M17 17l5 5M42 42l5 5M47 17l-5 5M22 42l-5 5"/>'),
        str_contains($n, 'hűtő'), str_contains($n, 'klíma'), str_contains($n, 'intercooler'), str_contains($n, 'ventilátor'), str_contains($n, 'radiátor'), str_contains($n, 'fűtés')
            => $svg('<rect x="12" y="18" width="40" height="28" rx="3"/><path d="M19 18v28M26 18v28M33 18v28M40 18v28M47 18v28"/><path d="M6 26h6M6 38h6M52 26h6M52 38h6"/>'),
        str_contains($n, 'ülés'), str_contains($n, 'fejtámla')
            => $svg('<path d="M24 8v18a8 8 0 0 0 8 8h10a10 10 0 0 1 10 10v12"/><path d="M14 56h40"/><path d="M24 30h12"/>'),
        str_contains($n, 'kormány'), str_contains($n, 'műszer'), str_contains($n, 'kilométer')
            => $svg('<circle cx="32" cy="32" r="20"/><circle cx="32" cy="32" r="5"/><path d="M32 27V14M17 41l11-7M47 41l-11-7"/>'),
        str_contains($n, 'leng'), str_contains($n, 'futómű'), str_contains($n, 'rugó'), str_contains($n, 'csillapító')
            => $svg('<path d="M26 8h12M26 56h12"/><path d="M26 14l12 6-12 6 12 6-12 6 12 6-12 6"/>'),
        str_contains($n, 'generátor'), str_contains($n, 'önindító'), str_contains($n, 'akku'), str_contains($n, 'gyújtás'), str_contains($n, 'biztosíték')
            => $svg('<rect x="10" y="22" width="44" height="28" rx="3"/><path d="M18 22v-6h10v6M36 22v-6h10v6"/><path d="M18 36h8M38 36h8M42 32v8"/>'),
        str_contains($n, 'híd'), str_contains($n, 'differenciál')
            => $svg('<path d="M8 30h48M8 34h48"/><circle cx="8" cy="32" r="5"/><circle cx="56" cy="32" r="5"/><rect x="25" y="24" width="14" height="16" rx="4"/>'),
        str_contains($n, 'kipufogó'), str_contains($n, 'katalizátor')
            => $svg('<path d="M6 42h14v-8H10"/><path d="M20 42c0-12 10-10 10-20h4c0 14 12 12 12 22v8h-10v-8"/><path d="M50 52h8"/>'),
        default => $svg('<path d="M32 8l22 11v26L32 56 10 45V19L32 8Z"/><path d="M10 19l22 11 22-11M32 30v26"/>'),
    };
    return '<div class="picon"><span class="picon-svg">' . $ik . '</span><span class="picon-t mono">FOTÓ KÉSZÜL</span></div>';
}
