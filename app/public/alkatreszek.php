<?php
$active = 'alkatreszek';
$title = 'Alkatrészek';
$meta_desc = 'Bontott, gyári új és utángyártott Ford alkatrészek készletről — személyautóra és haszongépjárműre. Bevizsgált, egyedi jelöléssel, 1–3 hónap garanciával. Kereshető katalógus.';
require __DIR__ . '/../inc/fejlec.php';
require_once __DIR__ . '/../inc/db.php';

$kategoriak = [
    'bontott'       => ['BNT-001 · BONTOTT', 'Bontott alkatrészek', 'EU-ból érkező Fordokból, bevizsgálás után, egyedi jelöléssel és garanciával.'],
    'gyari'         => ['OEM-002 · GYÁRI ÚJ', 'Gyári új alkatrészek', 'Eredeti gyári Ford alkatrészek — minőség és megbízhatóság első kézből.'],
    'utangyartott'  => ['AFT-003 · UTÁNGYÁRTOTT', 'Utángyártott újak', 'Költséghatékony alternatíva, szintén személyautóhoz és haszongépjárműhöz.'],
];

$parts = db()->query("SELECT * FROM parts WHERE aktiv ORDER BY letrehozva DESC")->fetchAll();
$byKat = ['bontott' => [], 'gyari' => [], 'utangyartott' => []];
foreach ($parts as $p) {
    $byKat[$p['kategoria']][] = $p;
}
$dism = db()->query("SELECT * FROM dismantling WHERE aktiv ORDER BY letrehozva DESC")->fetchAll();

// Donorautó-gomb előtöltése (tipus + üzenet a „Nem találod?" űrlapba)
$preTipus = trim((string)($_GET['tipus'] ?? ''));
$preUzenet = trim((string)($_GET['uzenet'] ?? ''));
?>
<section>
  <div class="wrap">
    <div class="sec-head">
      <span class="no mono">01 /</span>
      <h2>Alkatrész-kínálat</h2>
      <span class="hint mono">MINDEN BONTOTT DARAB BEVIZSGÁLVA · EGYEDI JELÖLÉSSEL</span>
    </div>

    <?php if ($parts): ?>
    <div class="pfilter">
      <input id="pker" class="mono" type="search" placeholder="KERESÉS — típus vagy alkatrész…">
      <div class="pf-chips mono">
        <button class="chip sel" type="button" data-j="">ÖSSZES</button>
        <button class="chip" type="button" data-j="szemely">SZEMÉLY</button>
        <button class="chip" type="button" data-j="haszon">HASZONJÁRMŰ</button>
      </div>
    </div>
    <div class="empty" id="pnoresult" style="display:none">NINCS TALÁLAT — PRÓBÁLJ MÁS KIFEJEZÉST, VAGY KÉRDEZZ TELEFONON: +36 1 290 3903</div>
    <p class="note mono" style="font-size:11px;letter-spacing:.5px;margin-top:8px">ÁTVÉTEL: SZEMÉLYESEN A BESENCE U. 8-BAN · POSTÁZÁS / FUTÁR TELEFONOS EGYEZTETÉSSEL</p>
    <?php endif; ?>

    <?php foreach ($kategoriak as $key => [$code, $nev, $leiras]): ?>
    <div class="sec-head" id="kat-<?= e($key) ?>" style="margin-top:<?= $key === 'bontott' ? '0' : '40px' ?>;border-bottom-color:var(--line);scroll-margin-top:110px">
      <span class="no mono"><?= e($code) ?></span>
      <h2 style="font-size:22px"><?= e($nev) ?></h2>
      <span class="hint mono">SZEMÉLYAUTÓ + HASZONGÉPJÁRMŰ</span>
    </div>
    <p style="font-size:14px;color:var(--mut);margin:-14px 0 20px"><?= e($leiras) ?></p>

    <?php if ($byKat[$key]): ?>
    <div class="plist"<?= count($byKat[$key]) > 9 ? ' data-collapsed="1"' : '' ?>>
      <?php foreach ($byKat[$key] as $i => $p): ?>
      <?php
        $kepek = array_values(array_filter(array_merge([$p['foto']], array_map('trim', explode(',', (string)($p['fotok'] ?? ''))))));
      ?>
      <article class="pcard<?= ($p['statusz'] ?? 'raktaron') === 'eladva' ? ' eladva' : '' ?>" data-k="<?= e(mb_strtolower($p['megnevezes'] . ' ' . $p['tipus'] . ' ' . ($p['cikkszam'] ?? '') . ' ' . ($p['motorkod'] ?? ''))) ?>" data-j="<?= e($p['jarmu']) ?>"<?= $i >= 9 ? ' data-xtra="1" hidden' : '' ?>>
        <div class="thumb"<?php if ($kepek): ?> data-fotos="<?= e(implode('|', array_map(fn($f) => UPLOAD_URL . '/' . $f, $kepek))) ?>" title="Nagyítás"<?php endif; ?>>
          <?php if ($kepek): ?>
            <img src="<?= e(UPLOAD_URL . '/' . $kepek[0]) ?>" alt="<?= e($p['megnevezes']) ?>" loading="lazy">
            <?php if (count($kepek) > 1): ?><span class="thumb-n mono">+<?= count($kepek) - 1 ?></span><?php endif; ?>
          <?php else: ?>
            [ FOTÓ ]
          <?php endif; ?>
          <?php if (($p['statusz'] ?? 'raktaron') === 'eladva'): ?><span class="sold mono">ELADVA</span><?php endif; ?>
          <?php if ($kepek && istrue($p['foto_donor'] ?? false)): ?><span class="donorphoto mono">DONORFOTÓ</span><?php endif; ?>
        </div>
        <h4><?= e($p['megnevezes']) ?></h4>
        <div class="meta mono"><?= e($p['tipus']) ?><?= $p['jarmu'] === 'haszon' ? ' · HASZONGÉPJÁRMŰ' : ' · SZEMÉLYAUTÓ' ?></div>
        <?php if (($p['cikkszam'] ?? '') !== '' || ($p['motorkod'] ?? '') !== ''): ?>
        <div class="meta mono" style="color:var(--mut)"><?php if ($p['cikkszam']): ?>CIKKSZÁM: <?= e($p['cikkszam']) ?><?php endif; ?><?php if ($p['cikkszam'] && $p['motorkod']): ?> · <?php endif; ?><?php if ($p['motorkod']): ?>MOTOR: <?= e($p['motorkod']) ?><?php endif; ?></div>
        <?php endif; ?>
        <div class="price mono"><?= ($p['statusz'] ?? 'raktaron') === 'eladva' ? 'Eladva' : ($p['ar'] !== null ? number_format((int)$p['ar'], 0, ',', ' ') . ' Ft' : 'Ár: egyeztetés szerint') ?></div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php if (count($byKat[$key]) > 9): ?>
    <p style="text-align:center;margin:-6px 0 8px"><button class="btn ghost pmore" type="button">MIND A <?= count($byKat[$key]) ?> MUTATÁSA ↓</button></p>
    <?php endif; ?>
    <?php else: ?>
    <div class="empty">Ebben a kategóriában a feltöltés folyamatban — kérdezz telefonon: +36 1 290 3903</div>
    <?php endif; ?>
    <?php endforeach; ?>
  </div>
