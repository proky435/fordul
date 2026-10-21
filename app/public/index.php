<?php
$active = 'kezdolap';
require __DIR__ . '/../inc/fejlec.php';
require_once __DIR__ . '/../inc/db.php';

$hirek = [];
$donorok = [];
$donorDb = 0;
try {
    $hirek = db()->query("SELECT * FROM posts WHERE aktiv AND rovat = 'hir' ORDER BY fooldalon DESC, letrehozva DESC LIMIT 2")->fetchAll();
    $donorok = db()->query('SELECT * FROM dismantling WHERE aktiv ORDER BY letrehozva DESC LIMIT 4')->fetchAll();
    $donorDb = (int) db()->query('SELECT COUNT(*) FROM dismantling WHERE aktiv')->fetchColumn();
} catch (Throwable $e) {
}
?>
<section class="hero">
  <div class="wrap hero-in">
    <div>
      <div class="kicker mono">Budapest XVIII. · Besence u. 8. · csak Ford</div>
      <h1>Köszönjük, hogy hozzánk <span class="turn">Fordul!<svg viewBox="0 0 44 44" aria-hidden="true"><circle class="spin" cx="22" cy="22" r="19"/><polygon points="22,3 18,10 26,10"/></svg></span></h1>
      <p class="lead">2003 óta autóbontóként és Ford-alkatrész üzletként. Bontott, gyári új és utángyártott alkatrészek — minden bontott darab bevizsgálva, egyedi jelöléssel, garanciával.</p>
      <form class="heroker" action="/alkatreszek.php" method="get">
        <input class="mono" type="search" name="q" placeholder="KERESÉS — pl. Focus MK2 generátor, 4M51…" aria-label="Keresés az alkatrészek között">
        <button class="btn solid" type="submit">Keresés</button>
      </form>
      <div class="cta">
        <a class="btn solid" href="tel:+3612903903">Hívás: +36 1 290 3903</a>
        <a class="btn ghost" href="/alkatreszek.php">Alkatrész-kínálat</a>
      </div>
    </div>
    <figure>
      <svg viewBox="0 0 640 280" width="100%" role="img" aria-label="Ford oldalnézet vázrajz">
        <line class="dd" x1="30" y1="210" x2="610" y2="210"/>
        <path class="m" d="M52 192 L74 160 Q104 148 136 146 L168 144 L208 100 Q218 88 250 86 L398 86 Q428 88 444 110 L466 146 L556 150 Q594 153 600 172 L596 194 L566 198"/>
        <circle class="m" cx="160" cy="192" r="34"/><circle class="d" cx="160" cy="192" r="14"/>
        <circle class="m" cx="496" cy="192" r="34"/><circle class="d" cx="496" cy="192" r="14"/>
        <line class="d" x1="52" y1="240" x2="600" y2="240"/>
        <path class="d" d="M52 234 L52 246 M600 234 L600 246"/>
        <line class="dd" x1="208" y1="100" x2="208" y2="40"/>
        <line class="dd" x1="466" y1="146" x2="466" y2="40"/>
        <text x="330" y="232">≈ 4 300 – 4 800 mm</text>
        <text x="212" y="36">A-OSZLOP / SZÉLVÉDŐ</text>
        <text x="380" y="36">HÁTSÓ KAROSSZÉRIA</text>
        <text class="ac" x="30" y="30">FORD — OLDALNÉZET / MÉRETJELÖLT VÁZ</text>
      </svg>
      <figcaption class="mono">RAJZSZ.: AF-2003 · BONTOTT // GYÁRI ÚJ // UTÁNGYÁRTOTT</figcaption>
    </figure>
  </div>
</section>

<div class="stamps">
  <span class="stamp">Bevizsgált ✓</span>
  <span class="stamp">Egyedi jelöléssel</span>
  <span class="stamp">1–3 hónap garancia</span>
  <span class="stamp">Személyes átvétel / utánvétes kiszállítás</span>
</div>

