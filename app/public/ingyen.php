<?php
$active = 'ingyen';
$title = 'Ingyen adjuk';
$meta_desc = 'Díjtalan szolgáltatások és ingyen elvihető Ford alkatrészek az Autó-Fordul Kft-nél — telefonos segítség, akkumulátor-mérés, apróságok.';
require __DIR__ . '/../inc/fejlec.php';
require_once __DIR__ . '/../inc/db.php';

$posts = db()->query("SELECT * FROM posts WHERE aktiv AND rovat = 'ingyen' ORDER BY letrehozva DESC")->fetchAll();
?>
<section>
  <div class="wrap">
    <div class="sec-head">
      <span class="no mono">01 /</span>
      <h2>Ingyen adjuk</h2>
      <span class="hint mono">MERT A BONTÓ NEM CSAK ELAD, HANEM AD IS</span>
    </div>
    <div class="panel" style="margin-bottom:26px">
      <p>Időről időre kerül nálunk olyan alkatrész, információ vagy szolgáltatás, amit díjtalanul adunk tovább — ezeket itt gyűjtjük. Érdemes visszanézni, a lista folyamatosan változik.</p>
      <p class="mono" style="font-size:12px;color:var(--mut)">INGYENES ALKATRÉSZEK · DÍJTALAN SZOLGÁLTATÁSOK · HASZNOS INFÓK</p>
    </div>

    <?php if ($posts): ?>
    <div class="posts-grid">
      <?php foreach ($posts as $post): ?>
      <article class="post">
        <div class="date mono"><?= e(date('Y. m. d.', strtotime($post['letrehozva']))) ?></div>
        <h3><?= e($post['cim']) ?></h3>
        <p><?= nl2br(e($post['torzs'])) ?></p>
      </article>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="empty">A rovat feltöltés alatt áll — addig is érdeklődj telefonon, mi most éppen mit adunk ingyen: +36 1 290 3903</div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../inc/lablec.php'; ?>
