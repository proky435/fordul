-- Demo/teszt adatok az Autó-Fordul oldalhoz.
-- Futtatás: docker compose exec -T db psql -U ford -d fordbonto < app/db/seed.sql
-- Tábla-szinten idempotens: csak akkor tölt, ha az adott tábla üres.

-- ============ ALKATRÉSZEK ============
INSERT INTO parts (kategoria, jarmu, tipus, megnevezes, ar, aktiv)
SELECT * FROM (VALUES
  -- BONTOTT · SZEMÉLYAUTÓ
  ('bontott','szemely','Mondeo MK4 2007–2014','Jobb első lökhárító (festett)', 28000, TRUE),
  ('bontott','szemely','Focus MK3 2011–2018','Bal első lámpa (xenon)', 22000, TRUE),
  ('bontott','szemely','Focus MK2 2004–2010','Külső visszapillantó tükör, bal (fűtött)', 9500, TRUE),
  ('bontott','szemely','Fiesta MK7 2008–2017','Klímakompresszor (1.25/1.4)', 32000, TRUE),
  ('bontott','szemely','Mondeo MK4','5-ös sebességváltó (2.0 TDCi)', 85000, TRUE),
  ('bontott','szemely','Kuga MK1 2008–2012','Hátsó üléssor (bőr, fekete)', 45000, TRUE),
  ('bontott','szemely','Focus MK2','Műszerfal kilométeróra-egységgel', 18000, TRUE),
  ('bontott','szemely','Fiesta MK6 2002–2008','Motorfedél (csomagtérajtó)', 20000, TRUE),
  ('bontott','szemely','S-Max 2006–2015','Jobb hátsó ajtó komplett', 30000, TRUE),
  ('bontott','szemely','C-Max 2003–2010','Szervopumpa (1.6)', 15000, TRUE),
  ('bontott','szemely','Mondeo MK4','Motorháztető (ezüst, sérülésmentes)', 35000, TRUE),
  ('bontott','szemely','Focus MK3','Generátor 1.6 TDCi (felújított)', 38000, TRUE),
  ('bontott','szemely','Focus MK3','Sárvédő, bal első (festett)', 14000, TRUE),
  ('bontott','szemely','Fiesta MK7','Sony fejegység + hangszóró-szett', 26000, TRUE),
  ('bontott','szemely','Mondeo MK5 2015–','Üléspár első, fűtött (szövet)', 68000, TRUE),
  ('bontott','szemely','Kuga MK1','Vonóhorog (levehető golyós)', 24000, TRUE),
  ('bontott','szemely','S-Max 2006–2015','Harmadik sor üléspár', 40000, TRUE),
  ('bontott','szemely','Galaxy MK2 2006–2015','Csomagtér-rolo', 12000, TRUE),
  ('bontott','szemely','Focus MK2','Központizár-vezérlő modul', 9000, TRUE),
  ('bontott','szemely','Fiesta MK7','Hátsó lökhárító PDC nélkül', 19000, TRUE),
  ('bontott','szemely','Mondeo MK4','Hátsó lökhárító (kombi)', 25000, TRUE),
  ('bontott','szemely','EcoSport 2014–2017','Hátsó ajtó (csomagtérajtó, félre)', 27000, TRUE),
  ('bontott','szemely','B-Max 2012–2017','Csúszóajtó komplett, bal', 33000, TRUE),
  ('bontott','szemely','Focus MK3','Kormánymű (elektromos szervó)', NULL, TRUE),
  ('bontott','szemely','Mondeo MK3 2000–2007','ABS-hidraulika egység', NULL, TRUE),
  -- BONTOTT · HASZONGÉPJÁRMŰ
  ('bontott','haszon','Transit Connect 2009–2013','Csúsztatható oldalajtó, jobb', 42000, TRUE),
  ('bontott','haszon','Transit MK7 2006–2013','Hátsó híd differenciállal', 120000, TRUE),
  ('bontott','haszon','Transit Connect','Motorblokk 1.8 TDCi (futott: 189e km)', 95000, TRUE),
  ('bontott','haszon','Transit MK8 2014–','Hátsó ajtópár (sárga)', 56000, TRUE),
  ('bontott','haszon','Transit Custom 2013–','Vezetőülés magasságállítós', 48000, TRUE),
  ('bontott','haszon','Ranger 2012–','Váltókártya + első difi', 150000, TRUE),
  ('bontott','haszon','Transit MK7','Rakodótér-falpanel szett', NULL, TRUE),
  ('bontott','haszon','Transit Connect','Tolatóradar-vezérlő + szennorok', 16000, FALSE),
  -- GYÁRI ÚJ
  ('gyari','szemely','Focus / Fiesta / C-Max','Eredeti Ford fékbetét-szett, első', 24900, TRUE),
  ('gyari','szemely','Univerzális Ford','Ford Castrol Magnatec 5W-30 (5 l)', 23500, TRUE),
  ('gyari','szemely','Mondeo MK4','Vezérműszíj-szett (gyári)', 39800, TRUE),
  ('gyari','szemely','Focus MK3','Olajszűrő + légszűrő szervizcsomag', 12900, TRUE),
  ('gyari','szemely','Fiesta MK7','Gyári gyújtógyertya-szett (4 db)', 16900, TRUE),
  ('gyari','szemely','Focus MK2','Kuplungszett 3 részes (gyári)', 89000, TRUE),
  ('gyari','szemely','Mondeo / S-Max','Vízpumpa + termosztát csomag', 34500, TRUE),
  ('gyari','szemely','Fiesta / Fusion','Féktárcsa-pár első + betét', 28900, TRUE),
  ('gyari','haszon','Transit MK7/MK8','Első lengéscsillapító pár (gyári)', 58900, TRUE),
  ('gyari','haszon','Transit / Connect','Gyári fékcső-készlet, hátsó', 22400, TRUE),
  -- UTÁNGYÁRTOTT
  ('utangyartott','szemely','Mondeo MK4','Hűtőrács (króm díszléccel)', 11900, TRUE),
  ('utangyartott','szemely','Focus MK2','Első lökhárító alap (festhető)', 16500, TRUE),
  ('utangyartott','szemely','Fiesta MK7','Fényszóró bal (halogén)', 14900, TRUE),
  ('utangyartott','szemely','Focus / Fiesta','Ablaktörlő lapát-szett', 6900, TRUE),
  ('utangyartott','szemely','Kuga MK1','Külső tükör jobb (elektromos)', 13900, TRUE),
  ('utangyartott','szemely','Mondeo MK5','Ködfényszóró jobb (LED)', 17800, TRUE),
  ('utangyartott','szemely','Focus MK3','Vízhűtő + klímakondenzátor', 31500, TRUE),
  ('utangyartott','szemely','Fiesta MK6','Kilincs bal első, külső', 5400, TRUE),
  ('utangyartott','haszon','Transit Connect','Hátsó lámpa bal', 9900, TRUE),
  ('utangyartott','haszon','Transit MK7','Féknyereg első, jobb', 21500, TRUE),
  ('utangyartott','haszon','Transit Custom','Tükörház + üveg, bal', 18900, FALSE)
) AS v(kategoria, jarmu, tipus, megnevezes, ar, aktiv)
WHERE NOT EXISTS (SELECT 1 FROM parts);