<section>
  <div class="wrap">
    <div class="sec-head">
      <span class="no mono">01 /</span>
      <h2>Alkatrész-kínálat</h2>
      <span class="hint mono">MONDEO · FOCUS · FIESTA · TRANSIT · ÉS MINDEN FORD</span>
    </div>
    <div class="tags">
      <article class="tag-card">
        <div class="code mono">KATEGÓRIA: BNT-001 · BONTOTT</div>
        <h3>Bontott alkatrészek</h3>
        <p>EU-ból érkező Fordokból, bevizsgálás után, egyedi jelöléssel és garanciával.</p>
        <div class="chips">
          <a class="chip mono" href="/alkatreszek.php?kategoria=bontott&amp;jarmu=szemely">SZEMÉLYAUTÓ →</a>
          <a class="chip mono" href="/alkatreszek.php?kategoria=bontott&amp;jarmu=haszon">HASZONGÉPJÁRMŰ →</a>
        </div>
        <div class="bar" aria-hidden="true"></div>
      </article>
      <article class="tag-card">
        <div class="code mono">KATEGÓRIA: OEM-002 · GYÁRI ÚJ</div>
        <h3>Gyári új alkatrészek</h3>
        <p>Eredeti gyári Ford alkatrészek — minőség és megbízhatóság első kézből.</p>
        <div class="chips">
          <a class="chip mono" href="/alkatreszek.php?kategoria=gyari&amp;jarmu=szemely">SZEMÉLYAUTÓ →</a>
          <a class="chip mono" href="/alkatreszek.php?kategoria=gyari&amp;jarmu=haszon">HASZONGÉPJÁRMŰ →</a>
        </div>
        <div class="bar" aria-hidden="true"></div>
      </article>
      <article class="tag-card">
        <div class="code mono">KATEGÓRIA: AFT-003 · UTÁNGYÁRTOTT</div>
        <h3>Utángyártott újak</h3>
        <p>Költséghatékony alternatíva, szintén személyautóhoz és haszongépjárműhöz.</p>
        <div class="chips">
          <a class="chip mono" href="/alkatreszek.php?kategoria=utangyartott&amp;jarmu=szemely">SZEMÉLYAUTÓ →</a>
          <a class="chip mono" href="/alkatreszek.php?kategoria=utangyartott&amp;jarmu=haszon">HASZONGÉPJÁRMŰ →</a>
        </div>
        <div class="bar" aria-hidden="true"></div>
      </article>
    </div>
  </div>
</section>

<section>
  <div class="wrap">
    <div class="sec-head">
      <span class="no mono">02 /</span>
      <h2>Éppen bontjuk</h2>
      <a class="act mono" href="/alkatreszek.php#bontas">ÖSSZES BONTÁSI AUTÓ (<?= $donorDb ?> DB) →</a>
      <span class="hint mono">FRISSEN ÉRKEZETT — AMI MÉG AZ AUTÓBAN VAN, ARRA IS KÉRDEZHETSZ</span>
    </div>
    <?php if ($donorok): ?>
    <div class="donor-cards">
      <?php foreach ($donorok as $d): ?>
      <?php
        $leiras = $d['tipus'] . ($d['evjarat'] ? ' (' . $d['evjarat'] . ')' : '')
          . ($d['motor'] ? ' · ' . $d['motor'] : '') . (($d['szin'] ?? '') ? ' · ' . $d['szin'] : '');
        $link = '/alkatreszek.php?tipus=' . rawurlencode($d['tipus'])
          . '&uzenet=' . rawurlencode('Érdeklődöm a bontás alatt álló autóról: ' . $leiras . '. Elérhető-e még belőle alkatrész?') . '#igenylo';
      ?>
      <a class="donor-card" href="<?= e($link) ?>">
        <div class="dc-img">
          <?php if (!empty($d['foto'])): ?>
            <img src="<?= e(UPLOAD_URL . '/' . $d['foto']) ?>" alt="<?= e($d['tipus']) ?>" loading="lazy">
          <?php else: ?>
            <span class="dc-nofoto mono">[ UDVAR ]</span>
          <?php endif; ?>
        </div>
        <div class="dc-body">
          <strong><?= e($d['tipus']) ?></strong>
          <span class="mono"><?= e(trim($d['evjarat'] . ' · ' . $d['motor'] . ' · ' . ($d['szin'] ?? ''), ' ·')) ?></span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="empty">A BONTÁSI LISTA FELTÖLTÉS ALATT — TELEFONON MEGMONDJUK, MI ÁLL AZ UDVARON: +36 30 941 3921</div>
    <?php endif; ?>
  </div>
