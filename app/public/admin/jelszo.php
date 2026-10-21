<?php
require_once __DIR__ . '/../../inc/auth.php';
require_login();
$pdo = db();
$hiba = $ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $regi = (string) ($_POST['regi'] ?? '');
    $uj = (string) ($_POST['uj'] ?? '');
    $uj2 = (string) ($_POST['uj2'] ?? '');

    $st = $pdo->prepare('SELECT jelszo_hash FROM admin_users WHERE felhasznalo = ?');
    $st->execute([$_SESSION['admin']]);
    $hash = $st->fetchColumn();

    if (!password_verify($regi, (string) $hash)) {
        $hiba = 'A jelenlegi jelszó nem stimmel.';
    } elseif (mb_strlen($uj) < 8) {
        $hiba = 'Az új jelszó legyen legalább 8 karakter.';
    } elseif ($uj !== $uj2) {
        $hiba = 'A két új jelszó nem egyezik.';
    } else {
        $pdo->prepare('UPDATE admin_users SET jelszo_hash = ? WHERE felhasznalo = ?')
            ->execute([password_hash($uj, PASSWORD_DEFAULT), $_SESSION['admin']]);
        $ok = 'Jelszó frissítve.';
    }
}

$title = 'Admin — Jelszócsere';
$anav = 'jelszo';
require __DIR__ . '/../../inc/fejlec.php';
require __DIR__ . '/../../inc/adminnav.php';
?>
<div class="adminwrap">
  <h2>Jelszócsere</h2>
  <div class="panel" style="max-width:420px">
    <?php if ($hiba): ?><div class="err"><?= e($hiba) ?></div><?php endif; ?>
    <?php if ($ok): ?><div class="okmsg"><?= e($ok) ?></div><?php endif; ?>
    <form method="post" class="aform" style="grid-template-columns:1fr">
      <?= csrf_field() ?>
      <div class="field"><label class="mono">Jelenlegi jelszó</label><input name="regi" type="password" required autocomplete="current-password"></div>
      <div class="field"><label class="mono">Új jelszó (min. 8 kar.)</label><input name="uj" type="password" required autocomplete="new-password"></div>
      <div class="field"><label class="mono">Új jelszó mégegyszer</label><input name="uj2" type="password" required autocomplete="new-password"></div>
      <div class="form-row"><button class="btn solid" type="submit">Mentés</button></div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../../inc/lablec.php'; ?>
