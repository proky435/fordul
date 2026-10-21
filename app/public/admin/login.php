<?php
require_once __DIR__ . '/../../inc/auth.php';

$hiba = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pdo = db();
    $ip = mb_substr(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0]) ?: ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);

    $att = $pdo->prepare('SELECT zarva FROM login_attempts WHERE ip = ?');
    $att->execute([$ip]);
    $zarva = $att->fetchColumn();

    if ($zarva && strtotime((string) $zarva) > time()) {
        $hiba = 'Túl sok próbálkozás — a belépés innen pár percig tiltva van.';
    } else {
        $u = trim((string) ($_POST['u'] ?? ''));
        $p = (string) ($_POST['p'] ?? '');
        $row = $pdo->prepare('SELECT * FROM admin_users WHERE felhasznalo = ?');
        $row->execute([$u]);
        $user = $row->fetch();
        if ($user && password_verify($p, $user['jelszo_hash'])) {
            $pdo->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([$ip]);
            session_regenerate_id(true);
            $_SESSION['admin'] = $user['felhasznalo'];
            header('Location: /admin/index.php');
            exit;
        }
        usleep(700000);
        $pdo->prepare("INSERT INTO login_attempts (ip, probalkozas, elso, zarva) VALUES (?, 1, now(), NULL)
            ON CONFLICT (ip) DO UPDATE SET
                probalkozas = CASE WHEN login_attempts.elso < now() - interval '15 minutes' THEN 1 ELSE login_attempts.probalkozas + 1 END,
                elso        = CASE WHEN login_attempts.elso < now() - interval '15 minutes' THEN now() ELSE login_attempts.elso END,
                zarva       = CASE WHEN (CASE WHEN login_attempts.elso < now() - interval '15 minutes' THEN 1 ELSE login_attempts.probalkozas + 1 END) >= 5
                                  THEN now() + interval '15 minutes' ELSE login_attempts.zarva END")
            ->execute([$ip]);
        $hiba = 'Hibás felhasználónév vagy jelszó.';
    }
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
