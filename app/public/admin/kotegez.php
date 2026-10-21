<?php
require_once __DIR__ . '/../../inc/auth.php';
require_login();
$pdo = db();
$hiba = '';

$katNev = ['bontott' => 'Bontott', 'gyari' => 'Gyári új', 'utangyartott' => 'Utángyártott'];
$jarNev = ['szemely' => 'Személyautó', 'haszon' => 'Haszongépjármű'];

// Tipikus bontott tételek pipa-listához
$preset = [
    'Első lökhárító', 'Hátsó lökhárító', 'Bal első lámpa', 'Jobb első lámpa',
    'Bal hátsó lámpa', 'Jobb hátsó lámpa', 'Bal tükör (elektromos)', 'Jobb tükör (elektromos)',
    'Bal első ajtó', 'Jobb első ajtó', 'Bal hátsó ajtó', 'Jobb hátsó ajtó',
    'Motorháztető', 'Csomagtérajtó', 'Bal első sárvédő', 'Jobb első sárvédő',
    'Szélvédő', 'Klímakompresszor', 'Generátor', 'Önindító',
    'Vízhűtő', 'Intercooler', 'Kormánymű', 'Műszerfal',
    'Fejegység', 'Bal első ülés', 'Jobb első ülés', 'Hátsó üléssor',
];