-- Példa OEM cikkszám / motorkód / státusz adatok (csak üres mezőket tölt)
UPDATE parts SET cikkszam='7M5M-12A650-BB', motorkod='UFBA' WHERE megnevezes='5-ös sebességváltó (2.0 TDCi)' AND cikkszam='';
UPDATE parts SET cikkszam='4M5T-13006-AP', motorkod='' WHERE megnevezes='Bal első lámpa (xenon)' AND cikkszam='';
UPDATE parts SET cikkszam='6G91-19B796-AA' WHERE megnevezes='Klímakompresszor (1.25/1.4)' AND cikkszam='';
UPDATE parts SET cikkszam='3M5T-14A664-AB', motorkod='HXDA' WHERE megnevezes='Generátor 1.6 TDCi (felújított)' AND cikkszam='';
UPDATE parts SET motorkod='HHDA/HHJB' WHERE megnevezes='Motorblokk 1.8 TDCi (futott: 189e km)' AND motorkod='';
UPDATE parts SET statusz='eladva' WHERE megnevezes='Vonóhorog (levehető golyós)';
UPDATE parts SET statusz='eladva' WHERE megnevezes='Sony fejegység + hangszóró-szett';

-- ============ ÉPPEN BONTJUK ============
INSERT INTO dismantling (tipus, evjarat, motor, megjegyzes, aktiv)
SELECT * FROM (VALUES
  ('Ford Mondeo MK4 kombi','2009','2.0 TDCi','Eleje sérült, hátulja és beltere ép', TRUE),
  ('Ford Focus MK2','2007','1.6 Ti-VCT','Motorhiba miatt került hozzánk, karosszéria szép', TRUE),
  ('Ford Fiesta MK6','2006','1.4 TDCi','Rozsdás küszöb, mechanikailag rendben', TRUE),
  ('Ford Transit Connect','2011','1.8 TDCi','Furgon, hátsó része és rakodótér ép', TRUE),
  ('Ford Kuga MK1','2010','2.0 TDCi','Oldalütközés, eleje-teteje sérült', TRUE),
  ('Ford S-Max','2008','2.0 TDCi','7 személyes, ülései kiadók', TRUE),
  ('Ford C-Max','2005','1.8 benzin','Korhoz képest szép állapot', TRUE),
  ('Ford Fusion','2004','1.4 benzin','Városi kisautó, sok ép apró elem', TRUE),
  ('Ford Mondeo MK3','2003','2.0 TDCi','Veteránkodó példány, ritka alkatrészek', TRUE),
  ('Ford Focus MK3 kombi','2013','1.6 TDCi','Motorhalál, minden karosszéria-elem ép', TRUE),
  ('Ford Fiesta MK7','2011','1.25 benzin','Frissen érkezett, csomagolás alatt', TRUE),
  ('Ford Transit Custom','2016','2.2 TDCi','Dokkolós, eleje koppant — rakodótér patika', TRUE),
  ('Ford Galaxy MK2','2009','2.0 TDCi','Családi busz, panorámatetővel', TRUE),
  ('Ford EcoSport','2015','1.0 EcoBoost','Kis garázsváró, fékek és futómű ép', TRUE),
  ('Ford B-Max','2014','1.4 TDCi','Csúszóajtós, beltér kiadó', TRUE),
  ('Ford Mondeo MK5','2016','2.0 TDCi','Ritka újabb darab, beltér szép', TRUE),
  ('Ford Ranger','2014','2.2 TDCi','Pickup, futómű és kasztnirész jó', TRUE),
  ('Ford Tourneo Connect','2015','1.6 TDCi','Személyszállító kivitel, üléssorok ép', FALSE)
) AS v(tipus, evjarat, motor, megjegyzes, aktiv)
WHERE NOT EXISTS (SELECT 1 FROM dismantling);

