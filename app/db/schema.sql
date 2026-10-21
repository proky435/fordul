CREATE TABLE IF NOT EXISTS admin_users (
    id            SERIAL PRIMARY KEY,
    felhasznalo   VARCHAR(60) NOT NULL UNIQUE,
    jelszo_hash   TEXT        NOT NULL
);

CREATE TABLE IF NOT EXISTS parts (
    id          SERIAL PRIMARY KEY,
    kategoria   VARCHAR(20)  NOT NULL CHECK (kategoria IN ('bontott','gyari','utangyartott')),
    jarmu       VARCHAR(20)  NOT NULL CHECK (jarmu IN ('szemely','haszon')),
    tipus       VARCHAR(120) NOT NULL DEFAULT '',
    megnevezes  VARCHAR(200) NOT NULL,
    cikkszam    VARCHAR(60)  NOT NULL DEFAULT '',
    motorkod    VARCHAR(40)  NOT NULL DEFAULT '',
    statusz     VARCHAR(12)  NOT NULL DEFAULT 'raktaron' CHECK (statusz IN ('raktaron','eladva')),
    ar          INTEGER,
    foto        VARCHAR(255),
    foto_donor  BOOLEAN      NOT NULL DEFAULT FALSE,
    fotok       TEXT         NOT NULL DEFAULT '',
    aktiv       BOOLEAN      NOT NULL DEFAULT TRUE,
    letrehozva  TIMESTAMPTZ  NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS dismantling (
    id          SERIAL PRIMARY KEY,
    tipus       VARCHAR(120) NOT NULL,
    evjarat     VARCHAR(10)  NOT NULL DEFAULT '',
    motor       VARCHAR(80)  NOT NULL DEFAULT '',
    szin        VARCHAR(60)  NOT NULL DEFAULT '',
    megjegyzes  TEXT         NOT NULL DEFAULT '',
    foto        VARCHAR(255),
    aktiv       BOOLEAN      NOT NULL DEFAULT TRUE,
    letrehozva  TIMESTAMPTZ  NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS messages (
    id          SERIAL PRIMARY KEY,
    forma       VARCHAR(20)  NOT NULL DEFAULT 'kapcsolat' CHECK (forma IN ('alkatresz','kapcsolat','pentek')),
    nev         VARCHAR(120) NOT NULL DEFAULT '',
    elerhetoseg VARCHAR(160) NOT NULL DEFAULT '',
    vin         VARCHAR(30)  NOT NULL DEFAULT '',
    tipus       VARCHAR(120) NOT NULL DEFAULT '',
    uzenet      TEXT         NOT NULL DEFAULT '',
    olvasott    BOOLEAN      NOT NULL DEFAULT FALSE,
    letrehozva  TIMESTAMPTZ  NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS tipusok (
    id          SERIAL PRIMARY KEY,
    nev         VARCHAR(120) NOT NULL UNIQUE,
    motorkod    VARCHAR(80)  NOT NULL DEFAULT '',
    jarmu       VARCHAR(20)  NOT NULL DEFAULT 'szemely' CHECK (jarmu IN ('szemely','haszon')),
    letrehozva  TIMESTAMPTZ  NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS login_attempts (
    ip           VARCHAR(45) PRIMARY KEY,
    probalkozas  INTEGER      NOT NULL DEFAULT 0,
    elso         TIMESTAMPTZ  NOT NULL DEFAULT now(),
    zarva        TIMESTAMPTZ
);

CREATE TABLE IF NOT EXISTS posts (
    id          SERIAL PRIMARY KEY,
    rovat       VARCHAR(20)  NOT NULL CHECK (rovat IN ('ingyen','hir')),
    cim         VARCHAR(200) NOT NULL,
    torzs       TEXT         NOT NULL DEFAULT '',
    fooldalon   BOOLEAN      NOT NULL DEFAULT FALSE,
    aktiv       BOOLEAN      NOT NULL DEFAULT TRUE,
    letrehozva  TIMESTAMPTZ  NOT NULL DEFAULT now()
);
