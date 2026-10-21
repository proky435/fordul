<?php
require_once __DIR__ . '/../../inc/auth.php';
require_once __DIR__ . '/../../inc/kep.php';
require_login();
$pdo = db();
$hiba = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $st = $pdo->prepare('SELECT foto FROM dismantling WHERE id = ?');
        $st->execute([(int) $_POST['id']]);
        $regiFoto = (string) $st->fetchColumn();
        $pdo->prepare('DELETE FROM dismantling WHERE id = ?')->execute([(int) $_POST['id']]);
        // Csak akkor törlünk, ha a donorhoz tartozó alkatrészek sem használják már
        kep_torol($pdo, $regiFoto);
        flash('Bontási autó törölve.');
        header('Location: /admin/dismantling.php');
        exit;
    }

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $tipus = trim((string) ($_POST['tipus'] ?? ''));
        $evjarat = trim((string) ($_POST['evjarat'] ?? ''));
        $motor = trim((string) ($_POST['motor'] ?? ''));
        $szin = trim((string) ($_POST['szin'] ?? ''));
        $megjegyzes = trim((string) ($_POST['megjegyzes'] ?? ''));
        $aktiv = isset($_POST['aktiv']);

        $foto = null;
        $fe = $_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($fe !== UPLOAD_ERR_NO_FILE && $fe !== UPLOAD_ERR_OK) {
            $hiba = 'A fotó feltöltése meghiúsult — valószínűleg túl nagy a fájl.';
        } elseif ($fe === UPLOAD_ERR_OK) {
            $foto = kep_feldolgozas($_FILES['foto']['tmp_name'], (int) $_FILES['foto']['size'], $hiba);
        }

        if ($tipus === '') {
            $hiba = 'A típus megadása kötelező.';
        } elseif (!$hiba) {
            if ($id > 0) {
                if ($foto) {
                    $old = $pdo->prepare('SELECT foto FROM dismantling WHERE id = ?');
                    $old->execute([$id]);
                    $regiFoto = (string) $old->fetchColumn();
                    $pdo->prepare('UPDATE dismantling SET tipus=?, evjarat=?, motor=?, szin=?, megjegyzes=?, foto=?, aktiv=? WHERE id=?')
                        ->execute([$tipus, $evjarat, $motor, $szin, $megjegyzes, $foto, tf($aktiv), $id]);
                    if ($regiFoto !== '' && $regiFoto !== $foto) kep_torol($pdo, $regiFoto);
                } else {
                    $pdo->prepare('UPDATE dismantling SET tipus=?, evjarat=?, motor=?, szin=?, megjegyzes=?, aktiv=? WHERE id=?')
                        ->execute([$tipus, $evjarat, $motor, $szin, $megjegyzes, tf($aktiv), $id]);
                }
            } else {
                $pdo->prepare('INSERT INTO dismantling (tipus, evjarat, motor, szin, megjegyzes, foto, aktiv) VALUES (?,?,?,?,?,?,?)')
                    ->execute([$tipus, $evjarat, $motor, $szin, $megjegyzes, $foto, tf($aktiv)]);
            }
            flash('Bontási autó mentve.');
            header('Location: /admin/dismantling.php');
            exit;
        }
    }
}

$edit = null;
if (isset($_GET['szerkeszt'])) {
    $st = $pdo->prepare('SELECT * FROM dismantling WHERE id = ?');
    $st->execute([(int) $_GET['szerkeszt']]);
    $edit = $st->fetch() ?: null;
}
$showForm = $edit || isset($_GET['uj']) || $hiba;
$sorok = $pdo->query('SELECT * FROM dismantling ORDER BY letrehozva DESC')->fetchAll();

