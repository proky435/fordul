<?php
$active = 'hirek';
$title = 'Hírek';
$meta_desc = 'Hírek az Autó-Fordul Kft-től — friss bontós autók, akciók, nyitvatartási változások.';
require __DIR__ . '/../inc/fejlec.php';
require_once __DIR__ . '/../inc/db.php';

$hirek = db()->query("SELECT * FROM posts WHERE aktiv AND rovat = 'hir' ORDER BY letrehozva DESC")->fetchAll();
?>
<section>
  <div class="wrap">
    <div class="sec-head">
      <span class="no mono">01 /</span>
      <h2>Hírek</h2>
      <span class="hint mono">SZÁLLÍTMÁNYOK · AKCIÓK · ÜZLETI HÍREK</span>
    </div>
    <?php if ($hirek): ?>
    <div class="posts-grid">
      <?php foreach ($hirek as $post): ?>
      <article class="post">
        <div class="date mono"><?= e(date('Y. m. d.', strtotime($post['letrehozva']))) ?></div>
        <h3><?= e($post['cim']) ?></h3>
        <p><?= nl2br(e($post['torzs'])) ?></p>
      </article>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="empty">JELENLEG NINCS FRISS HÍR — A TELEFON PEDIG MINDIG JÁR: +36 1 290 3903</div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../inc/lablec.php'; ?>
