<?php
require_once __DIR__ . '/../../inc/auth.php';
require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'olvasott') {
        $pdo->prepare('UPDATE messages SET olvasott = NOT olvasott WHERE id = ?')->execute([$id]);
        flash('Megjelölve.');
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM messages WHERE id = ?')->execute([$id]);
        flash('Üzenet törölve.');
    }
    header('Location: /admin/uzenetek.php' . (isset($_GET['szur']) ? '?szur=olvasatlan' : ''));
    exit;
}

$csakOlvasatlan = ($_GET['szur'] ?? '') === 'olvasatlan';
$sorok = $csakOlvasatlan
    ? $pdo->query('SELECT * FROM messages WHERE NOT olvasott ORDER BY letrehozva DESC')->fetchAll()
    : $pdo->query('SELECT * FROM messages ORDER BY letrehozva DESC')->fetchAll();

$title = 'Admin — Üzenetek';
$anav = 'uzenetek';
require __DIR__ . '/../../inc/fejlec.php';
require __DIR__ . '/../../inc/adminnav.php';
?>
<div class="adminwrap">
  <h2>Üzenetek és igénylések</h2>
  <p style="margin-bottom:18px" class="mono">
    <a class="btn small <?= $csakOlvasatlan ? 'ghost' : 'solid' ?>" href="/admin/uzenetek.php">ÖSSZES</a>
    <a class="btn small <?= $csakOlvasatlan ? 'solid' : 'ghost' ?>" href="/admin/uzenetek.php?szur=olvasatlan">OLVASATLAN</a>
  </p>

  <div class="panel">
    <table class="atable">
      <thead><tr><th>Dátum</th><th>Típus</th><th>Név / elérhetőség</th><th>VIN</th><th>Ford típus / érkezés</th><th>Üzenet</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($sorok as $s): ?>
        <tr class="<?= istrue($s['olvasott']) ? 'off' : 'unread' ?>">
          <td class="mono" style="white-space:nowrap"><?= e(date('m.d. H:i', strtotime($s['letrehozva']))) ?></td>
          <td><span class="chip mono"<?= $s['forma'] === 'pentek' ? ' style="border-color:var(--danger,#c0392b);color:var(--danger,#c0392b)"' : '' ?>><?= ['alkatresz' => 'ALKATRÉSZ', 'pentek' => 'PÉNTEK'][$s['forma']] ?? 'ÜZENET' ?></span></td>
          <td><strong><?= e($s['nev'] ?: '—') ?></strong><br><span class="mono" style="font-size:11px"><?= e($s['elerhetoseg']) ?></span></td>
          <td class="mono" style="font-size:11px"><?= e($s['vin'] ?: '—') ?></td>
          <td><?= e($s['tipus'] ?: '—') ?></td>
          <td><?= e($s['uzenet']) ?></td>
          <td class="acts">
            <form method="post" style="display:inline">
              <?= csrf_field() ?><input type="hidden" name="action" value="olvasott"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
              <button class="btn ghost small" type="submit"><?= istrue($s['olvasott']) ? 'Olvasatlan' : 'Olvasott' ?></button>
            </form>
            <form method="post" style="display:inline" data-confirm="Biztosan törlöd ezt az üzenetet? <?= e(mb_substr($s['uzenet'], 0, 60)) ?><?= mb_strlen($s['uzenet']) > 60 ? '…' : '' ?>">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
              <button class="btn danger small" type="submit">Törlés</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$sorok): ?><tr><td colspan="7" class="mono" style="text-align:center;color:var(--mut)">NINCS ÜZENET</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../../inc/lablec.php'; ?>
