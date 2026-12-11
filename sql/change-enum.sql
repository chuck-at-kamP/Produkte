
-- enum('Kleidung','Kinder','Wohnen','Schlafen','Haushalt','Kleinmöbel','Elektro')

USE produkte;

-- Kategorie "Küche + Bad" hinzufügen.
ALTER TABLE items MODIFY COLUMN category 
ENUM('Kleidung','Kinder','Wohnen','Schlafen','Haushalt','Kleinmöbel','Elektro','Küche + Bad');

-- Kategorie in items ändern
UPDATE items SET category = 'Küche + Bad' WHERE category = 'Elektro';

-- Neue Enums setzen
ALTER TABLE items MODIFY COLUMN category 
ENUM('Kleidung','Kinder','Wohnen','Schlafen','Haushalt','Kleinmöbel','Küche + Bad');