-- Példa szín/színkód adatok (csak üres mezőket tölt)
UPDATE dismantling SET szin='Panther Black (fekete metál)' WHERE tipus='Ford Mondeo MK4 kombi' AND szin='';
UPDATE dismantling SET szin='Moondust Silver (ezüst)' WHERE tipus='Ford Focus MK2' AND szin='';
UPDATE dismantling SET szin='Colorado Red (piros)' WHERE tipus='Ford Fiesta MK6' AND szin='';
UPDATE dismantling SET szin='Frozen White' WHERE tipus='Ford Transit Connect' AND szin='';
UPDATE dismantling SET szin='Sea Grey (szürke)' WHERE tipus='Ford Kuga MK1' AND szin='';
UPDATE dismantling SET szin='Machine Silver' WHERE tipus='Ford S-Max' AND szin='';
UPDATE dismantling SET szin='Vision (kék metál)' WHERE tipus='Ford Fiesta MK7' AND szin='';
UPDATE dismantling SET szin='Blazer Blue' WHERE tipus='Ford Ranger' AND szin='';

-- ============ POSZTOK ============
INSERT INTO posts (rovat, cim, torzs, aktiv, letrehozva)
SELECT * FROM (VALUES
  ('ingyen','Ingyen ablaktörlő kar Focus MK2-höz','Elvihető az üzletből, amíg a készlet tart. Elsőként jelentkezőké — hozd el a régit cserébe!', TRUE, now() - interval '2 days'),
  ('ingyen','Dísztárcsa-szett 15"-os, Fiesta/C-Max','Négy darabos, használt de ép dísztárcsa-szett. Személyes átvétellel.', TRUE, now() - interval '5 days'),
  ('ingyen','Díjtalan telefonos segítség','Elakadtál a szerelésben? Technikus kollégánk telefonon segít eligazodni — ez nálunk mindig ingyen van: +36 30 941 3921', TRUE, now() - interval '9 days'),
  ('ingyen','Ingyen akkumulátor-mérés','Gyenge indítás? Hozd be az autót, ingyen megmérjük az akksit — ha kell, bontott jó állásút is tudunk ajánlani.', TRUE, now() - interval '12 days'),
  ('ingyen','Csomagtér-szőnyeg Fiesta MK7','Szinte új gumiszőnyeg, az első jelentkező viheti.', TRUE, now() - interval '16 days'),
  ('ingyen','Régi Ford prospektusok és magazinok','Retro rajongóknak: díszpolcra való Ford szórólapok, ingyen elvihető.', TRUE, now() - interval '20 days'),
  ('ingyen','Ford szervizkönyv-utánigazítás tanács','Ha a szervizkönyv hiányzik vagy elveszett, telefonon segítünk, hogyan tudod pótolni — nálunk díjmentes a tanács.', TRUE, now() - interval '23 days'),
  ('ingyen','Téli gumiszett felni nélkül (Fiesta)','Használt, de még futtatható téli gumiszett, 15 col. Ingyen elvihető, cserealkatrész vásárlóknak előnyben.', TRUE, now() - interval '26 days'),
  ('hir','Friss szállítmány érkezett','Újabb EU-s bontóautók érkeztek az udvarra — nézd meg az „Éppen bontjuk" listát az Alkatrészek oldalon!', TRUE, now() - interval '4 days'),
  ('hir','Nyári klímaakció','Bontott klímakompresszorokra most kedvezményes áron vállalunk bevizsgálást és garanciát.', TRUE, now() - interval '11 days'),
  ('hir','Változott a pénteki nyitvatartás','Május 1-jétől péntekenként 8:30–14:00 között vagyunk nyitva, alkatrész-vásárlás csak telefonos egyeztetéssel.', TRUE, now() - interval '15 days'),
  ('hir','Őszi akkumulátor-ellenőrzés','Az első fagyok előtt ingyen megmérjük az akkumulátorod — ha cserére kerül, bontott példányból is tudunk adni.', TRUE, now() - interval '21 days'),
  ('hir','Kiadó a péntek délutáni pótlás (archív)','Belső megjegyzés — egy korábbi poszt piszkozata, nem jelenik meg az oldalon.', FALSE, now() - interval '30 days')
) AS v(rovat, cim, torzs, aktiv, letrehozva)
WHERE NOT EXISTS (SELECT 1 FROM posts);

