<?php
require_once __DIR__ . '/../../inc/auth.php';
require_login();
$pdo = db();
$title = 'Admin';
$anav = '';
require __DIR__ . '/../../inc/fejlec.php';
require __DIR__ . '/../../inc/adminnav.php';

$stat = [
    'Olvasatlan üzenet'     => (int) $pdo->query('SELECT COUNT(*) FROM messages WHERE NOT olvasott')->fetchColumn(),
    'Üzenet az elmúlt 7 napban' => (int) $pdo->query("SELECT COUNT(*) FROM messages WHERE letrehozva > now() - interval '7 days'")->fetchColumn(),
    'Aktív alkatrész'       => (int) $pdo->query('SELECT COUNT(*) FROM parts WHERE aktiv')->fetchColumn(),
    'Bontás alatt'          => (int) $pdo->query('SELECT COUNT(*) FROM dismantling WHERE aktiv')->fetchColumn(),
];
$utolsoBontas = $pdo->query('SELECT tipus FROM dismantling WHERE aktiv ORDER BY letrehozva DESC LIMIT 1')->fetchColumn();
?>
<div class="adminwrap">
  <h2>Kezelőfelület</h2>

  <div class="stats">
    <?php foreach ($stat as $k => $v): ?>
    <div class="stat"><div class="v"><?= $v ?></div><div class="k"><?= e($k) ?></div></div>
    <?php endforeach; ?>
  </div>
  <?php if ($utolsoBontas): ?>
  <p class="mono" style="font-size:12px;color:var(--mut);margin:-14px 0 22px">LEGFRISSEBB BONTÁS: <?= e(mb_strtoupper($utolsoBontas)) ?></p>
  <?php endif; ?>
  <div class="dash">
    <a class="tag-card" href="/admin/parts.php">
      <div class="code mono">[ PRD ]</div>
      <h3>Alkatrészek</h3>
      <p>Bontott / gyári új / utángyártott tételek feltöltése, szerkesztése.</p>
      <div class="bar"></div>
    </a>
    <a class="tag-card" href="/admin/dismantling.php">
      <div class="code mono">[ DSM ]</div>
      <h3>Éppen bontjuk</h3>
      <p>Az udvaron álló, bontás alatt lévő autók listája.</p>
      <div class="bar"></div>
    </a>
    <a class="tag-card" href="/admin/posts.php?rovat=ingyen">
      <div class="code mono">[ PST ]</div>
      <h3>Ingyen adjuk</h3>
      <p>„Ingyen adjuk" rovat posztjainak közzététele.</p>
      <div class="bar"></div>
    </a>
    <a class="tag-card" href="/admin/posts.php?rovat=hir">
      <div class="code mono">[ HIR ]</div>
      <h3>Hírek</h3>
      <p>Hírek írása; max. 2 kijelölhető a kezdőlapra.</p>
      <div class="bar"></div>
    </a>
    <a class="tag-card" href="/admin/uzenetek.php">
      <div class="code mono">[ MSG ]</div>
      <h3>Üzenetek</h3>
      <p>Alkatrész-igénylések és kapcsolat-üzenetek beérkező mappája.</p>
      <div class="bar"></div>
    </a>
  </div>
</div>
<?php require __DIR__ . '/../../inc/lablec.php'; ?>
