<?php
require_once __DIR__ . '/../../inc/auth.php';
require_once __DIR__ . '/../../inc/kep.php';
require_login();
$pdo = db();
$hiba = '';

$katNev = ['bontott' => 'Bontott', 'gyari' => 'Gyári új', 'utangyartott' => 'Utángyártott'];
$jarNev = ['szemely' => 'Személyautó', 'haszon' => 'Haszongépjármű'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $st = $pdo->prepare('SELECT foto, fotok FROM parts WHERE id = ?');
        $st->execute([(int) $_POST['id']]);
        $r = $st->fetch() ?: ['foto' => '', 'fotok' => ''];
        $pdo->prepare('DELETE FROM parts WHERE id = ?')->execute([(int) $_POST['id']]);
        // Csak akkor törlünk fájlt, ha már semmi sem hivatkozik rá
        // (kötegelt tételeknél a donorfotót több sor osztja).
        foreach (array_merge([(string) $r['foto']], explode(',', (string) $r['fotok'])) as $f) {
            kep_torol($pdo, $f);
        }
        flash('Alkatrész törölve.');
        header('Location: /admin/parts.php');
        exit;
    }

    if ($action === 'statusz') {
        $pdo->exec("UPDATE parts SET statusz = CASE WHEN statusz = 'raktaron' THEN 'eladva' ELSE 'raktaron' END WHERE id = " . (int) $_POST['id']);
        $u = $pdo->prepare('SELECT statusz FROM parts WHERE id = ?');
        $u->execute([(int) $_POST['id']]);
        header('Content-Type: application/json');
        echo json_encode(['statusz' => $u->fetchColumn()]);
        exit;
    }

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $kategoria = $_POST['kategoria'] ?? '';
        $jarmu = $_POST['jarmu'] ?? '';
        $tipus = trim((string) ($_POST['tipus'] ?? ''));
        $megnevezes = trim((string) ($_POST['megnevezes'] ?? ''));
        $cikkszam = mb_substr(trim((string) ($_POST['cikkszam'] ?? '')), 0, 60);
        $motorkod = mb_substr(trim((string) ($_POST['motorkod'] ?? '')), 0, 40);
        $statusz = ($_POST['statusz'] ?? '') === 'eladva' ? 'eladva' : 'raktaron';
        $ar = int_or_null(trim((string) ($_POST['ar'] ?? '')));
        $aktiv = isset($_POST['aktiv']);

        if (!isset($katNev[$kategoria]) || !isset($jarNev[$jarmu]) || $megnevezes === '') {
            $hiba = 'Hiányzó vagy érvénytelen mező (kategória, jármű, megnevezés kötelező).';
        }

        $foto = null;
        $fe = $_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE;
        if (!$hiba && $fe !== UPLOAD_ERR_NO_FILE && $fe !== UPLOAD_ERR_OK) {
            $hiba = 'A főfotó feltöltése meghiúsult — valószínűleg túl nagy a fájl.';
        } elseif (!$hiba && $fe === UPLOAD_ERR_OK) {
            $foto = kep_feldolgozas($_FILES['foto']['tmp_name'], (int) $_FILES['foto']['size'], $hiba);
        }

        // További (galéria-)fotók: a meglévőkhöz hozzáfűz, vagy a pipával törölhető
        $fotokDb = '';
        if ($id > 0) {
            $st = $pdo->prepare('SELECT fotok FROM parts WHERE id = ?');
            $st->execute([$id]);
            $fotokDb = (string) $st->fetchColumn();
        }
        $fotokLista = isset($_POST['fotok_torles'])
            ? []
            : array_values(array_filter(array_map('trim', explode(',', $fotokDb))));
        if (!$hiba && !empty($_FILES['fotok']['name'])) {
            foreach ($_FILES['fotok']['name'] as $i => $n) {
                $err = $_FILES['fotok']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
                if ($err === UPLOAD_ERR_NO_FILE) continue;
                if ($err !== UPLOAD_ERR_OK) { $hiba = 'A galériafotó feltöltése meghiúsult — valószínűleg túl nagy a fájl.'; break; }
                $fn = kep_feldolgozas($_FILES['fotok']['tmp_name'][$i], (int) $_FILES['fotok']['size'][$i], $hiba);
                if ($fn) $fotokLista[] = $fn; else break;
            }
        }
        $fotokStr = implode(',', $fotokLista);

        if (!$hiba) {
            if ($id > 0) {
                if ($foto) {
                    // Saját fotó érkezett: a donorfotó-jelölés lekerül, a régi fájlt
                    // referencia-ellenőrzéssel töröljük (donorfotót máshol is használhatják)
                    $old = $pdo->prepare('SELECT foto FROM parts WHERE id = ?');
                    $old->execute([$id]);
                    $regiFoto = (string) $old->fetchColumn();
                    $pdo->prepare('UPDATE parts SET kategoria=?, jarmu=?, tipus=?, megnevezes=?, cikkszam=?, motorkod=?, statusz=?, ar=?, foto=?, foto_donor=FALSE, fotok=?, aktiv=? WHERE id=?')
                        ->execute([$kategoria, $jarmu, $tipus, $megnevezes, $cikkszam, $motorkod, $statusz, $ar, $foto, $fotokStr, tf($aktiv), $id]);
                    if ($regiFoto !== '' && $regiFoto !== $foto) kep_torol($pdo, $regiFoto);
                } else {
                    $pdo->prepare('UPDATE parts SET kategoria=?, jarmu=?, tipus=?, megnevezes=?, cikkszam=?, motorkod=?, statusz=?, ar=?, fotok=?, aktiv=? WHERE id=?')
                        ->execute([$kategoria, $jarmu, $tipus, $megnevezes, $cikkszam, $motorkod, $statusz, $ar, $fotokStr, tf($aktiv), $id]);
                }
            } else {
                $pdo->prepare('INSERT INTO parts (kategoria, jarmu, tipus, megnevezes, cikkszam, motorkod, statusz, ar, foto, fotok, aktiv) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$kategoria, $jarmu, $tipus, $megnevezes, $cikkszam, $motorkod, $statusz, $ar, $foto, $fotokStr, tf($aktiv)]);
            }
            if (isset($_POST['save_new'])) {
                // Sticky mezők: a következő „Új alkatrész" űrlap ezekkel nyílik
                $_SESSION['sticky_parts'] = [
                    'kategoria' => $kategoria,
                    'jarmu' => $jarmu,
                    'tipus' => $tipus,
                    'motorkod' => $motorkod,
                ];
                flash('Mentve — a típus/motor/kategória megmaradt.');
                header('Location: /admin/parts.php?uj=1');
                exit;
            }
            // A kipipált/régebbi galériafotók, amik kiestek a listából: ref-ellenőrzéses törlés
            if ($id > 0) {
                $regiek = array_filter(array_map('trim', explode(',', $fotokDb)));
                foreach (array_diff($regiek, $fotokLista) as $eltavolitott) {
                    kep_torol($pdo, $eltavolitott);
                }
            }
            flash('Alkatrész mentve.');
            header('Location: /admin/parts.php');
            exit;
        }
    }
}

