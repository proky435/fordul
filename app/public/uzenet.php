<?php
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/mail.php';

$vissza = (string) ($_POST['vissza'] ?? '/index.php');
if (!preg_match('#^/[a-zA-Z0-9_./?=-]*$#', $vissza) || str_starts_with($vissza, '//')) {
    $vissza = '/index.php';
}
$vissza .= (str_contains($vissza, '?') ? '&' : '?');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /index.php');
    exit;
}

csrf_check();

$forma = in_array($_POST['forma'] ?? '', ['alkatresz', 'pentek'], true) ? $_POST['forma'] : 'kapcsolat';
$nev = mb_substr(trim((string) ($_POST['nev'] ?? '')), 0, 120);
$elerhetoseg = mb_substr(trim((string) ($_POST['elerhetoseg'] ?? '')), 0, 160);
$vin = mb_substr(strtoupper(trim((string) ($_POST['vin'] ?? ''))), 0, 30);
$tipus = mb_substr(trim((string) ($_POST['tipus'] ?? '')), 0, 120);
$uzenet = mb_substr(trim((string) ($_POST['uzenet'] ?? '')), 0, 4000);

// honeypot: a botok láthatatlan mezője — ha kitöltötték, csendben „sikerrel" zárjuk
if (($_POST['ceg'] ?? '') !== '') {
    header('Location: ' . $vissza . 'ok=1');
    exit;
}
// elérhetőség: @ (e-mail) vagy legalább 6 számjegy (telefon) kelljen bele
$elervenyes = str_contains($elerhetoseg, '@')
    || preg_match_all('/\d/', $elerhetoseg) >= 6;
if ($uzenet === '' || !$elervenyes) {
    header('Location: ' . $vissza . 'hiba=1');
    exit;
}

// IP-rate-limit: max 10 űrlap-beküldés óránként ugyanarról a címről
db()->exec('CREATE TABLE IF NOT EXISTS form_attempts (ip VARCHAR(45) PRIMARY KEY, cnt INT NOT NULL DEFAULT 0, reset_at TIMESTAMP NOT NULL)');
$faIp = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
$fa = db()->prepare('SELECT cnt, reset_at FROM form_attempts WHERE ip = ?');
$fa->execute([$faIp]);
$faRow = $fa->fetch();
if ($faRow && strtotime((string) $faRow['reset_at']) < time()) {
    db()->prepare('UPDATE form_attempts SET cnt = 0, reset_at = NOW() + INTERVAL \'1 hour\' WHERE ip = ?')->execute([$faIp]);
    $faRow = ['cnt' => 0];
}
if ($faRow && (int) $faRow['cnt'] >= 10) {
    header('Location: ' . $vissza . 'hiba=1');
    exit;
}
db()->prepare('INSERT INTO form_attempts (ip, cnt, reset_at) VALUES (?, 1, NOW() + INTERVAL \'1 hour\')
               ON CONFLICT (ip) DO UPDATE SET cnt = form_attempts.cnt + 1')->execute([$faIp]);

db()->prepare('INSERT INTO messages (forma, nev, elerhetoseg, vin, tipus, uzenet) VALUES (?,?,?,?,?,?)')
    ->execute([$forma, $nev, $elerhetoseg, $vin, $tipus, $uzenet]);

notify_mail(
    'Fordbonto: új ' . (['alkatresz' => 'alkatrész-igénylés', 'pentek' => 'pénteki bejelentkezés'][$forma] ?? 'üzenet'),
    "Forma: $forma\nNév: $nev\nElérhetőség: $elerhetoseg\nVIN: $vin\nTípus: $tipus\n\nÜzenet:\n$uzenet"
);

header('Location: ' . $vissza . 'ok=1');
exit;
