<?php
$base = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
    . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$urls = ['/index.php', '/alkatreszek.php', '/ingyen.php', '/hirek.php', '/rolunk.php', '/kapcsolat.php', '/aszf.php'];
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
foreach ($urls as $u) {
    echo '<url><loc>', htmlspecialchars($base . $u, ENT_XML1), '</loc></url>';
}
echo '</urlset>';
