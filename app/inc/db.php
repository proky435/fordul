<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $url = getenv('DATABASE_URL');
    if ($url) {
        $p = parse_url($url);
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            $p['host'] ?? 'localhost',
            $p['port'] ?? 5432,
            ltrim($p['path'] ?? '/fordbonto', '/')
        );
        $pdo = new PDO($dsn, $p['user'] ?? 'postgres', $p['pass'] ?? '', db_opts());
    } else {
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            getenv('DB_HOST') ?: 'db',
            getenv('DB_PORT') ?: '5432',
            getenv('DB_NAME') ?: 'fordbonto'
        );
        $pdo = new PDO($dsn, getenv('DB_USER') ?: 'ford', getenv('DB_PASS') ?: 'ford', db_opts());
    }

    db_bootstrap($pdo);
    return $pdo;
}

function db_opts(): array
{
    return [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
}

// Első indításkor (vagy új tábláknál) lefuttatja a schema.sql-t,
// és ha nincs admin fiók, létrehozza az ADMIN_PASSWORD env-ből.
function db_bootstrap(PDO $pdo): void
{
    $fresh = false;
    try {
        $pdo->query('SELECT 1 FROM messages LIMIT 1');
        $pdo->query('SELECT 1 FROM admin_users LIMIT 1');
    } catch (Throwable $e) {
        $sql = file_get_contents(ROOT . DIRECTORY_SEPARATOR . 'db' . DIRECTORY_SEPARATOR . 'schema.sql');
        if ($sql !== false) {
            $pdo->exec($sql);
            $fresh = true;
        }
    }

    // Friss (üres) adatbázisnál demóadat-seed — SEED_DEMO=0-val kikapcsolható
    if ($fresh && getenv('SEED_DEMO') !== '0') {
        $seed = file_get_contents(ROOT . DIRECTORY_SEPARATOR . 'db' . DIRECTORY_SEPARATOR . 'seed.sql');
        if ($seed !== false) {
            try {
                $pdo->exec($seed);
            } catch (Throwable $e) {
                error_log('seed.sql: ' . $e->getMessage());
            }
        }
    }

    // Későbbi oszlop-bővítések (meglévő adatbázisokra is lefut)
    foreach ([
        "ALTER TABLE posts ADD COLUMN fooldalon BOOLEAN NOT NULL DEFAULT FALSE" => 'SELECT fooldalon FROM posts LIMIT 1',
        "ALTER TABLE parts ADD COLUMN fotok TEXT NOT NULL DEFAULT ''" => 'SELECT fotok FROM parts LIMIT 1',
        "ALTER TABLE parts ADD COLUMN cikkszam VARCHAR(60) NOT NULL DEFAULT ''" => 'SELECT cikkszam FROM parts LIMIT 1',
        "ALTER TABLE parts ADD COLUMN motorkod VARCHAR(40) NOT NULL DEFAULT ''" => 'SELECT motorkod FROM parts LIMIT 1',
        "ALTER TABLE parts ADD COLUMN statusz VARCHAR(12) NOT NULL DEFAULT 'raktaron'" => 'SELECT statusz FROM parts LIMIT 1',
        "ALTER TABLE dismantling ADD COLUMN szin VARCHAR(60) NOT NULL DEFAULT ''" => 'SELECT szin FROM dismantling LIMIT 1',
        "ALTER TABLE dismantling ADD COLUMN foto VARCHAR(255)" => 'SELECT foto FROM dismantling LIMIT 1',
        "ALTER TABLE parts ADD COLUMN foto_donor BOOLEAN NOT NULL DEFAULT FALSE" => 'SELECT foto_donor FROM parts LIMIT 1',
        "CREATE TABLE IF NOT EXISTS tipusok (
            id          SERIAL PRIMARY KEY,
            nev         VARCHAR(120) NOT NULL UNIQUE,
            motorkod    VARCHAR(80)  NOT NULL DEFAULT '',
            jarmu       VARCHAR(20)  NOT NULL DEFAULT 'szemely' CHECK (jarmu IN ('szemely','haszon')),
            letrehozva  TIMESTAMPTZ  NOT NULL DEFAULT now()
        )" => 'SELECT nev FROM tipusok LIMIT 1',
        "CREATE TABLE IF NOT EXISTS login_attempts (
            ip           VARCHAR(45) PRIMARY KEY,
            probalkozas  INTEGER      NOT NULL DEFAULT 0,
            elso         TIMESTAMPTZ  NOT NULL DEFAULT now(),
            zarva        TIMESTAMPTZ
        )" => 'SELECT ip FROM login_attempts LIMIT 1',
    ] as $alter => $check) {
        try {
            $pdo->query($check);
        } catch (Throwable $e) {
            $pdo->exec($alter);
        }
    }

    // messages.forma CHECK kibővítése 'pentek' értékkel
    try {
        $def = (string) $pdo->query("SELECT pg_get_constraintdef(oid) FROM pg_constraint WHERE conname = 'messages_forma_check'")->fetchColumn();
        if ($def !== '' && strpos($def, 'pentek') === false) {
            $pdo->exec("ALTER TABLE messages DROP CONSTRAINT messages_forma_check, ADD CONSTRAINT messages_forma_check CHECK (forma IN ('alkatresz','kapcsolat','pentek'))");
        }
    } catch (Throwable $e) {
    }

    try {
        $cnt = (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
    } catch (Throwable $e) {
        $cnt = 0;
    }
    if ($cnt === 0) {
        $pass = getenv('ADMIN_PASSWORD') ?: 'fordbonto-admin';
        $pdo->prepare('INSERT INTO admin_users (felhasznalo, jelszo_hash) VALUES (?, ?) ON CONFLICT (felhasznalo) DO NOTHING')
            ->execute(['admin', password_hash($pass, PASSWORD_DEFAULT)]);
    }

    // Típus-regiszter első feltöltése a meglévő típusnevekből
    try {
        $ures = (int) $pdo->query('SELECT COUNT(*) FROM tipusok')->fetchColumn() === 0;
        if ($ures) {
            $pdo->exec("INSERT INTO tipusok (nev)
                SELECT DISTINCT t FROM (
                    SELECT tipus AS t FROM parts WHERE tipus <> ''
                    UNION SELECT tipus FROM dismantling WHERE tipus <> ''
                ) u ON CONFLICT (nev) DO NOTHING");
        }
    } catch (Throwable $e) {
    }
}

// pgsql booleanek 't'/'f' sztringként jönnek — 'f' is truthy lenne PHP-ben
function istrue($v): bool
{
    return $v === true || $v === 't' || $v === '1' || $v === 1;
}

// Visszafelé: PHP false ''-ként menne a pgsql-nek, ami érvénytelen boolean
function tf(bool $v): string
{
    return $v ? 't' : 'f';
}

// Típus-regiszter datalistje az űrlapokhoz (motorkód data-m attribútumban)
function tipus_datalist(PDO $pdo): string
{
    $out = '<datalist id="fordtipusok">';
    try {
        foreach ($pdo->query('SELECT nev, motorkod FROM tipusok ORDER BY nev')->fetchAll() as $t) {
            $out .= '<option value="' . e($t['nev']) . '"' . ($t['motorkod'] ? ' data-m="' . e($t['motorkod']) . '"' : '') . '></option>';
        }
    } catch (Throwable $e) {
    }
    return $out . '</datalist>';
}