// CSV export — ugyanaz az oszlopsorrend, mint az import (round-trip kompatibilis)
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="alkatreszek-' . date('Ymd-Hi') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM az Excelhez
    fputcsv($out, ['megnevezes', 'tipus', 'ar', 'kategoria', 'jarmu', 'cikkszam', 'motorkod', 'foto', 'statusz', 'aktiv'], ';');
    foreach ($pdo->query('SELECT * FROM parts ORDER BY letrehozva DESC') as $r) {
        fputcsv($out, [
            $r['megnevezes'], $r['tipus'], $r['ar'] ?? '', $r['kategoria'], $r['jarmu'],
            $r['cikkszam'], $r['motorkod'], $r['foto'] ?? '', $r['statusz'], istrue($r['aktiv']) ? 1 : 0,
        ], ';');
    }
    exit;
}

if (isset($_GET['sticky_torles'])) {
    unset($_SESSION['sticky_parts']);
    header('Location: /admin/parts.php?uj=1');
    exit;
}

$edit = null;
if (isset($_GET['szerkeszt'])) {
    $st = $pdo->prepare('SELECT * FROM parts WHERE id = ?');
    $st->execute([(int) $_GET['szerkeszt']]);
    $edit = $st->fetch() ?: null;
}
// Új tételnél az utolsó mentés mezői előtöltve (sticky)
$stickyAktiv = false;
if (!$edit && isset($_GET['uj']) && !empty($_SESSION['sticky_parts'])) {
    $edit = $_SESSION['sticky_parts'];
    $stickyAktiv = true;
}
$showForm = $edit || isset($_GET['uj']) || $hiba;
$sorok = $pdo->query('SELECT * FROM parts ORDER BY letrehozva DESC')->fetchAll();