-- ============ ÜZENETEK (demo beérkezés) ============
INSERT INTO messages (forma, nev, elerhetoseg, vin, tipus, uzenet, olvasott, letrehozva)
SELECT * FROM (VALUES
  ('alkatresz','Kovács István','kovacs.istvan@gmail.com','WF0UXXWPGU3A12345','Mondeo MK4','Jobb oldali első lökhárító keresek, lehetőleg ezüst színben.', FALSE, now() - interval '2 hours'),
  ('alkatresz','','+36 20 555 0134','WF0NXXGCDNL678901','Focus MK3','Xenon bal első lámpa érdekelne, mennyibe kerül?', FALSE, now() - interval '7 hours'),
  ('kapcsolat','Szabó Réka','szabo.reka88@freemail.hu','','','Szervizre szeretném bejelenteni a Ford Fiestámat, csütörtök délután jó lenne.', FALSE, now() - interval '1 day'),
  ('alkatresz','Tóth Gábor','0670/221-4498','WF0BXXGCBL2A55667','Transit Connect','Csúszóajtó görgő és kábel kellene, haszongépjárműhöz.', TRUE, now() - interval '2 days'),
  ('alkatresz','Nagy Ferenc','nagyf@citromail.hu','WF0DXXGAKDM112233','Fiesta MK7','Klímakompresszort keresek 1.25-ös motorhoz. Visszahívást kérek!', TRUE, now() - interval '3 days'),
  ('kapcsolat','Molnár Péter','molnar.peter@outlook.hu','WF0LXXLQCLJ445566','Kuga','Regisztrálni szeretnék az oldalon, az alvázszámot mellékeltem.', TRUE, now() - interval '4 days'),
  ('alkatresz','','+36 70 111 2233','','S-Max','Hátsó üléssor kellene 7 személyeshez, van-e készleten?', TRUE, now() - interval '5 days'),
  ('kapcsolat','Varga Anikó','varga.aniko@gmail.com','','','Megköszönném, ha írnátok, mikor érkezik új Focus bontós autó.', TRUE, now() - interval '6 days'),
  ('alkatresz','Horváth Zoltán','horvathz@gmail.com','WF0EXXMGBE8A99887','Mondeo MK3','Váltóhoz keresek bowdent, MK3 TDCi-hez.', TRUE, now() - interval '8 days'),
  ('alkatresz','Farkas Tamás','+36 30 777 8899','WF0CXXGCCP9C44123','Focus MK3','Motorháztető és bal első sárvédő kellene, színtől függetlenül. Budapesten tudnék érte menni.', TRUE, now() - interval '9 days'),
  ('kapcsolat','Kiss Andrea','kiss.andrea@gmail.com','','','A pénteki nyitvatartással kapcsolatban kérdeznék — telefonon egyeztetés után biztosan nyitva vagytok?', TRUE, now() - interval '11 days'),
  ('alkatresz','Balogh Péter','baloghpeter@t-online.hu','WF0HXXWPBHMF76543','Fiesta MK7','Hátsó csomagtérajtó komplett, spoilerrel együtt. Létezik?', TRUE, now() - interval '12 days'),
  ('alkatresz','','+36 96 444 1122','','Ranger','Pickup futómű alkatrészei érdekelnek — lengőkar, stabilizátor. Ha van, hívjatok!', TRUE, now() - interval '14 days'),
  ('kapcsolat','Török Eszter','torok.eszter@icloud.com','','','Szeretném megköszönni a tegnapi telefonos segítséget — sikerült a csere!', TRUE, now() - interval '15 days'),
  ('pentek','Lakatos Dávid','+36 30 245 6677','','10:00 körül','Focus MK3 generátor (1.6 TDCi) átvétele pénteken.', FALSE, now() - interval '5 hours'),
  ('pentek','Bíró Norbert','biro.norbert@gmail.com','','13:30 körül','Fiesta MK7 hátsó lökhárító — délutánra jönnék érte, még jó?', TRUE, now() - interval '2 days')
) AS v(forma, nev, elerhetoseg, vin, tipus, uzenet, olvasott, letrehozva)
WHERE NOT EXISTS (SELECT 1 FROM messages);