</section>

<section>
  <div class="wrap">
    <div class="sec-head">
      <span class="no mono">03 /</span>
      <h2>Alkatrész-igénylés</h2>
      <span class="hint mono">ALVÁZSZÁM ALAPJÁN PONTOS AZONOSÍTÁS</span>
    </div>
    <div class="request" id="igenyles">
      <span class="demo mono">AZ ÜZENET KÖZVETLENÜL AZ ÜZLETNEK MEGY</span>
      <form method="post" action="/uzenet.php">
        <?= csrf_field() ?>
        <input type="hidden" name="forma" value="alkatresz">
        <input type="hidden" name="vissza" value="/index.php">
        <div class="field" style="display:none"><input name="ceg" tabindex="-1" autocomplete="off"></div>
        <div class="field"><label class="mono" for="f-tipus">Ford típusa</label><input id="f-tipus" name="tipus" placeholder="pl. Focus MK3"></div>
        <div class="field"><label class="mono" for="f-vin">Alvázszám (VIN)</label><input id="f-vin" name="vin" placeholder="WF0XXXXXXXXXXXXXX"></div>
        <div class="field"><label class="mono" for="f-part">Keresett alkatrész *</label><input id="f-part" name="uzenet" required placeholder="pl. jobb első lökhárító"></div>
        <div class="field"><label class="mono" for="f-tel">Név / telefon *</label><input id="f-tel" name="elerhetoseg" required placeholder="Hogy érhessünk el"></div>
        <button class="btn solid" type="submit">Igény küldése</button>
        <div class="form-ok<?= isset($_GET['ok']) ? ' show' : '' ?>">Köszönjük, megkaptuk! Hamarosan jelentkezünk.</div>
        <?php if (isset($_GET['hiba'])): ?><div class="note" style="color:var(--danger)">Töltsd ki a kötelező mezőket (alkatrész + elérhetőség).</div><?php endif; ?>
        <p class="note">→ regisztrációhoz elég a név és az alvázszám · részletek a Rólunk oldalon</p>
      </form>
    </div>
  </div>
</section>

<section>
  <div class="wrap">
    <div class="sec-head">
      <span class="no mono">04 /</span>
      <h2>Pénteki érkezés</h2>
      <span class="hint mono">PÉNTEKEN 8:30–14:00 · ELŐZETES EGYEZTETÉSSEL</span>
    </div>
    <div class="request">
      <span class="demo mono">PÉNTEKEN RAKTÁROZÁS VAN — VÁSÁRLÁS CSAK BEJELENTKEZÉSSEL</span>
      <form method="post" action="/uzenet.php">
        <?= csrf_field() ?>
        <input type="hidden" name="forma" value="pentek">
        <input type="hidden" name="vissza" value="/index.php">
        <div class="field" style="display:none"><input name="ceg" tabindex="-1" autocomplete="off"></div>
        <div class="field"><label class="mono" for="p-nev">Név *</label><input id="p-nev" name="nev" required placeholder="A neved"></div>
        <div class="field"><label class="mono" for="p-tel">Telefon *</label><input id="p-tel" name="elerhetoseg" required placeholder="+36 …"></div>
        <div class="field"><label class="mono" for="p-mit">Mit szeretnél átvenni? *</label><input id="p-mit" name="uzenet" required placeholder="pl. Focus MK3 generátor"></div>
        <div class="field"><label class="mono" for="p-idop">Érkezés kb. (8:30–14:00)</label><input id="p-idop" name="tipus" placeholder="pl. 10:00 körül"></div>
        <button class="btn solid" type="submit">Bejelentés küldése</button>
        <div class="form-ok<?= isset($_GET['ok']) ? ' show' : '' ?>">Köszönjük! Visszaigazolásig a bejelentés függőben — ha sürgős, hívj: +36 30 941 3921.</div>
        <?php if (isset($_GET['hiba'])): ?><div class="note" style="color:var(--danger)">Töltsd ki a kötelező mezőket (név, telefon, alkatrész).</div><?php endif; ?>
        <p class="note">→ telefonon is bejelentkezhetsz: +36 30 941 3921</p>
      </form>
    </div>
  </div>
