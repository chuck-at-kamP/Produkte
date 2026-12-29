-- Einmalig in der Produktdatenbank ausführen. Beide Tabellen müssen InnoDB verwenden.
USE produkte;
CREATE TABLE IF NOT EXISTS kasse_journal_events (
    event_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    fingerprint CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    positions LONGTEXT NOT NULL,
    applied LONGTEXT NOT NULL,
    price BIGINT NULL,
    line VARCHAR(64) NULL,
    date_time DATETIME NULL,
    event_type TINYINT NULL,
    imported_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