-- ============ TÍPUS-REGISZTER ============
-- Kanonikus modellek + motorkódok (a bootstrap a meglévő tipus-értékeket
-- is betölti, ez a lista az alap-regisztert egészíti ki)
INSERT INTO tipusok (nev, motorkod, jarmu) VALUES
  ('Focus MK1 1998–2004', 'FYDA', 'szemely'),
  ('Focus MK2 2004–2010', 'HXDA', 'szemely'),
  ('Focus MK3 2011–2018', 'T1DA / UFDB', 'szemely'),
  ('Focus MK4 2018–', 'ZTDG', 'szemely'),
  ('Mondeo MK3 2000–2007', 'HJBA', 'szemely'),
  ('Mondeo MK4 2007–2014', 'UFBA / QXBA', 'szemely'),
  ('Mondeo MK5 2015–', 'T8CA', 'szemely'),
  ('Fiesta MK6 2002–2008', 'F6JA', 'szemely'),
  ('Fiesta MK7 2008–2017', 'SNJA / UGJA', 'szemely'),
  ('Ka MK1 1996–2008', 'J4D', 'szemely'),
  ('C-Max 2003–2010', 'G8DA', 'szemely'),
  ('Kuga MK1 2008–2012', 'G6DG', 'szemely'),
  ('Kuga MK2 2013–2019', 'T7MA', 'szemely'),
  ('S-Max 2006–2015', 'QXBA', 'szemely'),
  ('Galaxy MK2 2006–2015', 'QXBA', 'szemely'),
  ('EcoSport 2014–2017', 'YYJB', 'szemely'),
  ('B-Max 2012–2017', 'SPJD', 'szemely'),
  ('Fusion 2002–2012', 'FUJA', 'szemely'),
  ('Transit Connect', '', 'haszon'),
  ('Transit MK7 2006–2013', '', 'haszon'),
  ('Transit Custom 2013–', '', 'haszon'),
  ('Ranger 2012–', '', 'haszon'),
  ('Tourneo Connect 2014–', '', 'haszon'),
  ('Scorpio 1994–1998', '', 'szemely'),
  ('Sierra 1982–1993', '', 'szemely'),
  ('Escort MK5/MK6 1990–2002', '', 'szemely'),
  ('Puma 1997–2002', 'MHA/MHB', 'szemely'),
  ('Fiesta Courier', 'F6JA', 'haszon')
