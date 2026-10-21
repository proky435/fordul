<?php
require_once __DIR__ . '/../../inc/auth.php';
require_once __DIR__ . '/../../inc/kep.php';
require_login();
$pdo = db();
$hiba = '';

$katNev = ['bontott' => 'Bontott', 'gyari' => 'Gyári új', 'utangyartott' => 'Utángyártott'];
$jarNev = ['szemely' => 'Személyautó', 'haszon' => 'Haszongépjármű'];

// Félbehagyott importok árva tmp-mappáinak takarítása (1 óránál régebbiek)
foreach (glob(sys_get_temp_dir() . '/afimp_*') ?: [] as $dir) {
    if (is_dir($dir) && (int) filemtime($dir) < time() - 3600) {
        foreach (glob($dir . '/*') ?: [] as $f) @unlink($f);
        @rmdir($dir);
    }
}

// Minta-CSV letöltése
if (isset($_GET['sablon'])) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="alkatresz-import.csv"');
    echo "\xEF\xBB\xBF"; // UTF-8 BOM az Excelhez
    echo "megnevezes;tipus;ar;kategoria;jarmu;cikkszam;motorkod;foto\n";
    echo "Jobb első lökhárító;Focus MK3;28000;bontott;szemely;4M51-17K946-A;;lokharito.jpg\n";
    exit;
}

// Előnézet elvetése
if (isset($_GET['megse']) && !empty($_SESSION['import'])) {
    foreach (glob($_SESSION['import']['tmp'] . '/*') ?: [] as $f) @unlink($f);
    @rmdir($_SESSION['import']['tmp']);
    unset($_SESSION['import']);
    header('Location: /admin/import.php');
    exit;
}