</section>

<section class="reg" style="padding:0" id="bontas">
  <div class="wrap" style="padding-top:34px;padding-bottom:34px;display:block">
    <div class="sec-head" style="border-bottom-color:var(--reg-li-line);margin-bottom:20px">
      <span class="no mono" style="color:var(--reg-no)">02 /</span>
      <h2 style="color:var(--reg-h2)">Éppen bontjuk</h2>
      <span class="hint mono" style="color:var(--reg-how)">AMIT AZ UDVARON LÁTSZ, ABBÓL MAJD LESZ ALKATRÉSZ — KÉRDEZZ RÁ!</span>
    </div>
    <?php if ($dism): ?>
    <table class="dtable" style="color:var(--reg-ink)">
      <thead><tr><th></th><th>Típus</th><th>Évjárat</th><th>Motor</th><th>Szín</th><th>Megjegyzés</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($dism as $d): ?>
        <?php
          $donorLeiras = $d['tipus'] . ($d['evjarat'] ? ' (' . $d['evjarat'] . ')' : '')
            . ($d['motor'] ? ' · ' . $d['motor'] : '') . (($d['szin'] ?? '') ? ' · ' . $d['szin'] : '');
          $donorLink = '/alkatreszek.php?tipus=' . rawurlencode($d['tipus'])
            . '&uzenet=' . rawurlencode('Érdeklődöm a bontás alatt álló autóról: ' . $donorLeiras . ($d['megjegyzes'] ? ' — ' . $d['megjegyzes'] : '') . '. Elérhető-e még belőle alkatrész?')
            . '#igenylo';
        ?>
        <tr>
          <td style="width:44px"><?php if (!empty($d['foto'])): ?><img class="thumb-s" src="<?= e(UPLOAD_URL . '/' . $d['foto']) ?>" alt="<?= e($d['tipus']) ?>" loading="lazy"><?php endif; ?></td>
          <td class="tt"><?= e($d['tipus']) ?></td>
          <td class="mm"><?= e($d['evjarat']) ?></td>
          <td class="mm"><?= e($d['motor']) ?></td>
          <td><?= e($d['szin'] ?? '') ?></td>
          <td><?= e($d['megjegyzes']) ?></td>
          <td style="white-space:nowrap"><a class="btn ghost small" href="<?= e($donorLink) ?>">Kérdezz erről →</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>
    <div class="empty" style="color:var(--reg-how);border-color:var(--reg-li-line)">Az aktuális bontási lista feltöltés alatt — telefonon szívesen megmondjuk, mi áll az udvaron: +36 30 941 3921</div>
    <?php endif; ?>
  </div>
