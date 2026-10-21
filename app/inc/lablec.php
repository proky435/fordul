</main>
<footer class="site">
  <div class="wrap foot-in">
    <div><strong>Autó-Fordul Kft.</strong> — „Köszönjük, hogy hozzánk Fordul!"</div>
    <div class="mono">© <?= date('Y') ?> · 1186 Budapest, Besence u. 8. · fordautobonto@gmail.com · <a href="/aszf.php" style="color:inherit">ÁSZF / Adatkezelés</a></div>
  </div>
</footer>
<div class="hazard" aria-hidden="true"></div>
<button id="toTop" class="toTop" type="button" aria-label="Vissza az oldal tetejére">TOP</button>
<?php if ($fl = flash_get()): ?>
<div class="toast <?= e($fl['tipus']) ?>" id="toast" role="status"><?= e($fl['uzenet']) ?></div>
<?php endif; ?>
<div class="cookie" id="cookieBar" hidden>
  <div class="mono" style="margin-bottom:6px">SÜTI-TÁJÉKOZTATÓ</div>
  <p>Az oldal a működéshez szükséges technikai sütiket és a böngésző helyi tárát használja (pl. a téma-választásod mentéséhez). Részletek: <a href="/aszf.php" style="color:inherit;text-decoration:underline">ÁSZF / adatkezelés</a>.</p>
  <div class="row"><button class="btn solid small" id="cookieOk" type="button">Rendben</button></div>
</div>
<script src="/assets/js/main.js?v=<?= @filemtime(PUBLIC_DIR . '/assets/js/main.js') ?>"></script>
</body>
</html>
