<?php
// Mobil „fotópont": telefonról gyors tételfelvitel — megnevezés + ár + fotó,
// a többi mező később az asztali adminban pótolható.
require_once __DIR__ . '/../../inc/auth.php';
require_once __DIR__ . '/../../inc/kep.php';
require_login();
$pdo = db();
$hiba = '';

$katNev = ['bontott' => 'Bontott', 'gyari' => 'Gyári új', 'utangyartott' => 'Utángyártott'];
$jarNev = ['szemely' => 'Személyautó', 'haszon' => 'Haszongépjármű'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $megnevezes = mb_substr(trim((string) ($_POST['megnevezes'] ?? '')), 0, 200);
    $tipus = mb_substr(trim((string) ($_POST['tipus'] ?? '')), 0, 120);
    $kategoria = isset($katNev[$_POST['kategoria'] ?? '']) ? $_POST['kategoria'] : 'bontott';
    $jarmu = isset($jarNev[$_POST['jarmu'] ?? '']) ? $_POST['jarmu'] : 'szemely';
    $ar = int_or_null(trim((string) ($_POST['ar'] ?? '')));

    $foto = null;
    $fe = $_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($fe === UPLOAD_ERR_OK) {
        $foto = kep_feldolgozas($_FILES['foto']['tmp_name'], (int) $_FILES['foto']['size'], $hiba);
    } elseif ($fe !== UPLOAD_ERR_NO_FILE) {
        $hiba = 'A fotó feltöltése meghiúsult — túl nagy a fájl?';
    }

    if ($megnevezes === '') {
        $hiba = 'A megnevezés kötelező.';
    }
    if (!$hiba) {
        $pdo->prepare('INSERT INTO parts (kategoria, jarmu, tipus, megnevezes, ar, foto, aktiv) VALUES (?,?,?,?,?,?,?)')
            ->execute([$kategoria, $jarmu, $tipus, $megnevezes, $ar, $foto, tf(true)]);
        // sticky: típus + kategória + jármű megmarad a következő tételhez
        $_SESSION['gyors_sticky'] = ['tipus' => $tipus, 'kategoria' => $kategoria, 'jarmu' => $jarmu];
        header('Location: /admin/gyors.php?ok=1');
        exit;
    }
}

$sticky = $_SESSION['gyors_sticky'] ?? [];
$title = 'Admin — Gyors felvitel';
$anav = 'gyors';
require __DIR__ . '/../../inc/fejlec.php';
require __DIR__ . '/../../inc/adminnav.php';
?>
<div class="adminwrap" style="max-width:560px">
  <h2>Gyors felvitel <span class="mono" style="font-size:12px;color:var(--mut)">(telefonról, a telepről)</span></h2>
  <?php if (isset($_GET['ok'])): ?><div class="note" style="color:var(--accent,#1e7d32);border:1px solid var(--accent,#1e7d32);padding:10px 14px;margin-bottom:16px">Mentve! Jöhet a következő.</div><?php endif; ?>
  <?php if ($hiba): ?><div class="err"><?= e($hiba) ?></div><?php endif; ?>

  <div class="panel">
    <form class="aform" method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="field"><label class="mono">Fotó</label>
        <input name="foto" type="file" accept="image/*" capture="environment">
      </div>
      <div class="field"><label class="mono">Megnevezés *</label>
        <input name="megnevezes" required placeholder="pl. jobb első lökhárító" autofocus>
      </div>
      <div class="field"><label class="mono">Ford típus</label>
        <input name="tipus" value="<?= e($sticky['tipus'] ?? '') ?>" placeholder="pl. Focus MK3">
      </div>
      <div class="field"><label class="mono">Ár (Ft)</label>
        <input name="ar" type="number" min="0" inputmode="numeric" placeholder="—">
      </div>
      <div class="field"><label class="mono">Kategória</label>
        <select name="kategoria">
          <?php foreach ($katNev as $k => $n): ?><option value="<?= $k ?>" <?= ($sticky['kategoria'] ?? 'bontott') === $k ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label class="mono">Járműtípus</label>
        <select name="jarmu">
          <option value="szemely"<?= ($sticky['jarmu'] ?? 'szemely') === 'szemely' ? ' selected' : '' ?>>Személyautó</option>
          <option value="haszon"<?= ($sticky['jarmu'] ?? '') === 'haszon' ? ' selected' : '' ?>>Haszongépjármű</option>
        </select>
      </div>
      <button class="btn solid" type="submit" style="width:100%;padding:14px;font-size:16px">Tétel felvétele</button>
      <p class="note" style="margin-top:10px">OEM cikkszám, motorkód és galéria később pótolható az Alkatrészek listában.</p>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../../inc/lablec.php'; ?>