ON CONFLICT (nev) DO NOTHING;

-- Régi weboldal termékkörei (motorolaj, fagyálló, felnik)
INSERT INTO parts (kategoria, jarmu, tipus, megnevezes, ar, statusz, aktiv)
SELECT * FROM (VALUES
  ('gyari',   'szemely', 'Univerzális Ford', 'Ford Formula F 5W-30 motorolaj (5 l)', 14900, 'raktaron', TRUE),
  ('gyari',   'szemely', 'Univerzális Ford', 'Ford fagyálló hűtőfolyadék koncentrátum (5 l)', 9900, 'raktaron', TRUE),
  ('gyari',   'haszon',  'Transit MK7/MK8',  'Ford motorolaj 10W-40 Transithez (5 l)', 12900, 'raktaron', TRUE),
  ('bontott', 'szemely', 'Univerzális Ford', 'Ford alufelni-szett (4 db, több méret)', 45000, 'raktaron', TRUE),
  ('bontott', 'szemely', 'Univerzális Ford', 'Ford acélfelni (15"/16")', 6000, 'raktaron', TRUE),
  ('bontott', 'szemely', 'Univerzális Ford', 'Ford felni-dísztárcsa', 2500, 'raktaron', TRUE)
) AS v(kategoria, jarmu, tipus, megnevezes, ar, statusz, aktiv)
WHERE NOT EXISTS (SELECT 1 FROM parts WHERE megnevezes = v.megnevezes);
