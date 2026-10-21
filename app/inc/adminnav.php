<?php
$anav = $anav ?? '';
$olvasatlan = 0;
try {
    $olvasatlan = (int) db()->query('SELECT COUNT(*) FROM messages WHERE NOT olvasott')->fetchColumn();
} catch (Throwable $e) {
}
?>
<div class="adminbar">
  <div class="wrap adminbar-in mono">
    <span class="ab-title">ADMIN</span>
    <a<?= $anav === 'parts' ? ' class="sel"' : '' ?> href="/admin/parts.php">Alkatrészek</a>
    <span class="ab-drop">
      <a<?= in_array($anav, ['felvetel', 'kotegez', 'import', 'gyors'], true) ? ' class="sel"' : '' ?> href="/admin/felvetel.php">Felvitel</a>
      <span class="ab-menu">
        <a href="/admin/parts.php?uj=1">Egyedi tétel</a>
        <a href="/admin/kotegez.php">Kötegelt — donorautó</a>
        <a href="/admin/import.php">Import — CSV + fotók</a>
        <a href="/admin/gyors.php">Gyors — mobil</a>
      </span>
    </span>
    <a<?= $anav === 'bontas' ? ' class="sel"' : '' ?> href="/admin/dismantling.php">Éppen bontjuk</a>
    <a<?= $anav === 'tipusok' ? ' class="sel"' : '' ?> href="/admin/tipusok.php">Típusok</a>
    <a<?= $anav === 'ingyen' ? ' class="sel"' : '' ?> href="/admin/posts.php?rovat=ingyen">Ingyen adjuk</a>
    <a<?= $anav === 'hirek' ? ' class="sel"' : '' ?> href="/admin/posts.php?rovat=hir">Hírek</a>
    <a<?= $anav === 'uzenetek' ? ' class="sel"' : '' ?> href="/admin/uzenetek.php">Üzenetek<?php if ($olvasatlan): ?><span class="abadge"><?= $olvasatlan ?></span><?php endif; ?></a>
    <a href="/index.php">← Oldal</a>
    <a class="ab-out" href="/admin/jelszo.php">Jelszó</a>
    <a class="ab-out" href="/admin/logout.php">Kilépés</a>
  </div>
</div>
