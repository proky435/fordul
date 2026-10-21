<?php
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/mail.php';

$vissza = (string) ($_POST['vissza'] ?? '/index.php');
if (!preg_match('#^/[a-zA-Z0-9_./?=-]*$#', $vissza)) {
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
$uzenet = trim((string) ($_POST['uzenet'] ?? ''));

// honeypot: a botok láthatatlan mezője — ha kitöltötték, eldobjuk
if (($uzenet === '' || $elerhetoseg === '') || ($_POST['ceg'] ?? '') !== '') {
    header('Location: ' . $vissza . 'hiba=1');
    exit;
}

db()->prepare('INSERT INTO messages (forma, nev, elerhetoseg, vin, tipus, uzenet) VALUES (?,?,?,?,?,?)')
    ->execute([$forma, $nev, $elerhetoseg, $vin, $tipus, $uzenet]);

notify_mail(
    'Fordbonto: új ' . (['alkatresz' => 'alkatrész-igénylés', 'pentek' => 'pénteki bejelentkezés'][$forma] ?? 'üzenet'),
    "Forma: $forma\nNév: $nev\nElérhetőség: $elerhetoseg\nVIN: $vin\nTípus: $tipus\n\nÜzenet:\n$uzenet"
);

header('Location: ' . $vissza . 'ok=1');
exit;
