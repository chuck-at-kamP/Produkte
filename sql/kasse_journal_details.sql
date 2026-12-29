-- Einmalig für eine bereits vorhandene Tabelle ausführen.
USE produkte;
ALTER TABLE kasse_journal_events
    ADD COLUMN price BIGINT NULL,
    ADD COLUMN line VARCHAR(64) NULL,
    ADD COLUMN date_time DATETIME NULL;
