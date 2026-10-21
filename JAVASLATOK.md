# Fejlesztési javaslatok — Autó-Fordul Kft

Állapotjelölés: `[x]` kész · `[ ]` hátra van · `[~]` részben/átgondolandó

## Gyors nyerők

- [ ] **QR-címke nyomtatás az adminból** — minden alkatrészhez egyedi kód (`AF-...`), kinyomtatható címke. A „bevizsgált, egyedi jelölés" identitást fizikailag is visszaadja a raktárban.
- [ ] **Raktárhely-mező** az alkatrészhez (belső, nem publikus) — polc/sor/pozíció az adminban.
- [ ] **Üzenet-státusz** az admin Üzeneteknél: Új → Folyamatban → Kész.
- [ ] **Facebook-megosztás OG-képpel** oldalanként/alkatrészenként.
- [x] **Kereső a kezdőlapra** (hero-blokkba — `?q=` paraméter az `alkatreszek.php`-n automatikusan szűr)
- [x] **CSV export** az alkatrész-listáról az adminból *(import-kompatibilis oszlopsorrend + statusz/aktiv, UTF-8 BOM Excelhez)*
- [x] **Lightbox a fotókhoz + több fotó alkatrészenként** *(2026-10-21)*
- [x] **Alkatrész „mutasd mindet" lapozás** *(9/db, szűrő kompatibilis)*

## Középtávú

- [x] **VIN-dekódolás az űrlapban** (NHTSA vPIC API, kliensoldali — `WF0...` → gyártmány/típus/év automatikus kitöltés-javaslat)
- [x] **Statisztika-sáv az admin főoldalra** — új üzenetek / aktív tételek / legfrissebb bontás
- [x] **OEM cikkszám + motorkód + szín mezők** *(2026-10-21 — `parts.cikkszam`/`motorkod`/`statusz`, `dismantling.szin`, kártyán megjelenik + keresőbe beépítve)*
- [x] **Képátméretezés + WebP feltöltéskor** *(GD+exif a Dockerfile-ban, EXIF-elforgatás, max 1600px, q=82 WebP)*
- [x] **JSON-LD** *(`AutoPartsStore` globálisan + `ItemList`/`Product`/`Offer` az alkatrészekre, mpn + availability)*
- [x] **Bontós autó → „Kérdezz erről" gomb** *(előtöltött típus + üzenet, szín is megjelenik)*
- [x] **AJAX gyors-státusz** *(Raktáron/Eladva egy kattintás az admin listában, JSON-válasz)*
- [x] **Pénteki bejelentkezés űrlap** *(kezdőlapon, `forma='pentek'`, adminban PÉNTEK chip)*
- [ ] **„Kérlek értesítsd" típus-watch** — ha nincs a listában, a látogató beíratja a típust; új bontós autó feltöltésekor értesítendők listája.
- [ ] **Törzs-ID / partneregisztráció** — a régi rendszer kedvezményeinek adminisztrálása.
- [ ] **Több nyelv** (legalább EN) az EU-s beszállítók / határ menti vásárlók miatt.
- [ ] **„Hozd a régit" csere-akció blokk** a kezdőlapon.

## Üzemeltetés / biztonság

- [x] **sitemap.xml + robots.txt + meta description** oldalanként *(2026-10-21)*
- [x] **Süti-tájékoztató + ÁSZF/adatkezelés** *(banner + oldal)*
- [x] **SMTP e-mail értesítés** új üzenetnél (env-vezérelt, `SMTP_HOST` nélkül inaktív)
- [x] **Rate-limit az admin loginra** *(login_attempts tábla: 5 hiba/15 perc → 15 perces IP-tiltás + 0,7s késleltetés)*
- [x] **Feltöltött képek feldolgozása**: MIME-magic whitelist, EXIF-elforgatás, átméretezés/thumbnail *(GD: 1600px + WebP, 2026-10-21)*
- [x] **Backup-script**: *(compose `backup` service heti `pg_dump` → `backups/*.sql.gz`, 30 nap retention + `scripts/backup.sh` VPS-cronhoz)*
- [x] **Render-deploy + `ADMIN_PASSWORD` + uploads persistent disk** *(`render.yaml` blueprint: Docker web + PG + 5GB disk + generált jelszó)*
- [ ] **Backups külső tárhelyre másolása** (`rclone` → Drive/S3 a Render/VPS mellé)
- [ ] **Éles fotók**: `uzlet.jpg`, `raktar.jpg`, `udvar.jpg`, `csapat.jpg`, `muhely.jpg`, `szerviz.jpg` → `app/public/assets/img/`
- [ ] **Domain + HTTPS** átkötés a Webnode-ból

## Megjegyzés

- A régi oldalból csak a Ford-logó maradt (védjegy — nem használjuk); éles fotók kellenek.
- A `seed.sql` idempotens; a futó demo-DB-be a sorok szintű duplikáció-ellenőrzéssel tölthetők be.

## Későbbi méretezés

- [x] **Szerveroldali lapozás + szűrés** az `alkatreszek.php`-n — `?q=/kategoria=/jarmu=/oldal=` mind SQL-ben; szűretlen nézeten 9/kategória + „MIND A X MUTATÁSA" → lapozott lista (24/lap, számozott pager), JSON-LD csak szűretlenül (LIMIT 50)
