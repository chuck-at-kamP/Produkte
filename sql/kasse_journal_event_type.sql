-- Einmalig für eine bereits vorhandene Tabelle ausführen.
USE produkte;
ALTER TABLE kasse_journal_events ADD COLUMN event_type TINYINT NULL;