$title = 'Admin — Éppen bontjuk';
$anav = 'bontas';
require __DIR__ . '/../../inc/fejlec.php';
require __DIR__ . '/../../inc/adminnav.php';
?>
<div class="adminwrap">
  <h2>Éppen bontjuk</h2>
  <?php if ($hiba): ?><div class="err"><?= e($hiba) ?></div><?php endif; ?>

  <?php if ($showForm): ?>
  <div class="panel">
    <h3><?= $edit ? 'Szerkesztés #' . (int)$edit['id'] : 'Új bontás alatt álló autó' ?></h3>
    <form class="aform" method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <div class="field"><label class="mono">Típus *</label>
        <input name="tipus" list="fordtipusok" required value="<?= e($edit['tipus'] ?? '') ?>" placeholder="pl. Ford Focus MK2">
      </div>
      <div class="field"><label class="mono">Évjárat</label>
        <input name="evjarat" value="<?= e($edit['evjarat'] ?? '') ?>" placeholder="pl. 2007">
      </div>
      <div class="field"><label class="mono">Motor</label>
        <input name="motor" value="<?= e($edit['motor'] ?? '') ?>" placeholder="pl. 1.6 TDCi">
      </div>
      <div class="field"><label class="mono">Szín / színkód</label>
        <input name="szin" value="<?= e($edit['szin'] ?? '') ?>" placeholder="pl. Panther Black / ezüst">
      </div>
      <div class="field"><label class="mono">Megjegyzés</label>
        <input name="megjegyzes" value="<?= e($edit['megjegyzes'] ?? '') ?>" placeholder="pl. baleset, eleje sérült — hátulja ép">
      </div>
      <div class="field"><label class="mono">Fotó az autóról (a kötegelt tételek ezt öröklik)</label>
        <input name="foto" type="file" accept="image/jpeg,image/png,image/webp">
        <?php if (!empty($edit['foto'])): ?>
          <img class="imgprev" src="<?= e(UPLOAD_URL . '/' . $edit['foto']) ?>" alt="">
        <?php endif; ?>
      </div>
      <label class="check"><input type="checkbox" name="aktiv" <?= !$edit || istrue($edit['aktiv']) ? 'checked' : '' ?>> Látható az oldalon</label>
      <div class="form-row">
        <button class="btn solid" type="submit">Mentés</button>
        <a class="btn ghost" href="/admin/dismantling.php">Mégse</a>
      </div>
    </form>
    <?= tipus_datalist($pdo) ?>
  </div>
  <?php else: ?>
  <p style="margin-bottom:18px"><a class="btn solid" href="/admin/dismantling.php?uj=1">+ Új autó a listára</a></p>
  <?php endif; ?>

  <div class="panel">
    <table class="atable">
      <thead><tr><th></th><th>Típus</th><th>Évjárat</th><th>Motor</th><th>Szín</th><th>Megjegyzés</th><th>Státusz</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($sorok as $s): ?>
        <tr class="<?= istrue($s['aktiv']) ? '' : 'off' ?>">
          <td><?php if ($s['foto'] ?? ''): ?><img class="thumb-s" src="<?= e(UPLOAD_URL . '/' . $s['foto']) ?>" alt=""><?php endif; ?></td>
          <td><strong><?= e($s['tipus']) ?></strong></td>
          <td class="mono"><?= e($s['evjarat']) ?></td>
          <td class="mono"><?= e($s['motor']) ?></td>
          <td><?= e($s['szin'] ?? '') ?></td>
          <td><?= e($s['megjegyzes']) ?></td>
          <td class="mono"><?= istrue($s['aktiv']) ? 'AKTÍV' : 'REJTETT' ?></td>
          <td class="acts">
            <a class="btn ghost small" href="/admin/kotegez.php?d=<?= (int)$s['id'] ?>" title="Alkatrészek felvitele ehhez az autóhoz">+Tétel</a>
            <a href="/admin/dismantling.php?szerkeszt=<?= (int)$s['id'] ?>">Szerk.</a>
            <form method="post" style="display:inline" data-confirm="Biztosan törlöd: „<?= e($s['tipus']) ?>"?">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
              <button class="btn danger small" type="submit">Törlés</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$sorok): ?><tr><td colspan="8" class="mono" style="text-align:center;color:var(--mut)">A LISTA ÜRES</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../inc/lablec.php'; ?>