// CSV sor feldolgozása → [megnevezes, tipus, ar, kategoria, jarmu, cikkszam, motorkod, foto]
function csv_sor(array $r, array $katNev, array $jarNev): array
{
    $r = array_map('trim', $r);
    $r += array_fill(0, 8, '');
    return [
        'megnevezes' => $r[0],
        'tipus' => $r[1],
        'ar' => int_or_null($r[2]),
        'kategoria' => isset($katNev[strtolower($r[3])]) ? strtolower($r[3]) : 'bontott',
        'jarmu' => isset($jarNev[strtolower($r[4])]) ? strtolower($r[4]) : 'szemely',
        'cikkszam' => $r[5],
        'motorkod' => $r[6],
        'foto' => basename($r[7]),
        'hiba' => $r[0] === '' ? 'Hiányzó megnevezés' : null,
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    // === 1. lépés: CSV + fotók feltöltése, előnézet ===
    if ($action === 'upload') {
        $csvOk = ($_FILES['csv']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
            && strtolower(pathinfo((string) $_FILES['csv']['name'], PATHINFO_EXTENSION)) === 'csv';
        if (!$csvOk) {
            $hiba = 'CSV fájl szükséges (.csv).';
        } else {
            $tartalom = file_get_contents($_FILES['csv']['tmp_name']);
            $sorok = preg_split('/\r\n|\r|\n/', (string) $tartalom);
            $fejlecSor = array_shift($sorok);
            // Elválasztó felismerése: ; vagy ,
            $delim = substr_count($fejlecSor, ';') >= substr_count($fejlecSor, ',') ? ';' : ',';

            $adatSorok = [];
            $elsoFejlec = mb_strtolower((string) $fejlecSor);
            $headerVan = str_contains($elsoFejlec, 'megnevezes') || str_contains($elsoFejlec, 'nev');
            if (!$headerVan) {
                array_unshift($sorok, $fejlecSor);
            }
            foreach ($sorok as $sor) {
                if (trim($sor) === '') continue;
                $adatSorok[] = csv_sor(str_getcsv($sor, $delim), $katNev, $jarNev);
            }

            // Fotók mentése a tmp-be a fájlnév-párosításhoz
            $fotok = [];
            $tmpDir = sys_get_temp_dir() . '/afimp_' . bin2hex(random_bytes(4));
            @mkdir($tmpDir, 0777, true);
            foreach ((array) ($_FILES['fotok']['name'] ?? []) as $i => $n) {
                if (($_FILES['fotok']['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $n === '') continue;
                $cel = $tmpDir . '/' . basename($n);
                if (move_uploaded_file($_FILES['fotok']['tmp_name'][$i], $cel)) {
                    $fotok[mb_strtolower(basename($n))] = $cel;
                }
            }

            $_SESSION['import'] = ['rows' => $adatSorok, 'fotok' => $fotok, 'tmp' => $tmpDir];
            if (!$adatSorok) $hiba = 'A CSV-ben nincs feldolgozható sor.';
        }
    }

    // === 2. lépés: jóváhagyás → beszúrás ===
    if ($action === 'commit' && !empty($_SESSION['import'])) {
        $imp = $_SESSION['import'];
        $ins = $pdo->prepare('INSERT INTO parts (kategoria, jarmu, tipus, megnevezes, cikkszam, motorkod, statusz, ar, foto, aktiv) VALUES (?,?,?,?,?,?,?,?,?,?)');
        $db = 0; $kihagy = 0;
        foreach ($imp['rows'] as $row) {
            if ($row['hiba']) { $kihagy++; continue; }
            $foto = null;
            $fkey = mb_strtolower($row['foto']);
            if ($row['foto'] !== '' && isset($imp['fotok'][$fkey])) {
                $foto = kep_feldolgozas($imp['fotok'][$fkey], filesize($imp['fotok'][$fkey]), $hibaKep);
            }
            $ins->execute([$row['kategoria'], $row['jarmu'], $row['tipus'], mb_substr($row['megnevezes'], 0, 200), mb_substr($row['cikkszam'], 0, 60), mb_substr($row['motorkod'], 0, 40), 'raktaron', $row['ar'], $foto, tf(true)]);
            $db++;
        }
        // tmp takarítás
        foreach (glob($imp['tmp'] . '/*') ?: [] as $f) @unlink($f);
        @rmdir($imp['tmp']);
        unset($_SESSION['import']);
        flash("$db tétel importálva" . ($kihagy ? " ($kihagy kihagyva hiba miatt)" : '') . '.');
        header('Location: /admin/parts.php');
        exit;
    }
}

$elo = $_SESSION['import'] ?? null;
$title = 'Admin — CSV import';
$anav = 'import';
require __DIR__ . '/../../inc/fejlec.php';
require __DIR__ . '/../../inc/adminnav.php';
?>
<div class="adminwrap">
  <h2>Alkatrész-import (CSV)</h2>
  <?php if ($hiba): ?><div class="err"><?= e($hiba) ?></div><?php endif; ?>

  <div class="panel" style="margin-bottom:20px">
    <h3>Hogyan működik?</h3>
    <ol style="font-size:14px;line-height:1.7;padding-left:20px">
      <li>Töltsd le a <a href="/admin/import.php?sablon=1">minta CSV-t</a> — Excelben szerkeszthető (mentés: „CSV pontosvesszővel").</li>
      <li>Oszlopok: <code>megnevezes;tipus;ar;kategoria;jarmu;cikkszam;motorkod;foto</code> — csak a megnevezés kötelező, a többi üresen is maradhat.</li>
      <li>A <code>foto</code> oszlopba a kép fájlnevét írd (pl. <code>lokharito.jpg</code>), és jelöld be ugyanazt a fájlt alul — a rendszer automatikusan párosítja, átméretezi és WebP-be menti.</li>
      <li>kategoria: <code>bontott</code>/<code>gyari</code>/<code>utangyartott</code> · jarmu: <code>szemely</code>/<code>haszon</code></li>
    </ol>
  </div>

  <?php if ($elo): ?>
  <div class="panel">
    <h3>Előnézet — <?= count($elo['rows']) ?> sor, <?= count($elo['fotok']) ?> fotó</h3>
    <table class="atable">
      <thead><tr><th>Megnevezés</th><th>Típus</th><th>Ár</th><th>Kategória</th><th>Jármű</th><th>Cikkszám</th><th>Fotó</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($elo['rows'] as $r): ?>
      <tr<?= $r['hiba'] ? ' class="off"' : '' ?>>
        <td><strong><?= e($r['megnevezes'] ?: '—') ?></strong></td>
        <td><?= e($r['tipus']) ?></td>
        <td class="mono"><?= $r['ar'] !== null ? number_format($r['ar'], 0, ',', ' ') : '—' ?></td>
        <td class="mono"><?= e($katNev[$r['kategoria']]) ?></td>
        <td class="mono"><?= e($jarNev[$r['jarmu']]) ?></td>
        <td class="mono" style="font-size:11px"><?= e($r['cikkszam']) ?><?= $r['motorkod'] ? ' / ' . e($r['motorkod']) : '' ?></td>
        <td class="mono" style="font-size:11px"><?= $r['foto'] ? (isset($elo['fotok'][mb_strtolower($r['foto'])]) ? '✓ ' . e($r['foto']) : '✗ nincs meg a fájl') : '—' ?></td>
        <td class="mono" style="font-size:11px;color:var(--danger)"><?= e($r['hiba'] ?? '') ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <form method="post" style="margin-top:14px">
      <?= csrf_field() ?><input type="hidden" name="action" value="commit">
      <button class="btn solid" type="submit">Import jóváhagyása</button>
      <a class="btn ghost" href="/admin/import.php?megse=1">Elvetés</a>
    </form>
  </div>
  <?php else: ?>
  <div class="panel">
    <h3>1. lépés — fájlok feltöltése</h3>
    <form class="aform" method="post" enctype="multipart/form-data">
      <?= csrf_field() ?><input type="hidden" name="action" value="upload">
      <div class="field"><label class="mono">CSV fájl *</label>
        <input name="csv" type="file" accept=".csv,text/csv" required>
      </div>
      <div class="field"><label class="mono">Fotók (opcionális, több is választható)</label>
        <input name="fotok[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
        <span class="mono" style="font-size:11px;color:var(--mut)">A fájlnevek egyezzenek a CSV „foto" oszlopával.</span>
      </div>
      <button class="btn solid" type="submit">Előnézet</button>
    </form>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../inc/lablec.php'; ?>