</section>

<section class="reg">
  <div class="wrap">
    <div>
      <h2>Regisztrált ügyfél? <span>Árengedmény + hosszabb garancia.</span></h2>
      <p class="how mono">KÜLDJ E-MAILT: <b>név + alvázszám + „REGISZTRÁCIÓ"</b> → fordautobonto@gmail.com</p>
    </div>
    <ol>
      <li>Vásárláskori árengedmény + 30 napos árgarancia</li>
      <li>3 nap helyett 1–3 hónap garancia nálunk szerelt alkatrészre</li>
      <li>Utánvétes kiszállítás országosan, akár díjmentesen</li>
      <li>Csere-/bérautó és autómentés kedvezménnyel</li>
      <li>Műszaki-vizsga emlékeztető, akciók első kézből</li>
    </ol>
  </div>
</section>

<section>
  <div class="wrap">
    <div class="sec-head">
      <span class="no mono">05 /</span>
      <h2>Hírek</h2>
      <a class="act mono" href="/hirek.php">ÖSSZES HÍR →</a>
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

<section>
  <div class="wrap">
    <div class="sec-head">
      <span class="no mono">06 /</span>
      <h2>Rólunk &amp; Kapcsolat</h2>
      <span class="hint mono">GÉPJÁRMŰ-TECHNIKUSOK — NEM KELL ÉRTENED A FORDODHOZ</span>
    </div>
    <div class="two">
      <div class="panel">
        <h3>Mi értünk Ford-ul.</h3>
        <p>Az Autó-Fordul Kft kizárólag Ford típusú gépjárművek javítására és bontására szakosodott. Szervizünkben minden kolléga gépjármű-technikus — a te dolgod csak annyi, hogy vezeted és szereted a Fordodat, a szakmai részét bízd ránk.</p>
        <p><a href="/rolunk.php">Bővebben rólunk →</a></p>
        <div class="photos">
          <?= foto('uzlet.jpg', 'Az üzlet', '[ FOTÓ — ÜZLET ]') ?>
          <?= foto('raktar.jpg', 'Az alkatrész-raktár', '[ FOTÓ — RAKTÁR ]') ?>
          <?= foto('udvar.jpg', 'A bontóudvar', '[ FOTÓ — UDVAR ]') ?>
          <?= foto('munka.jpg', 'Munka a szervizben', '[ FOTÓ — MUNKA ]') ?>
        </div>
      </div>
      <div class="panel">
        <h3>Elérhetőség</h3>
        <div class="contact-grid">
          <div class="cell"><div class="lbl mono">Cím</div><div class="val">1186 Budapest, Besence u. 8.</div></div>
          <div class="cell"><div class="lbl mono">Telefon</div><div class="val"><a href="tel:+3612903903">+36 1 290 3903</a> · <a href="tel:+36705821102">+36 70 582 1102</a> · <a href="tel:+36309413921">+36 30 941 3921</a></div></div>
          <div class="cell"><div class="lbl mono">E-mail</div><div class="val"><a href="mailto:fordautobonto@gmail.com">fordautobonto@gmail.com</a></div></div>
          <div class="cell"><div class="lbl mono">Nyitvatartás</div><div class="val">H–Cs 8:30–17:00 · P 8:30–14:00</div></div>
        </div>
        <div class="map-ph"><iframe title="Térkép" src="https://www.google.com/maps?q=Besence%20utca%208%2C%201186%20Budapest&output=embed" loading="lazy"></iframe></div>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../inc/lablec.php'; ?>
