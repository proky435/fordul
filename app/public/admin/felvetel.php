<?php
require_once __DIR__ . '/../../inc/auth.php';
require_login();
$title = 'Admin — Alkatrész-felvitel';
$anav = 'felvetel';
require __DIR__ . '/../../inc/fejlec.php';
require __DIR__ . '/../../inc/adminnav.php';
?>
<div class="adminwrap">
  <h2>Alkatrész-felvitel</h2>
  <p class="note">Válaszd ki a munkához illő módszert — mindegyik ugyanabba az alkatrész-listába ír.</p>

  <div class="fv-grid">
    <div class="panel fv-card">
      <div class="fv-badge mono">EGYEDI</div>
      <h3>Egyedi tétel</h3>
      <p>Teljes űrlap: kategória, típus, OEM cikkszám, motorkód, fotó + galéria. A „Mentés + új tétel" gombbal sorozatban is vihető — a típus és motorkód megmarad.</p>
      <a class="btn solid" href="/admin/parts.php?uj=1">Új tétel felvitele</a>
    </div>

    <div class="panel fv-card">
      <div class="fv-badge mono">DONOR</div>
      <h3>Kötegelt — donorautó</h3>
      <p>Az „Éppen bontjuk" autóihoz: pipáld be, ami jó belőle (28 gyakori tétel + egyéb sorok), egy mentéssel kerül be az összes. Tipikus flow: autó be → tételek be.</p>
      <a class="btn solid" href="/admin/kotegez.php">Donor kiválasztása</a>
    </div>

    <div class="panel fv-card">
      <div class="fv-badge mono">CSV</div>
      <h3>Import — Excel + fotók</h3>
      <p>Excelből/CSV-ből tömeges felvitel: letölthető minta, előnézet és validálás jóváhagyás előtt. A fotókat külön adod hozzá, a rendszer fájlnév alapján párosítja.</p>
      <a class="btn solid" href="/admin/import.php">Import indítása</a>
    </div>

    <div class="panel fv-card">
      <div class="fv-badge mono">MOBIL</div>
      <h3>Gyors — fotópont</h3>
      <p>Telefonról a telepen: csak fotó + megnevezés + ár. A finomabb mezőket (OEM, motorkód) utólag pótolod az asztali listában.</p>
      <a class="btn solid" href="/admin/gyors.php">Gyorsfelvitel</a>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../inc/lablec.php'; ?>
