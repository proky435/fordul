# Autó-Fordul Kft — weboldal

Ford-specialista autóbontó + alkatrész-üzlet honlapja. PHP 8 + PostgreSQL + Apache,
egyetlen Docker image-ben. Kettős téma („műszakváltás": világos blueprint / sötét műhely),
kis admin felület az alkatrészek, a bontási lista és a posztok kezeléséhez.

## Felépítés

```
app/
  public/            # Apache docroot — publikus oldalak
    index.php  alkatreszek.php  ingyen.php  hirek.php  rolunk.php
    kapcsolat.php  aszf.php  uzenet.php  sitemap.php
    admin/           # jelszavas kezelőfelület (alkatrészek, bontás, posztok, üzenetek)
    assets/          # css + js (téma-váltó, mobil menü, lightbox, VIN-dekódolás)
    uploads/         # feltöltött fotók (PHP végrehajtás tiltva .htaccess-szel)
  inc/               # config, db (PDO+auto-schema+migrációk), auth, mail, fejlec/lablec
  db/schema.sql      # táblák — első indításkor automatikusan lefut
  db/seed.sql        # demo tartalom (idempotens, csak üres táblába tölt)
Dockerfile           # php:8.3-apache + pdo_pgsql + gd + exif
docker-compose.yml   # web + postgres (lokál fejlesztés)
mockups/             # stílusvázlatok (történeti, nem kell deployolni)
```

## Fő funkciók

- Kereshető alkatrész-katalógus (kliensoldali szűrő + járműchipek + lapozás),
  OEM cikkszám / motorkód mezőkkel, ELADVA státuszjelzéssel
- Több fotó alkatrészenként + lightbox; feltöltéskor automatikus
  EXIF-elforgatás, max. 1600 px átméretezés és WebP-konverzió (GD)
- „Éppen bontjuk" donorautó-lista színnel + előtöltött „Kérdezz erről" gomb
- Űrlapok: alkatrész-igénylés (VIN + NHTSA-dekódolás), kapcsolat,
  pénteki érkezés-bejelentés — mind a `messages` táblába ír, adminban olvasható
- Admin: AJAX készlet-státusz, hír-kiemelés a kezdőlapra (max. 2),
  statisztika-sáv, modális törlés-megerősítés, CSRF + honeypot
- SEO: `robots.txt`, dinamikus `sitemap.xml`, meta description oldalanként,
  `AutoPartsStore` + `ItemList`/`Product` JSON-LD
- Opcionális SMTP értesítés új üzenetnél (env-vezérelt)

## Lokális futtatás

```bash
docker compose up --build
# → http://localhost:8080
```

## Környezeti változók

| Változó          | Alapérték                        | Leírás                        |
|------------------|----------------------------------|-------------------------------|
| `DATABASE_URL`   | `postgres://ford:ford@db:5432/fordbonto` | Postgres kapcsolat (Render adja) |
| `ADMIN_PASSWORD` | `fordbonto-admin`                | Az `admin` fiók jelszava első indításkor — **élesben kötelező átírni** |
| `SMTP_HOST`      | —                                | Ha beállítod, e-mail értesítés megy minden új űrlap-küldésről |
| `SMTP_PORT`      | `587`                            | SMTP port |
| `SMTP_USER` / `SMTP_PASS` | —                       | SMTP hitelesítés (Gmailnél alkalmazás-jelszó) |
| `SMTP_FROM`      | `SMTP_USER`                      | Feladó cím |
| `SMTP_SECURE`    | `tls`                            | `tls` (STARTTLS) vagy `none` |
| `NOTIFY_EMAIL`   | `fordautobonto@gmail.com`        | Értesítések címzettje |

## PHP beállítások

A Dockerfile `conf.d/uploads.ini`-t is ír: `upload_max_filesize=25M`,
`post_max_size=64M`, `memory_limit=256M`, `max_file_uploads=20` — a telefonos
fotók így átmennek a feltöltésen, a GD pedig WebP-re tömöríti őket.

## Render deploy

1. Új **Web Service** → Docker, a repo gyökeréből.
2. Adj hozzá **Render PostgreSQL**-t, és kösd a `DATABASE_URL` env-hez
   (a managed PG „Internal Database URL"-je).
3. Állítsd be az `ADMIN_PASSWORD` env-et (az első boot hozza létre a fiókot).
4. Perzisztens fájlokhoz (feltöltött fotók) érdemes **Diszket** csatolni
   az `app/public/uploads` útvonalra — nélküle redeploynál elvesznek.

## Admin

`/admin` — felhasználó: `admin`, jelszó: `ADMIN_PASSWORD` env
(a compose-fájlban `valtoztasd-meg`, élesben cseréld!). Jelszócsere: `/admin/jelszo.php`.

- **Alkatrészek**: kategória (bontott/gyári/utángyártott), jármű (személy/haszon),
  típus, megnevezés, OEM cikkszám, motorkód, ár, főkép + galéria, készlet-státusz
  (RAKTÁRON/ELADVA, AJAX-váltóval), láthatóság
- **Éppen bontjuk**: az udvaron álló autók (típus, évjárat, motor, szín, megjegyzés)
- **Ingyen adjuk** és **Hírek**: külön menüpont; a híreknél „Kezdőlapon" jelölés (max. 2)
- **Üzenetek**: beérkező űrlap-küldések típuscímkékkel (ALKATRÉSZ / ÜZENET / PÉNTEK),
  olvasott-jelölés, olvasatlan-szűrő

## Fotók

A fix fotóhelyek automatikusan aktiválódnak — elég bemásolni a képeket az
`app/public/assets/img/` mappába, semmilyen kódot nem kell nyúlni:

| Fájlnév       | Hol jelenik meg              |
|---------------|------------------------------|
| `uzlet.jpg`   | Kezdőlap — Rólunk panel      |
| `raktar.jpg`  | Kezdőlap — Rólunk panel      |
| `udvar.jpg`   | Kezdőlap — Rólunk panel      |
| `csapat.jpg`  | Rólunk oldal — szerviz panel |
| `muhely.jpg`  | Rólunk oldal — szerviz panel |
| `szerviz.jpg` | Rólunk oldal — szerviz panel |

Alkatrész-fotókat az admin felületen lehet feltölteni — feltöltéskor a szerver
automatikusan EXIF-elforgat, max. 1600 px-re méretez és WebP-be konvertál
(a `uploads/` volume-ba mennek; PHP-futtatás ott `.htaccess`-szel tiltva).

## Megjegyzések

- A publikus űrlapok a `messages` táblába írnak, és — ha az SMTP env-ek be
  vannak állítva — e-mail értesítés is megy. Honeypot + CSRF-védelem aktív.
- A `seed.sql` demótartalmat tölt: csak akkor fut, ha az adott tábla üres.
- A `mockups/` mappa csak a design-vázlatokat tartalmazza, nem része a deploynak.
