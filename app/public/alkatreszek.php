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

$pdo = db();

// Szűrők + lapozás (mind szerveroldali)
$q = trim((string) ($_GET['q'] ?? ''));
$kat = isset($kategoriak[$_GET['kategoria'] ?? '']) ? (string) $_GET['kategoria'] : '';
$jar = in_array($_GET['jarmu'] ?? '', ['szemely', 'haszon'], true) ? (string) $_GET['jarmu'] : '';
$oldal = max(1, (int) ($_GET['oldal'] ?? 1));
$per = 25;
$lapozott = $q !== '' || $kat !== '' || $jar !== '' || $oldal > 1;

function plink(string $q, string $kat, string $jar, int $oldal): string
{
    $p = [];
    if ($q !== '') $p['q'] = $q;
    if ($kat !== '') $p['kategoria'] = $kat;
    if ($jar !== '') $p['jarmu'] = $jar;
    if ($oldal > 1) $p['oldal'] = $oldal;
    return '/alkatreszek.php' . ($p ? '?' . http_build_query($p) : '');
}

$parts = [];
$byKat = ['bontott' => [], 'gyari' => [], 'utangyartott' => []];
$katDb = ['bontott' => 0, 'gyari' => 0, 'utangyartott' => 0];
$talalat = 0;
$oldalak = 1;

if (!$lapozott) {
    // Szűretlen nézet: 9-9 friss tétel kategóriánként + darabszám
    foreach ($kategoriak as $key => $_) {
        $st = $pdo->prepare('SELECT * FROM parts WHERE aktiv AND kategoria = ? ORDER BY letrehozva DESC LIMIT 10');
        $st->execute([$key]);
        $byKat[$key] = $st->fetchAll();
        $kc = $pdo->prepare('SELECT COUNT(*) FROM parts WHERE aktiv AND kategoria = ?');
        $kc->execute([$key]);
        $katDb[$key] = (int) $kc->fetchColumn();
    }
} else {
    // Szűrt/lapozott nézet: WHERE-építés + COUNT + LIMIT/OFFSET
    $wh = ['aktiv'];
    $pa = [];
    if ($kat !== '') { $wh[] = 'kategoria = ?'; $pa[] = $kat; }
    if ($jar !== '') { $wh[] = 'jarmu = ?'; $pa[] = $jar; }
    if ($q !== '') {
        $wh[] = '(megnevezes ILIKE ? OR tipus ILIKE ? OR cikkszam ILIKE ? OR motorkod ILIKE ?)';
        $like = '%' . $q . '%';
        array_push($pa, $like, $like, $like, $like);
    }
    $w = implode(' AND ', $wh);
    $st = $pdo->prepare("SELECT COUNT(*) FROM parts WHERE $w");
    $st->execute($pa);
    $talalat = (int) $st->fetchColumn();
    $oldalak = max(1, (int) ceil($talalat / $per));
    $oldal = min($oldal, $oldalak);
    $st = $pdo->prepare("SELECT * FROM parts WHERE $w ORDER BY letrehozva DESC LIMIT ? OFFSET ?");
    $st->execute(array_merge($pa, [$per, ($oldal - 1) * $per]));
    $parts = $st->fetchAll();
}

$dism = $pdo->query('SELECT * FROM dismantling WHERE aktiv ORDER BY letrehozva DESC')->fetchAll();

// Donorautó-gomb előtöltése (tipus + üzenet a „Nem találod?" űrlapba)
$preTipus = trim((string)($_GET['tipus'] ?? ''));
$preUzenet = trim((string)($_GET['uzenet'] ?? ''));

