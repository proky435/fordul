<?php
require_once __DIR__ . '/config.php';
$active = $active ?? '';
$pageTitle = isset($title) ? $title . ' — Autó-Fordul Kft' : 'Autó-Fordul Kft — Ford-autóbontó és alkatrész-üzlet';

$nav = [
    'kezdolap'    => ['/index.php', 'Kezdőlap'],
    'alkatreszek' => ['/alkatreszek.php', 'Alkatrészek'],
    'ingyen'      => ['/ingyen.php', 'Ingyen adjuk'],
    'hirek'       => ['/hirek.php', 'Hírek'],
    'rolunk'      => ['/rolunk.php', 'Rólunk'],
    'kapcsolat'   => ['/kapcsolat.php', 'Kapcsolat'],
];
?>
<!DOCTYPE html>
<html lang="hu" data-theme="vilagos">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($meta_desc ?? 'Autó-Fordul Kft — Ford-specialista autóbontó és alkatrész-üzlet Budapesten, 2003 óta. Bontott, gyári új és utángyártott Ford alkatrészek garanciával.') ?>">
<meta property="og:title" content="Autó-Fordul Kft — Ford-autóbontó és alkatrész-üzlet">
<meta property="og:description" content="Bontott, gyári új és utángyártott Ford alkatrészek garanciával — 1186 Budapest, Besence u. 8. Köszönjük, hogy hozzánk Fordul!">
<meta property="og:type" content="website">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='10' fill='%23003478'/%3E%3Ctext x='32' y='43' font-family='Arial' font-weight='900' font-size='30' fill='%23ffffff' text-anchor='middle'%3EAF%3C/text%3E%3C/svg%3E">
<script>
try{var t=localStorage.getItem('af-theme');
if(t!=='vilagos'&&t!=='sotet'){t=matchMedia('(prefers-color-scheme: dark)').matches?'sotet':'vilagos';}
document.documentElement.dataset.theme=t;}catch(e){}
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&family=Archivo:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/style.css?v=<?= @filemtime(PUBLIC_DIR . '/assets/css/style.css') ?>">
<script type="application/ld+json">
<?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'AutoPartsStore',
    'name' => 'Autó-Fordul Kft.',
    'description' => 'Ford-specialista autóbontó és alkatrész-üzlet Budapesten, 2003 óta. Bontott, gyári új és utángyártott Ford alkatrészek garanciával.',
    'address' => [
        '@type' => 'PostalAddress',
        'streetAddress' => 'Besence u. 8.',
        'postalCode' => '1186',
        'addressLocality' => 'Budapest',
        'addressCountry' => 'HU',
    ],
    'telephone' => '+36-1-290-3903',
    'email' => 'fordautobonto@gmail.com',
    'openingHoursSpecification' => [[
        '@type' => 'OpeningHoursSpecification',
        'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday'],
        'opens' => '08:30',
        'closes' => '17:00',
    ], [
        '@type' => 'OpeningHoursSpecification',
        'dayOfWeek' => 'Friday',
        'opens' => '08:30',
        'closes' => '14:00',
    ]],
    'foundingDate' => '2003',
    'slogan' => 'Mi értünk Ford-ul!',
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?>
</script>
</head>
<body>
<div class="hazard" aria-hidden="true"></div>
<div class="topbar">
  <div class="wrap tb-in">
    <div class="mono">TEL <b>+36 1 290 3903</b> · <b>+36 70 582 1102</b> · <b>+36 30 941 3921</b></div>
    <div class="mono">NYITVA: H–CS 8:30–17:00 · P 8:30–14:00</div>
  </div>
</div>
<div class="notice">
  <div class="wrap notice-in">
    <span class="ntag mono">FIGYELEM</span>
    <div>2025.05.01-től <strong>péntekenként</strong> vásárlás csak <strong>telefonos egyeztetéssel</strong>: <a href="tel:+36309413921">+36 30 941 3921</a></div>
  </div>
</div>
<header class="site">
  <div class="wrap header-in">
    <a class="brand" href="/index.php">
      <span class="name osw">Autó-Fordul<em> Kft.</em></span>
      <span class="sub mono">Ford-autóbontó · alkatrész-üzlet · szerviz — est. 2003</span>
    </a>
    <nav class="main" id="mainNav">
      <ul>
        <?php foreach ($nav as $key => [$href, $label]): ?>
        <li><a<?= $active === $key ? ' class="sel"' : '' ?> href="<?= $href ?>"><?= $label ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <div class="h-tools">
      <button id="themeToggle" class="tt" type="button" aria-label="Műszakváltás" title="Műszakváltás">
        <span class="mono tt-lbl">MŰSZAK</span><span class="tt-ic" aria-hidden="true"></span>
      </button>
      <button id="menuBtn" class="hamb" type="button" aria-label="Menü" aria-expanded="false">☰</button>
    </div>
  </div>
</header>
<main>