$title = 'Admin — Alkatrészek';
$anav = 'parts';
require __DIR__ . '/../../inc/fejlec.php';
require __DIR__ . '/../../inc/adminnav.php';
?>
<div class="adminwrap">
  <h2>Alkatrészek</h2>
  <?php if ($hiba): ?><div class="err"><?= e($hiba) ?></div><?php endif; ?>

  <?php if ($showForm): ?>
  <div class="panel">
    <h3><?= ($edit['id'] ?? 0) ? 'Szerkesztés #' . (int)$edit['id'] : 'Új alkatrész' ?></h3>
    <form class="aform" method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <?php if ($stickyAktiv): ?><div class="note">Előtöltve az utolsó tételből — <a href="/admin/parts.php?sticky_torles=1">előtöltés törlése</a></div><?php endif; ?>
      <div class="field"><label class="mono">Kategória *</label>
        <select name="kategoria">
          <?php foreach ($katNev as $k => $n): ?>
          <option value="<?= $k ?>" <?= ($edit['kategoria'] ?? '') === $k ? 'selected' : '' ?>><?= $n ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label class="mono">Járműtípus *</label>
        <select name="jarmu">
          <?php foreach ($jarNev as $k => $n): ?>
          <option value="<?= $k ?>" <?= ($edit['jarmu'] ?? '') === $k ? 'selected' : '' ?>><?= $n ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label class="mono">Megnevezés *</label>
        <input name="megnevezes" required value="<?= e($edit['megnevezes'] ?? '') ?>" placeholder="pl. Jobb első lökhárító">
      </div>
      <div class="field"><label class="mono">Ford típus</label>
        <input name="tipus" list="fordtipusok" value="<?= e($edit['tipus'] ?? '') ?>" placeholder="pl. Focus MK3 2008–2011">
      </div>
      <div class="field"><label class="mono">OEM cikkszám</label>
        <input name="cikkszam" value="<?= e($edit['cikkszam'] ?? '') ?>" placeholder="pl. 4M51-12A650-HG">
      </div>
      <div class="field"><label class="mono">Motorkód / váltókód</label>
        <input name="motorkod" value="<?= e($edit['motorkod'] ?? '') ?>" placeholder="pl. HXDA / 2.0 TDCi">
      </div>
      <div class="field"><label class="mono">Készlet-státusz</label>
        <select name="statusz">
          <option value="raktaron" <?= ($edit['statusz'] ?? 'raktaron') === 'raktaron' ? 'selected' : '' ?>>Raktáron</option>
          <option value="eladva" <?= ($edit['statusz'] ?? '') === 'eladva' ? 'selected' : '' ?>>Eladva</option>
        </select>
      </div>
      <div class="field"><label class="mono">Ár (Ft, üres = egyeztetés)</label>
        <input name="ar" type="number" min="0" value="<?= e((string)($edit['ar'] ?? '')) ?>">
      </div>
      <div class="field"><label class="mono">Fotó (főkép)</label>
        <input name="foto" type="file" accept="image/jpeg,image/png,image/webp">
        <?php if (!empty($edit['foto'])): ?>
          <img class="imgprev" src="<?= e(UPLOAD_URL . '/' . $edit['foto']) ?>" alt="">
        <?php endif; ?>
      </div>
      <div class="field"><label class="mono">További fotók (galéria, több is választható)</label>
        <input name="fotok[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
        <?php if (!empty($edit['fotok'])): ?>
          <?php $extra = array_filter(array_map('trim', explode(',', $edit['fotok']))); ?>
          <span class="mono" style="font-size:11px;color:var(--mut)">Jelenleg <?= count($extra) ?> galériafotó</span>
          <label class="check" style="margin-top:6px"><input type="checkbox" name="fotok_torles"> Összes galériafotó törlése</label>
        <?php endif; ?>
      </div>
      <label class="check"><input type="checkbox" name="aktiv" <?= !$edit || istrue($edit['aktiv']) ? 'checked' : '' ?>> Látható az oldalon</label>
      <div class="form-row">
        <button class="btn solid" type="submit">Mentés</button>
        <button class="btn ghost" type="submit" name="save_new" value="1">Mentés + új tétel</button>
        <a class="btn ghost" href="/admin/parts.php">Mégse</a>
      </div>
    </form>
    <?= tipus_datalist($pdo) ?>
  </div>
  <?php else: ?>
  <p style="margin-bottom:18px"><a class="btn solid" href="/admin/parts.php?uj=1">+ Új alkatrész</a> <a class="btn ghost" href="/admin/parts.php?export=1">CSV export</a></p>
  <?php endif; ?>

  <div class="panel">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
      <span class="mono" style="font-size:12px;color:var(--mut)"><?= count($sorok) ?> tétel</span>
      <a class="btn ghost small" href="/admin/parts.php?export=1">CSV export ↓</a>
    </div>
    <table class="atable">
      <thead><tr><th></th><th>Megnevezés</th><th>Kategória</th><th>Jármű</th><th>Típus</th><th>Ár</th><th>Státusz</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($sorok as $s): ?>
        <tr class="<?= istrue($s['aktiv']) ? '' : 'off' ?>">
          <td><?php if ($s['foto']): ?><img class="thumb-s" src="<?= e(UPLOAD_URL . '/' . $s['foto']) ?>" alt=""><?php endif; ?></td>
          <td><strong><?= e($s['megnevezes']) ?></strong><?php if (!empty(trim($s['fotok'] ?? ''))): ?> <span class="chip mono" style="font-size:10px">+<?= count(array_filter(explode(',', $s['fotok']))) ?> FOTÓ</span><?php endif; ?><?php if ($s['cikkszam'] ?? ''): ?><br><span class="mono" style="font-size:11px;color:var(--mut)"><?= e($s['cikkszam']) ?><?= $s['motorkod'] ? ' · ' . e($s['motorkod']) : '' ?></span><?php elseif ($s['motorkod'] ?? ''): ?><br><span class="mono" style="font-size:11px;color:var(--mut)"><?= e($s['motorkod']) ?></span><?php endif; ?></td>
          <td class="mono"><?= e($katNev[$s['kategoria']] ?? $s['kategoria']) ?></td>
          <td class="mono"><?= e($jarNev[$s['jarmu']] ?? $s['jarmu']) ?></td>
          <td><?= e($s['tipus']) ?></td>
          <td class="mono"><?= $s['ar'] !== null ? number_format((int)$s['ar'], 0, ',', ' ') . ' Ft' : '—' ?></td>
          <td class="mono">
            <button class="st-toggle mono <?= ($s['statusz'] ?? 'raktaron') === 'eladva' ? 'eladva' : 'raktaron' ?>" type="button" data-id="<?= (int)$s['id'] ?>"><?= ($s['statusz'] ?? 'raktaron') === 'eladva' ? 'ELADVA' : 'RAKTÁRON' ?></button>
            <?= istrue($s['aktiv']) ? 'AKTÍV' : 'REJTETT' ?>
          </td>
          <td class="acts">
            <a href="/admin/parts.php?szerkeszt=<?= (int)$s['id'] ?>">Szerk.</a>
            <form method="post" style="display:inline" data-confirm="Biztosan törlöd: „<?= e($s['megnevezes']) ?>"?">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
              <button class="btn danger small" type="submit">Törlés</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$sorok): ?><tr><td colspan="8" class="mono" style="text-align:center;color:var(--mut)">MÉG NINCS FELTÖLTÖTT ALKATRÉSZ</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<script>
document.querySelectorAll('.st-toggle').forEach(function (b) {
  b.addEventListener('click', function () {
    var fd = new FormData();
    fd.append('csrf', '<?= csrf_token() ?>');
    fd.append('action', 'statusz');
    fd.append('id', b.dataset.id);
    fetch('/admin/parts.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        b.textContent = d.statusz === 'eladva' ? 'ELADVA' : 'RAKTÁRON';
        b.className = 'st-toggle mono ' + d.statusz;
      });
  });
});
</script>
<?php require __DIR__ . '/../../inc/lablec.php'; ?>