// Kártya kirajzoló (a két nézet ugyanazt használja)
function pcard(array $p): void
{
    $kepek = array_values(array_filter(array_merge([$p['foto']], array_map('trim', explode(',', (string)($p['fotok'] ?? ''))))));
    $eladva = ($p['statusz'] ?? 'raktaron') === 'eladva';
    ?>
    <article class="pcard<?= $eladva ? ' eladva' : '' ?>">
      <div class="thumb"<?php if ($kepek): ?> data-fotos="<?= e(implode('|', array_map(fn($f) => UPLOAD_URL . '/' . $f, $kepek))) ?>" title="Nagyítás"<?php endif; ?>>
        <?php if ($kepek): ?>
          <img src="<?= e(UPLOAD_URL . '/' . $kepek[0]) ?>" alt="<?= e($p['megnevezes']) ?>" loading="lazy">
          <?php if (count($kepek) > 1): ?><span class="thumb-n mono">+<?= count($kepek) - 1 ?></span><?php endif; ?>
        <?php else: ?>
          <?= part_icon($p['megnevezes']) ?>
        <?php endif; ?>
        <?php if ($eladva): ?><span class="sold mono">ELADVA</span><?php endif; ?>
        <?php if ($kepek && istrue($p['foto_donor'] ?? false)): ?><span class="donorphoto mono">DONORFOTÓ</span><?php endif; ?>
      </div>
      <h4><?= e($p['megnevezes']) ?></h4>
      <div class="meta mono"><?= e($p['tipus']) ?><?= $p['jarmu'] === 'haszon' ? ' · HASZONGÉPJÁRMŰ' : ' · SZEMÉLYAUTÓ' ?></div>
      <?php if (($p['cikkszam'] ?? '') !== '' || ($p['motorkod'] ?? '') !== ''): ?>
      <div class="meta mono" style="color:var(--mut)"><?php if ($p['cikkszam']): ?>CIKKSZÁM: <?= e($p['cikkszam']) ?><?php endif; ?><?php if ($p['cikkszam'] && $p['motorkod']): ?> · <?php endif; ?><?php if ($p['motorkod']): ?>MOTOR: <?= e($p['motorkod']) ?><?php endif; ?></div>
      <?php endif; ?>
      <div class="price mono"><?= $eladva ? 'Eladva' : ($p['ar'] !== null ? number_format((int)$p['ar'], 0, ',', ' ') . ' Ft' : 'Ár: egyeztetés szerint') ?></div>
    </article>
    <?php
}
?>
<section>
  <div class="wrap">
    <div class="sec-head">
      <span class="no mono">01 /</span>
      <h2>Alkatrész-kínálat</h2>
      <span class="hint mono">MINDEN BONTOTT DARAB BEVIZSGÁLVA · EGYEDI JELÖLÉSSEL</span>
    </div>

    <div class="pfilter">
      <form class="pf-form" method="get" action="/alkatreszek.php">
        <?php if ($kat !== ''): ?><input type="hidden" name="kategoria" value="<?= e($kat) ?>"><?php endif; ?>
        <?php if ($jar !== ''): ?><input type="hidden" name="jarmu" value="<?= e($jar) ?>"><?php endif; ?>
        <input class="mono" type="search" name="q" value="<?= e($q) ?>" placeholder="KERESÉS — típus, alkatrész, cikkszám, motorkód…" aria-label="Keresés">
        <button class="btn solid" type="submit">Keresés</button>
      </form>
      <div class="pf-chips mono">
        <a class="chip<?= $kat === '' ? ' sel' : '' ?>" href="<?= e(plink($q, '', $jar, 1)) ?>">ÖSSZES</a>
        <?php foreach ($kategoriak as $key => [$code, $nev]): ?>
        <a class="chip<?= $kat === $key ? ' sel' : '' ?>" href="<?= e(plink($q, $key, $jar, 1)) ?>"><?= e(mb_strtoupper($nev)) ?></a>
        <?php endforeach; ?>
        <span class="pf-sep"></span>
        <a class="chip<?= $jar === '' ? ' sel' : '' ?>" href="<?= e(plink($q, $kat, '', 1)) ?>">SZEMÉLY+HASZON</a>
        <a class="chip<?= $jar === 'szemely' ? ' sel' : '' ?>" href="<?= e(plink($q, $kat, 'szemely', 1)) ?>">SZEMÉLY</a>
        <a class="chip<?= $jar === 'haszon' ? ' sel' : '' ?>" href="<?= e(plink($q, $kat, 'haszon', 1)) ?>">HASZONGÉPJÁRMŰ</a>
      </div>
    </div>
    <p class="note mono" style="font-size:11px;letter-spacing:.5px;margin-top:8px">ÁTVÉTEL: SZEMÉLYESEN A BESENCE U. 8-BAN · UTÁNVÉTES KISZÁLLÍTÁS ORSZÁGOSAN (ÉRTÉKTŐL FÜGGŐEN AKÁR DÍJMENTES)</p>

    <?php if (!$lapozott): ?>

      <?php foreach ($kategoriak as $key => [$code, $nev, $leiras]): ?>
      <div class="sec-head" id="kat-<?= e($key) ?>" style="margin-top:<?= $key === 'bontott' ? '0' : '40px' ?>;border-bottom-color:var(--line);scroll-margin-top:110px">
        <span class="no mono"><?= e($code) ?></span>
        <h2 style="font-size:22px"><?= e($nev) ?></h2>
        <span class="hint mono">SZEMÉLYAUTÓ + HASZONGÉPJÁRMŰ</span>
      </div>
      <p style="font-size:14px;color:var(--mut);margin:-14px 0 20px"><?= e($leiras) ?></p>

      <?php if ($byKat[$key]): ?>
      <div class="plist">
        <?php foreach ($byKat[$key] as $p) pcard($p); ?>
      </div>
      <?php if ($katDb[$key] > 10): ?>
      <p style="text-align:center;margin:-6px 0 8px"><a class="btn ghost" href="<?= e(plink('', $key, '', 1)) ?>">MIND A <?= $katDb[$key] ?> MUTATÁSA →</a></p>
      <?php endif; ?>
      <?php else: ?>
      <div class="empty">Ebben a kategóriában a feltöltés folyamatban — kérdezz telefonon: +36 1 290 3903</div>
      <?php endif; ?>
      <?php endforeach; ?>

    <?php else: ?>

      <p class="mono" style="font-size:12px;letter-spacing:.5px;margin:14px 0 16px"><?= $talalat ?> TALÁLAT<?= $q !== '' ? ' — „' . e($q) . '"' : '' ?><?= $oldalak > 1 ? ' · ' . $oldal . '/' . $oldalak . '. OLDAL' : '' ?></p>
      <?php if ($parts): ?>
      <div class="plist">
        <?php foreach ($parts as $p) pcard($p); ?>
      </div>
      <?php if ($oldalak > 1): ?>
      <div class="pager mono">
        <?php if ($oldal > 1): ?><a href="<?= e(plink($q, $kat, $jar, $oldal - 1)) ?>">‹ ELŐZŐ</a><?php endif; ?>
        <?php for ($i = max(1, $oldal - 3); $i <= min($oldalak, $oldal + 3); $i++): ?>
          <?php if ($i === $oldal): ?><span class="pg-cur"><?= $i ?></span>
          <?php else: ?><a href="<?= e(plink($q, $kat, $jar, $i)) ?>"><?= $i ?></a><?php endif; ?>
        <?php endfor; ?>
        <?php if ($oldal < $oldalak): ?><a href="<?= e(plink($q, $kat, $jar, $oldal + 1)) ?>">KÖVETKEZŐ ›</a><?php endif; ?>
      </div>
      <?php endif; ?>
      <?php else: ?>
      <div class="empty">NINCS TALÁLAT<?= $q !== '' ? ' — „' . e($q) . '"' : '' ?> — PRÓBÁLJ MÁS KIFEJEZÉST, VAGY KÉRDEZZ TELEFONON: +36 1 290 3903</div>
      <p style="text-align:center;margin-top:10px"><a class="btn ghost" href="/alkatreszek.php">Szűrő törlése — teljes kínálat</a></p>
      <?php endif; ?>

    <?php endif; ?>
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
// Strukturált adat: alkatrész-ItemList (csak a szűretlen nézeten, max. 50 tétel)
if (!$lapozott) {
    $katNevPub = ['bontott' => 'bontott alkatrész', 'gyari' => 'gyári új alkatrész', 'utangyartott' => 'utángyártott alkatrész'];
    $ldItems = [];
    foreach ($pdo->query('SELECT * FROM parts WHERE aktiv ORDER BY letrehozva DESC LIMIT 50') as $i => $p) {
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
    if ($ldItems):
    ?>
<script type="application/ld+json">
<?= json_encode(['@context' => 'https://schema.org', '@type' => 'ItemList', 'itemListElement' => $ldItems], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?>
</script>
    <?php endif;
}
require __DIR__ . '/../inc/lablec.php';
