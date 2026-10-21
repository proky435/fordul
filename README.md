# Autó-Fordul Kft — weboldal

Ford-specialista autóbontó + alkatrész-üzlet honlapja. PHP 8 + PostgreSQL + Apache,
egyetlen Docker image-ben. Kettős téma („műszakváltás": világos blueprint / sötét műhely),
kis admin felület az alkatrészek, a bontási lista és az „Ingyen adjuk" posztok kezeléséhez.

## Felépítés

```
app/
  public/            # Apache docroot — publikus oldalak
    index.php  alkatreszek.php  ingyen.php  rolunk.php  kapcsolat.php
    admin/           # jelszavas kezelőfelület
    assets/          # css + js (téma-váltó, mobil menü)
    uploads/         # feltöltött fotók (PHP végrehajtás tiltva)
  inc/               # config, db (PDO+auto-schema), auth, fejlec/lablec
  db/schema.sql      # táblák — első indításkor automatikusan lefut
Dockerfile           # php:8.3-apache + pdo_pgsql
docker-compose.yml   # web + postgres (lokál fejlesztés)
mockups/             # stílusvázlatok (történeti, nem kell deployolni)
```

## Lokális futtatás

```bash
docker compose up --build
# → http://localhost:8080
```

## Környezeti változók

| Változó          | Alapérték                        | Leírás                        |
|------------------|----------------------------------|-------------------------------|
| `DATABASE_URL`   | `postgres://ford:ford@db:5432/fordbonto` | Postgres kapcsolat (Render adja) |
| `ADMIN_PASSWORD` | `fordbonto-admin`                | Az `admin` fiók jelszava első indításkor |

## Render deploy

1. Új **Web Service** → Docker, a repo gyökeréből.
2. Adj hozzá **Render PostgreSQL**-t, és kösd a `DATABASE_URL` env-hez
   (a managed PG „Internal Database URL"-je).
3. Állítsd be az `ADMIN_PASSWORD` env-et (az első boot hozza létre a fiókot).
4. Perzisztens fájlokhoz (feltöltött fotók) érdemes **Diszket** csatolni
   az `app/public/uploads` útvonalra — nélküle redeploynál elvesznek.

## Admin

`/admin` — felhasználó: `admin`, jelszó: `ADMIN_PASSWORD` env (alapérték: `fordbonto-admin`).

- **Alkatrészek**: kategória (bontott/gyári/utángyártott), jármű (személy/haszon),
  típus, megnevezés, ár, fotó, láthatóság
- **Éppen bontjuk**: az udvaron álló autók listája
- **Posztok**: „Ingyen adjuk" rovat és hírek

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

Alkatrész-fotókat az admin felületen lehet feltölteni (a `uploads/` mappába mennek).

## Megjegyzések

- A publikus űrlapok (alkatrész-igénylés, üzenet) jelenleg demó-üzemmódban futnak
  (`data-demo`) — a bemutató után köthetők e-mail küldésre vagy DB-be.
- A `mockups/` mappa csak a design-vázlatokat tartalmazza, nem része a deploynak.
