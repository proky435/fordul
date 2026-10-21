<?php
require_once __DIR__ . '/../../inc/auth.php';
require_login();
$pdo = db();
$hiba = '';

$katNev = ['bontott' => 'Bontott', 'gyari' => 'Gyári új', 'utangyartott' => 'Utángyártott'];
$jarNev = ['szemely' => 'Személyautó', 'haszon' => 'Haszongépjármű'];

function ment_foto(string $tmp, int $size, ?string &$hiba): ?string
{
    $info = @getimagesize($tmp);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
    if (!$ext || $size > 8 * 1024 * 1024) {
        $hiba = 'Csak JPG, PNG vagy WebP kép tölthető fel (max. 8 MB).';
        return null;
    }
    $name = 'p' . date('ymdHis') . bin2hex(random_bytes(3)) . '.' . $ext;
    if (!move_uploaded_file($tmp, UPLOAD_DIR . DIRECTORY_SEPARATOR . $name)) {
        $hiba = 'A képfeltöltés nem sikerült.';
        return null;
    }
    return $name;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM parts WHERE id = ?')->execute([(int) $_POST['id']]);
        header('Location: /admin/parts.php');
        exit;
    }

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $kategoria = $_POST['kategoria'] ?? '';
        $jarmu = $_POST['jarmu'] ?? '';
        $tipus = trim((string) ($_POST['tipus'] ?? ''));
        $megnevezes = trim((string) ($_POST['megnevezes'] ?? ''));
        $ar = int_or_null(trim((string) ($_POST['ar'] ?? '')));
        $aktiv = isset($_POST['aktiv']);

        if (!isset($katNev[$kategoria]) || !isset($jarNev[$jarmu]) || $megnevezes === '') {
            $hiba = 'Hiányzó vagy érvénytelen mező (kategória, jármű, megnevezés kötelező).';
        }

        $foto = null;
        if (!$hiba && !empty($_FILES['foto']['name'])) {
            $foto = ment_foto($_FILES['foto']['tmp_name'], (int) $_FILES['foto']['size'], $hiba);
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
        if (!$hiba && !empty($_FILES['fotok']['name'][0])) {
            foreach ($_FILES['fotok']['name'] as $i => $n) {
                if ($n === '') continue;
                $fn = ment_foto($_FILES['fotok']['tmp_name'][$i], (int) $_FILES['fotok']['size'][$i], $hiba);
                if ($fn) $fotokLista[] = $fn; else break;
            }
        }
        $fotokStr = implode(',', $fotokLista);

        if (!$hiba) {
            if ($id > 0) {
                if ($foto) {
                    $pdo->prepare('UPDATE parts SET kategoria=?, jarmu=?, tipus=?, megnevezes=?, ar=?, foto=?, fotok=?, aktiv=? WHERE id=?')
                        ->execute([$kategoria, $jarmu, $tipus, $megnevezes, $ar, $foto, $fotokStr, tf($aktiv), $id]);
                } else {
                    $pdo->prepare('UPDATE parts SET kategoria=?, jarmu=?, tipus=?, megnevezes=?, ar=?, fotok=?, aktiv=? WHERE id=?')
                        ->execute([$kategoria, $jarmu, $tipus, $megnevezes, $ar, $fotokStr, tf($aktiv), $id]);
                }
            } else {
                $pdo->prepare('INSERT INTO parts (kategoria, jarmu, tipus, megnevezes, ar, foto, fotok, aktiv) VALUES (?,?,?,?,?,?,?,?)')
                    ->execute([$kategoria, $jarmu, $tipus, $megnevezes, $ar, $foto, $fotokStr, tf($aktiv)]);
            }
            header('Location: /admin/parts.php');
            exit;
        }
    }
}

$edit = null;
if (isset($_GET['szerkeszt'])) {
    $st = $pdo->prepare('SELECT * FROM parts WHERE id = ?');
    $st->execute([(int) $_GET['szerkeszt']]);
    $edit = $st->fetch() ?: null;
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
    <h3><?= $edit ? 'Szerkesztés #' . (int)$edit['id'] : 'Új alkatrész' ?></h3>
    <form class="aform" method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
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
        <input name="tipus" value="<?= e($edit['tipus'] ?? '') ?>" placeholder="pl. Focus MK3 2008–2011">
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
        <a class="btn ghost" href="/admin/parts.php">Mégse</a>
      </div>
    </form>
  </div>
  <?php else: ?>
  <p style="margin-bottom:18px"><a class="btn solid" href="/admin/parts.php?uj=1">+ Új alkatrész</a></p>
  <?php endif; ?>

  <div class="panel">
    <table class="atable">
      <thead><tr><th></th><th>Megnevezés</th><th>Kategória</th><th>Jármű</th><th>Típus</th><th>Ár</th><th>Státusz</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($sorok as $s): ?>
        <tr class="<?= istrue($s['aktiv']) ? '' : 'off' ?>">
          <td><?php if ($s['foto']): ?><img class="thumb-s" src="<?= e(UPLOAD_URL . '/' . $s['foto']) ?>" alt=""><?php endif; ?></td>
          <td><strong><?= e($s['megnevezes']) ?></strong><?php if (!empty(trim($s['fotok'] ?? ''))): ?> <span class="chip mono" style="font-size:10px">+<?= count(array_filter(explode(',', $s['fotok']))) ?> FOTÓ</span><?php endif; ?></td>
          <td class="mono"><?= e($katNev[$s['kategoria']] ?? $s['kategoria']) ?></td>
          <td class="mono"><?= e($jarNev[$s['jarmu']] ?? $s['jarmu']) ?></td>
          <td><?= e($s['tipus']) ?></td>
          <td class="mono"><?= $s['ar'] !== null ? number_format((int)$s['ar'], 0, ',', ' ') . ' Ft' : '—' ?></td>
          <td class="mono"><?= istrue($s['aktiv']) ? 'AKTÍV' : 'REJTETT' ?></td>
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
<?php require __DIR__ . '/../../inc/lablec.php'; ?>
