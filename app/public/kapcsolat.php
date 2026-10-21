<?php
$active = 'kapcsolat';
$title = 'Kapcsolat';
$meta_desc = 'Autó-Fordul Kft elérhetőségei — 1186 Budapest, Besence utca 8. Telefon, e-mail, nyitvatartás, térkép és üzenetküldés.';
require __DIR__ . '/../inc/fejlec.php';
?>
<section>
  <div class="wrap">
    <div class="sec-head">
      <span class="no mono">01 /</span>
      <h2>Kapcsolat</h2>
      <span class="hint mono">FORDULJ HOZZÁNK BIZALOMMAL</span>
    </div>
    <div class="two">
      <div class="panel">
        <h3>Elérhetőségek</h3>
        <div class="contact-grid">
          <div class="cell"><div class="lbl mono">Cím</div><div class="val">Autó-Fordul Kft.<br>1186 Budapest, Besence u. 8.</div></div>
          <div class="cell"><div class="lbl mono">Kapcsolattartók</div><div class="val">Czinkóczi Zoltán<br>Horváth Zoltán</div></div>
          <div class="cell"><div class="lbl mono">Telefon</div><div class="val"><a href="tel:+3612903903">+36 1 290 3903</a><br><a href="tel:+36705821102">+36 70 582 1102</a><br><a href="tel:+36309413921">+36 30 941 3921</a></div></div>
          <div class="cell"><div class="lbl mono">E-mail</div><div class="val"><a href="mailto:fordautobonto@gmail.com">fordautobonto@gmail.com</a></div></div>
          <div class="cell"><div class="lbl mono">Nyitvatartás</div><div class="val">Hétfő–Csütörtök 8:30–17:00<br>Péntek 8:30–14:00</div></div>
        </div>
        <p class="mono" style="margin-top:18px;font-size:12px;color:var(--stamp-ink);border:1px dashed var(--stamp-ink);padding:10px 12px">! PÉNTEKEN CSAK TELEFONOS EGYEZTETÉSSEL: +36 30 941 3921</p>
        <div class="map-ph"><iframe title="Térkép — Besence utca 8." src="https://www.google.com/maps?q=Besence%20utca%208%2C%201186%20Budapest&output=embed" loading="lazy"></iframe></div>
      </div>
      <div class="panel kapcs">
        <h3>Üzenj nekünk</h3>
        <p>Írd meg, milyen alkatrészt keresel — alvázszámmal együtt — vagy kérdezz bármit.</p>
        <div class="request" style="padding:20px;margin-top:12px">
          <form method="post" action="/uzenet.php" style="grid-template-columns:1fr">
            <?= csrf_field() ?>
            <input type="hidden" name="forma" value="kapcsolat">
            <input type="hidden" name="vissza" value="/kapcsolat.php">
            <div class="field" style="display:none"><input name="ceg" tabindex="-1" autocomplete="off"></div>
            <div class="field"><label class="mono" for="k-nev">Név</label><input id="k-nev" name="nev" placeholder="Neved"></div>
            <div class="field"><label class="mono" for="k-tel">Telefon / e-mail *</label><input id="k-tel" name="elerhetoseg" required placeholder="Elérhetőséged"></div>
            <div class="field"><label class="mono" for="k-vin">Alvázszám (ha alkatrész kell)</label><input id="k-vin" name="vin" placeholder="WF0XXXXXXXXXXXXXX"></div>
            <div class="field"><label class="mono" for="k-msg">Üzenet *</label><textarea id="k-msg" name="uzenet" required placeholder="Miben segíthetünk?"></textarea></div>
            <button class="btn solid" type="submit">Üzenet küldése</button>
            <div class="form-ok<?= isset($_GET['ok']) ? ' show' : '' ?>">Köszönjük, megkaptuk! Hamarosan jelentkezünk.</div>
            <?php if (isset($_GET['hiba'])): ?><div class="note" style="color:var(--danger)">Töltsd ki a kötelező mezőket (elérhetőség + üzenet).</div><?php endif; ?>
          </form>
        </div>
        <p class="mono" style="margin-top:14px;font-size:12px;color:var(--mut)">REGISZTRÁCIÓHOZ: név + alvázszám + „REGISZTRÁCIÓ" a fenti e-mail címre.</p>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../inc/lablec.php'; ?>
