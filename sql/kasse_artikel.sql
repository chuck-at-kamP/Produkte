-- Einmalig in der Produktdatenbank ausführen.
USE produkte;
CREATE TABLE IF NOT EXISTS kasse_artikel (
    plu INT NOT NULL PRIMARY KEY,
    original_plu TEXT NOT NULL,
    artikelgruppe TEXT NOT NULL,
    abteilung TEXT NOT NULL,
    beschreibung TEXT NOT NULL,
    langbeschreibung TEXT NOT NULL,
    notizen TEXT NOT NULL,
    preis_1 TEXT NOT NULL,
    preis_2 TEXT NOT NULL,
    preis_3 TEXT NOT NULL,
    preis_4 TEXT NOT NULL,
    preis_5 TEXT NOT NULL,
    preis_6 TEXT NOT NULL,
    bevorzugt TEXT NOT NULL,
    auf_kasse TEXT NOT NULL,
    barcode TEXT NOT NULL,
    weitere_felder LONGTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS kasse_artikel_import (
    id INT NOT NULL PRIMARY KEY,
    artikelzahl INT NOT NULL,
    importiert_am TIMESTAMP NOT NULL,
    spalten LONGTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