</section>

<section id="igenylo">
  <div class="wrap">
    <div class="sec-head">
      <span class="no mono">03 /</span>
      <h2>Nem találod?</h2>
      <span class="hint mono">ÍRD MEG ALVÁZSZÁMMAL — MEGKERESSÜK</span>
    </div>
    <div class="request">
      <form method="post" action="/uzenet.php">
        <?= csrf_field() ?>
        <input type="hidden" name="forma" value="alkatresz">
        <input type="hidden" name="vissza" value="/alkatreszek.php">
        <div class="field" style="display:none"><input name="ceg" tabindex="-1" autocomplete="off"></div>
        <div class="field"><label class="mono" for="a-tipus">Ford típusa</label><input id="a-tipus" name="tipus" value="<?= e($preTipus) ?>" placeholder="pl. Mondeo MK4"></div>
        <div class="field"><label class="mono" for="a-vin">Alvázszám (VIN)</label><input id="a-vin" name="vin" placeholder="WF0XXXXXXXXXXXXXX"></div>
        <div class="field"><label class="mono" for="a-part">Keresett alkatrész *</label><input id="a-part" name="uzenet" required value="<?= e($preUzenet) ?>" placeholder="pl. váltó"></div>
        <div class="field"><label class="mono" for="a-tel">Név / telefon *</label><input id="a-tel" name="elerhetoseg" required placeholder="Elérhetőség"></div>
        <button class="btn solid" type="submit">Küldés</button>
        <div class="form-ok<?= isset($_GET['ok']) ? ' show' : '' ?>">Köszönjük, megkaptuk! Hamarosan jelentkezünk.</div>
        <?php if (isset($_GET['hiba'])): ?><div class="note" style="color:var(--danger)">Töltsd ki a kötelező mezőket (alkatrész + elérhetőség).</div><?php endif; ?>
      </form>
    </div>
  </div>
</section>
<?php
// Strukturált adat: alkatrész-ItemList (Google rich results)
$katNevPub = ['bontott' => 'bontott alkatrész', 'gyari' => 'gyári új alkatrész', 'utangyartott' => 'utángyártott alkatrész'];
$ldItems = [];
foreach ($parts as $i => $p) {
    $it = [
        '@type' => 'ListItem',
        'position' => $i + 1,
        'item' => array_filter([
            '@type' => 'Product',
            'name' => $p['megnevezes'],
            'description' => trim($p['tipus'] . ' — ' . ($katNevPub[$p['kategoria']] ?? 'Ford alkatrész')),
            'brand' => 'Ford',
            'mpn' => $p['cikkszam'] ?: null,
            'itemCondition' => $p['kategoria'] === 'bontott' ? 'https://schema.org/UsedCondition' : 'https://schema.org/NewCondition',
            'offers' => array_filter([
                '@type' => 'Offer',
                'price' => $p['ar'] !== null ? (int)$p['ar'] : null,
                'priceCurrency' => 'HUF',
                'availability' => ($p['statusz'] ?? 'raktaron') === 'eladva'
                    ? 'https://schema.org/SoldOut'
                    : 'https://schema.org/InStock',
            ]),
        ]),
    ];
    if ($it['item']['itemCondition'] === null) unset($it['item']['itemCondition']);
    if (!$it['item']['offers']) unset($it['item']['offers']);
    $ldItems[] = $it;
}
?>
<script type="application/ld+json">
<?= json_encode(['@context' => 'https://schema.org', '@type' => 'ItemList', 'itemListElement' => $ldItems], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?>
</script>
<?php require __DIR__ . '/../inc/lablec.php'; ?>
