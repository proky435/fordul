<?php
require_once __DIR__ . '/../../inc/auth.php';
require_login();
$pdo = db();
$hiba = '';

$rovatNev = ['ingyen' => 'Ingyen adjuk', 'hir' => 'Hírek'];
$rovat = $_GET['rovat'] ?? 'ingyen';
if (!isset($rovatNev[$rovat])) {
    $rovat = 'ingyen';
}
$self = '/admin/posts.php?rovat=' . $rovat;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM posts WHERE id = ? AND rovat = ?')->execute([(int) $_POST['id'], $rovat]);
        flash('Poszt törölve.');
        header('Location: ' . $self);
        exit;
    }

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $cim = trim((string) ($_POST['cim'] ?? ''));
        $torzs = trim((string) ($_POST['torzs'] ?? ''));
        $aktiv = isset($_POST['aktiv']);
        $fooldalon = isset($_POST['fooldalon']) && $rovat === 'hir';

        if ($cim === '') {
            $hiba = 'A cím megadása kötelező.';
        } elseif ($fooldalon) {
            $st = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE fooldalon AND rovat = 'hir' AND id <> ?");
            $st->execute([$id]);
            if ((int) $st->fetchColumn() >= 2) {
                $hiba = 'Már 2 hír van a kezdőlapon — előbb vedd le az egyikről a jelölést.';
            }
        }

        if (!$hiba) {
            if ($id > 0) {
                $pdo->prepare('UPDATE posts SET cim=?, torzs=?, aktiv=?, fooldalon=? WHERE id=? AND rovat=?')
                    ->execute([$cim, $torzs, tf($aktiv), tf($fooldalon), $id, $rovat]);
            } else {
                $pdo->prepare('INSERT INTO posts (rovat, cim, torzs, aktiv, fooldalon) VALUES (?,?,?,?,?)')
                    ->execute([$rovat, $cim, $torzs, tf($aktiv), tf($fooldalon)]);
            }
            flash('Poszt mentve.');
            header('Location: ' . $self);
            exit;
        }
    }
}

$edit = null;
if (isset($_GET['szerkeszt'])) {
    $st = $pdo->prepare('SELECT * FROM posts WHERE id = ? AND rovat = ?');
    $st->execute([(int) $_GET['szerkeszt'], $rovat]);
    $edit = $st->fetch() ?: null;
}
$showForm = $edit || isset($_GET['uj']) || $hiba;
$st = $pdo->prepare('SELECT * FROM posts WHERE rovat = ? ORDER BY letrehozva DESC');
$st->execute([$rovat]);
$sorok = $st->fetchAll();

$title = 'Admin — ' . $rovatNev[$rovat];
$anav = $rovat === 'hir' ? 'hirek' : 'ingyen';
require __DIR__ . '/../../inc/fejlec.php';
require __DIR__ . '/../../inc/adminnav.php';
?>
<div class="adminwrap">
  <h2><?= e($rovatNev[$rovat]) ?></h2>
  <?php if ($hiba): ?><div class="err"><?= e($hiba) ?></div><?php endif; ?>

  <?php if ($showForm): ?>
  <div class="panel">
    <h3><?= $edit ? 'Szerkesztés #' . (int)$edit['id'] : 'Új poszt — ' . e($rovatNev[$rovat]) ?></h3>
    <form class="aform" method="post" action="<?= $self ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <div class="field"><label class="mono">Cím *</label>
        <input name="cim" required value="<?= e($edit['cim'] ?? '') ?>" placeholder="<?= $rovat === 'hir' ? 'pl. Új Mondeo MK4 érkezett bontásra' : 'pl. Ingyen ablaktörlő kar Focus MK2-höz' ?>">
      </div>
      <div class="field wide"><label class="mono">Szöveg</label>
        <textarea name="torzs" rows="5" placeholder="Részletek, feltételek, hogyan juthat hozzá az érdeklődő…"><?= e($edit['torzs'] ?? '') ?></textarea>
      </div>
      <label class="check"><input type="checkbox" name="aktiv" <?= !$edit || istrue($edit['aktiv']) ? 'checked' : '' ?>> Látható az oldalon</label>
      <?php if ($rovat === 'hir'): ?>
      <label class="check"><input type="checkbox" name="fooldalon" <?= $edit && istrue($edit['fooldalon']) ? 'checked' : '' ?>> Kezdőlapon látszik (max. 2 hír)</label>
      <?php endif; ?>
      <div class="form-row">
        <button class="btn solid" type="submit">Mentés</button>
        <a class="btn ghost" href="<?= $self ?>">Mégse</a>
      </div>
    </form>
  </div>
  <?php else: ?>
  <p style="margin-bottom:18px"><a class="btn solid" href="<?= $self ?>&uj=1">+ Új poszt</a></p>
  <?php endif; ?>

  <div class="panel">
    <table class="atable">
      <thead><tr><th>Cím</th><th>Dátum</th><th>Státusz</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($sorok as $s): ?>
        <tr class="<?= istrue($s['aktiv']) ? '' : 'off' ?>">
          <td><strong><?= e($s['cim']) ?></strong><?php if ($rovat === 'hir' && istrue($s['fooldalon'])): ?> <span class="chip mono" style="color:var(--accent);border-color:var(--accent)">KEZDŐLAPON</span><?php endif; ?></td>
          <td class="mono"><?= e(date('Y.m.d', strtotime($s['letrehozva']))) ?></td>
          <td class="mono"><?= istrue($s['aktiv']) ? 'AKTÍV' : 'REJTETT' ?></td>
          <td class="acts">
            <a href="<?= $self ?>&szerkeszt=<?= (int)$s['id'] ?>">Szerk.</a>
            <form method="post" style="display:inline" data-confirm="Biztosan törlöd: „<?= e($s['cim']) ?>"?">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
              <button class="btn danger small" type="submit">Törlés</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$sorok): ?><tr><td colspan="5" class="mono" style="text-align:center;color:var(--mut)">MÉG NINCS POSZT</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../inc/lablec.php'; ?>
