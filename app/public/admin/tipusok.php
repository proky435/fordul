<?php
require_once __DIR__ . '/../../inc/auth.php';
require_login();
$pdo = db();
$hiba = '';

$jarNev = ['szemely' => 'Személyautó', 'haszon' => 'Haszongépjármű'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM tipusok WHERE id = ?')->execute([(int) $_POST['id']]);
        flash('Típus törölve a regiszterből.');
        header('Location: /admin/tipusok.php');
        exit;
    }

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $nev = mb_substr(trim((string) ($_POST['nev'] ?? '')), 0, 120);
        $motorkod = mb_substr(trim((string) ($_POST['motorkod'] ?? '')), 0, 80);
        $jarmu = isset($jarNev[$_POST['jarmu'] ?? '']) ? $_POST['jarmu'] : 'szemely';

        if ($nev === '') {
            $hiba = 'A típusnév kötelező.';
        } else {
            try {
                if ($id > 0) {
                    $pdo->prepare('UPDATE tipusok SET nev=?, motorkod=?, jarmu=? WHERE id=?')
                        ->execute([$nev, $motorkod, $jarmu, $id]);
                    flash('Típus frissítve.');
                } else {
                    $pdo->prepare('INSERT INTO tipusok (nev, motorkod, jarmu) VALUES (?,?,?) ON CONFLICT (nev) DO NOTHING')
                        ->execute([$nev, $motorkod, $jarmu]);
                    flash('Típus hozzáadva a regiszterhez.');
                }
                header('Location: /admin/tipusok.php');
                exit;
            } catch (Throwable $e) {
                $hiba = 'Mentési hiba — lehet, hogy a típusnév már létezik.';
            }
        }
    }
}

$edit = null;
if (isset($_GET['szerkeszt'])) {
    $st = $pdo->prepare('SELECT * FROM tipusok WHERE id = ?');
    $st->execute([(int) $_GET['szerkeszt']]);
    $edit = $st->fetch() ?: null;
}
$showForm = $edit || isset($_GET['uj']) || $hiba;
$sorok = $pdo->query('SELECT * FROM tipusok ORDER BY nev')->fetchAll();

$title = 'Admin — Ford típusok';
$anav = 'tipusok';
require __DIR__ . '/../../inc/fejlec.php';
require __DIR__ . '/../../inc/adminnav.php';
?>
<div class="adminwrap">
  <h2>Ford típus-regiszter</h2>
  <p class="note" style="margin-bottom:16px">Az itt felvett típusok jelennek meg választható listaként az alkatrész- és bontási űrlapokon. Ha van motorkód, típus-választáskor automatikusan kitöltődik.</p>
  <?php if ($hiba): ?><div class="err"><?= e($hiba) ?></div><?php endif; ?>

  <?php if ($showForm): ?>
  <div class="panel">
    <h3><?= ($edit['id'] ?? 0) ? 'Szerkesztés #' . (int)$edit['id'] : 'Új Ford típus' ?></h3>
    <form class="aform" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <div class="field"><label class="mono">Típusnév *</label>
        <input name="nev" required value="<?= e($edit['nev'] ?? '') ?>" placeholder="pl. Focus MK3 2011–2018">
      </div>
      <div class="field"><label class="mono">Motorkód (alapérték, opcionális)</label>
        <input name="motorkod" value="<?= e($edit['motorkod'] ?? '') ?>" placeholder="pl. IQDA / HHDA — több is: IQDA,PNDA">
      </div>
      <div class="field"><label class="mono">Járműtípus</label>
        <select name="jarmu">
          <?php foreach ($jarNev as $k => $n): ?><option value="<?= $k ?>" <?= ($edit['jarmu'] ?? 'szemely') === $k ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-row">
        <button class="btn solid" type="submit">Mentés</button>
        <a class="btn ghost" href="/admin/tipusok.php">Mégse</a>
      </div>
    </form>
  </div>
  <?php else: ?>
  <p style="margin-bottom:18px"><a class="btn solid" href="/admin/tipusok.php?uj=1">+ Új típus</a></p>
  <?php endif; ?>

  <div class="panel">
    <table class="atable">
      <thead><tr><th>Típusnév</th><th>Motorkód</th><th>Jármű</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($sorok as $s): ?>
        <tr>
          <td><strong><?= e($s['nev']) ?></strong></td>
          <td class="mono"><?= e($s['motorkod']) ?></td>
          <td class="mono"><?= e($jarNev[$s['jarmu']] ?? $s['jarmu']) ?></td>
          <td class="acts">
            <a href="/admin/tipusok.php?szerkeszt=<?= (int)$s['id'] ?>">Szerk.</a>
            <form method="post" style="display:inline" data-confirm="Biztosan törlöd: „<?= e($s['nev']) ?>"?">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
              <button class="btn danger small" type="submit">Törlés</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$sorok): ?><tr><td colspan="4" class="mono" style="text-align:center;color:var(--mut)">A REGISZTER ÜRES — VEGYÉL FEL TÍPUSOKAT</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../inc/lablec.php'; ?>