$d = null;
if (isset($_GET['d']) || isset($_POST['d'])) {
    $id = (int) ($_GET['d'] ?? $_POST['d']);
    $st = $pdo->prepare("SELECT d.*, t.jarmu AS reg_jarmu, t.motorkod AS reg_motorkod
        FROM dismantling d
        LEFT JOIN tipusok t ON lower(regexp_replace(d.tipus, '^ford\\s+', '', 'i'))
            LIKE lower(regexp_replace(regexp_replace(t.nev, '^ford\\s+', '', 'i'), '\\s+\\d{4}.*$', '')) || '%'
        WHERE d.id = ? ORDER BY length(COALESCE(t.nev, '')) DESC");
    $st->execute([$id]);
    $d = $st->fetch() ?: null;
}
$donorok = $pdo->query('SELECT id, tipus, evjarat, motor, szin FROM dismantling WHERE aktiv ORDER BY letrehozva DESC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'batch' && $d) {
        $kategoria = isset($katNev[$_POST['kategoria'] ?? '']) ? $_POST['kategoria'] : 'bontott';
        $jarmu = isset($jarNev[$_POST['jarmu'] ?? '']) ? $_POST['jarmu'] : 'szemely';
        $tipus = trim((string) ($_POST['tipus'] ?? ''));
        $motorkod = mb_substr(trim((string) ($_POST['motorkod'] ?? '')), 0, 40);
        $cikkszamPrefix = mb_substr(trim((string) ($_POST['cikkszam'] ?? '')), 0, 50);

        $ins = $pdo->prepare('INSERT INTO parts (kategoria, jarmu, tipus, megnevezes, cikkszam, motorkod, statusz, ar, foto, foto_donor, aktiv) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
        $donorFoto = trim((string) ($d['foto'] ?? '')) ?: null;
        $db = 0;

        // Pipált preset-tételek (+ opcionális ár a sorban)
        foreach ((array) ($_POST['p'] ?? []) as $idx => $on) {
            $i = (int) $idx;
            if (!isset($preset[$i])) continue;
            $ar = int_or_null(trim((string) ($_POST['pa'][$i] ?? '')));
            $ins->execute([$kategoria, $jarmu, $tipus, $preset[$i], $cikkszamPrefix, $motorkod, 'raktaron', $ar, $donorFoto, tf($donorFoto !== null), tf(true)]);
            $db++;
        }

        // Egyedi sorok: nev[] + ear[]
        foreach ((array) ($_POST['nev'] ?? []) as $i => $nev) {
            $nev = trim((string) $nev);
            if ($nev === '') continue;
            $ar = int_or_null(trim((string) ($_POST['ear'][$i] ?? '')));
            $ins->execute([$kategoria, $jarmu, $tipus, mb_substr($nev, 0, 200), $cikkszamPrefix, $motorkod, 'raktaron', $ar, $donorFoto, tf($donorFoto !== null), tf(true)]);
            $db++;
        }

        if ($db === 0) {
            $hiba = 'Jelölj be legalább egy tételt, vagy írj be egyéb megnevezést.';
        } else {
            flash("$db alkatrész felvéve a(z) {$d['tipus']}-hoz.");
            header('Location: /admin/parts.php');
            exit;
        }
    }
}

$title = 'Admin — Kötegelt felvitel';
$anav = 'kotegez';
require __DIR__ . '/../../inc/fejlec.php';
require __DIR__ . '/../../inc/adminnav.php';
?>
<div class="adminwrap">
  <h2>Kötegelt alkatrész-felvitel</h2>
  <?php if ($hiba): ?><div class="err"><?= e($hiba) ?></div><?php endif; ?>

  <div class="panel" style="margin-bottom:20px">
    <h3>Donorautó kiválasztása</h3>
    <?php if ($donorok): ?>
    <div class="donor-grid">
      <?php foreach ($donorok as $dd): ?>
      <a class="btn <?= $d && $d['id'] === $dd['id'] ? 'solid' : 'ghost' ?> small" href="/admin/kotegez.php?d=<?= (int)$dd['id'] ?>">
        <?= e($dd['tipus']) ?><?= $dd['evjarat'] ? ' (' . e($dd['evjarat']) . ')' : '' ?>
      </a>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <p class="note">Előbb vegyél fel donorautót az „Éppen bontjuk" menüpontban!</p>
    <?php endif; ?>
  </div>

  <?php if ($d): ?>
  <form class="aform" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="batch">
    <input type="hidden" name="d" value="<?= (int)$d['id'] ?>">

    <div class="panel" style="margin-bottom:20px">
      <h3>Közös adatok — <?= e($d['tipus']) ?><?= $d['evjarat'] ? ' (' . e($d['evjarat']) . ')' : '' ?></h3>
      <div class="field"><label class="mono">Kategória</label>
        <select name="kategoria">
          <?php foreach ($katNev as $k => $n): ?><option value="<?= $k ?>" <?= $k === 'bontott' ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label class="mono">Járműtípus</label>
        <select name="jarmu">
          <option value="szemely">Személyautó</option>
          <option value="haszon"<?= ($d['reg_jarmu'] ?? '') === 'haszon' ? ' selected' : '' ?>>Haszongépjármű</option>
        </select>
      </div>
      <div class="field"><label class="mono">Ford típus (rákerül minden tételre)</label>
        <input name="tipus" list="fordtipusok" value="<?= e($d['tipus']) ?>">
      </div>
      <div class="field"><label class="mono">Motorkód / váltókód</label>
        <input name="motorkod" value="<?= e($d['motor'] ?: ($d['reg_motorkod'] ?? '')) ?>" placeholder="pl. UFBA">
      </div>
      <div class="field"><label class="mono">OEM cikkszám-előtag (opcionális)</label>
        <input name="cikkszam" placeholder="pl. 7M5M-… — ha minden tételnek ugyanaz a szériája">
      </div>
    </div>

    <div class="panel">
      <h3>Pipáld be, ami jó az autóból — soronként adhatsz árat</h3>
      <table class="atable">
        <thead><tr><th></th><th>Megnevezés</th><th style="width:160px">Ár (Ft)</th></tr></thead>
        <tbody>
        <?php foreach ($preset as $i => $nev): ?>
        <tr>
          <td style="width:36px;text-align:center"><input type="checkbox" name="p[<?= $i ?>]" value="1"></td>
          <td><?= e($nev) ?></td>
          <td><input name="pa[<?= $i ?>]" type="number" min="0" placeholder="—" style="width:100%"></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>

      <h3 style="margin-top:20px">Egyéb tételek</h3>
      <table class="atable">
        <thead><tr><th>Megnevezés</th><th style="width:160px">Ár (Ft)</th></tr></thead>
        <tbody>
        <?php for ($i = 0; $i < 4; $i++): ?>
        <tr>
          <td><input name="nev[]" placeholder="pl. bal hátsó lengőkar" style="width:100%"></td>
          <td><input name="ear[]" type="number" min="0" placeholder="—" style="width:100%"></td>
        </tr>
        <?php endfor; ?>
        </tbody>
      </table>

      <p class="note" style="margin:12px 0">Fotókat utólag töltesz fel tételenként az Alkatrészek listában — itt csak a tételek jönnek létre.</p>
      <div class="form-row">
        <button class="btn solid" type="submit">Tételek felvétele</button>
        <a class="btn ghost" href="/admin/dismantling.php">Vissza a bontási listához</a>
      </div>
    </div>
    <?= tipus_datalist($pdo) ?>
  </form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../inc/lablec.php'; ?>
