<?php
require_once __DIR__ . '/../../inc/auth.php';

$hiba = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $u = trim((string) ($_POST['u'] ?? ''));
    $p = (string) ($_POST['p'] ?? '');
    $row = db()->prepare('SELECT * FROM admin_users WHERE felhasznalo = ?');
    $row->execute([$u]);
    $user = $row->fetch();
    if ($user && password_verify($p, $user['jelszo_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = $user['felhasznalo'];
        header('Location: /admin/index.php');
        exit;
    }
    $hiba = 'Hibás felhasználónév vagy jelszó.';
}

$title = 'Admin belépés';
require __DIR__ . '/../../inc/fejlec.php';
?>
<div class="login-wrap">
  <div class="panel">
    <h1>Admin belépés</h1>
    <?php if ($hiba): ?><div class="err"><?= e($hiba) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="field"><label class="mono" for="u">Felhasználónév</label><input id="u" name="u" autocomplete="username" required></div>
      <div class="field"><label class="mono" for="p">Jelszó</label><input id="p" name="p" type="password" autocomplete="current-password" required></div>
      <button class="btn solid" type="submit">Belépés</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../../inc/lablec.php'; ?>
