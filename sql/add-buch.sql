
USE produkte;
ALTER TABLE items MODIFY COLUMN category 
ENUM('Kleidung','Kinder','Wohnen','Schlafen','Haushalt','Kleinmöbel','Küche + Bad','Bücher');

