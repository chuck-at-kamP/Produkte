
# Möbelkiste Produkte

Produktdatenbank für die Möbelkiste mit Weboberfläche in Html/Php.

## Info- und Preisschilder

Über „Anzeigen“ → „Info- und Preisschild erstellen“ ein Produkt suchen und auswählen.
Anschließend lässt sich das PDF als DIN A4 oder als 80 × 160 mm großer Anhänger öffnen.
Der kleine Kreis markiert die Stelle für das Band. Zum maßstabsgetreuen Drucken
„Tatsächliche Größe“ bzw. 100 % auswählen.

Die PDF-Erstellung benötigt die bereits für Barcodes verwendete TCPDF-Installation
unter `/var/www/TCPDF-main/` und das Logo `html/logo-preisschild.jpg`. Der Artikel muss einen
gültigen EAN-13-Barcode besitzen. Sehr lange Texte müssen gegebenenfalls gekürzt
oder im größeren Format ausgegeben werden. Für einen direkten Menüeintrag kann in
der externen Frame-Konfiguration `/var/www/config/produkte/frame.php` die Adresse
`/Produkte/preisschild.php` ergänzt werden.

Für die Beschreibung wird die PHP-DOM-Erweiterung benötigt. Einfache HTML-Formatierungen
wie Absätze, Zeilenumbrüche, Fett- und Kursivschrift sowie Listen werden dargestellt.
Andere Tags werden entfernt, ihre Texte bleiben erhalten; Attribute, Bilder und
eingebettete aktive Inhalte werden nicht übernommen.

Der PDF-Test läuft mit `php tests/price_label.php`; für einen anderen TCPDF-Pfad
kann die Umgebungsvariable `TCPDF_PATH` auf die Datei `tcpdf.php` gesetzt werden.

## Kassenaustausch

Die Programme laufen nur auf der Kommandozeile. Voraussetzungen sind PHP mit PDO
MySQL und für ZIP-Dateien die PHP-ZIP-Erweiterung sowie MariaDB/MySQL mit InnoDB
für `items` und das Importprotokoll. Das PLU-Feld aus `sql/plu.sql` muss vorhanden
sein. Einmalig `sql/kasse.sql` in der Produktdatenbank ausführen. Vor dem ersten
Einsatz eine Datenbanksicherung erstellen.

Die Zugangsdaten entsprechen den Umgebungsvariablen des WooCommerce-Skripts:
`DB_HOST` (Standard `localhost`), `DB_NAME` (Standard `produkte`), `DB_USER` und
`DB_PASS`. Beispiel:

```sh
export DB_HOST=localhost DB_NAME=produkte DB_USER=BENUTZER
read -rs DB_PASS; export DB_PASS
php kasse_export.php kasse/smartTDE_DB_Export.csv kasse/artikel.csv
php kasse_import.php kasse/ArchiveFiscal.zip --dry-run
php kasse_import.php kasse/ArchiveFiscal.zip
```

Die Dateinamen sind Beispiele und müssen angepasst werden. Alternativ kann beim
Import eine bereits entpackte `journal.csv` angegeben werden.

**Export:** Die aktuelle, vollständige `smart*.csv` aus der Kasse angeben. Bereits
vergebene PLUs bleiben erhalten; Produkte ohne PLU erhalten fortlaufende Nummern
oberhalb der höchsten PLU aus Kassenexport und Datenbank, die in `items.plu`
gespeichert werden. Doppelte PLUs und erkennbare Barcode-Konflikte brechen den
Export ab. Eine bereits vergebene PLU mit leerem Barcode kann nicht automatisch
auf Identität geprüft werden: diese Zuordnung und die Aktualität des Kassenexports
vor dem Hochladen kontrollieren. Währenddessen dürfen keine anderen Programme
PLUs vergeben.

Der Export enthält alle Produkte, auch ohne Bestand. `category` wird `GROUP`,
`subcategory` wird `DEPT`, `name` wird `DESCRIPTION`, `barcode` wird `BARCODE`
und `price` wird in Cent als `PRICE_1` ausgegeben; die übrigen Preisfelder sind 0.
Die Ausgabedatei enthält nur den `#PLU`-Abschnitt und ersetzt beim Erzeugen eine
vorhandene Ausgabedatei. Wie die Kasse die Datei importiert (Ergänzen oder
Ersetzen und Behandlung neuer Gruppen/Abteilungen), ist nicht dokumentiert:
zuerst mit Sicherung und wenigen Testartikeln an der Kasse prüfen. Die Datei
enthält keine sonstigen Kassenartikel, Kunden oder Kondimente.

**Import:** `TYPE=1` mit Artikelpositionen `cType=6` reduziert `stock` um `iQnt`.
Warengruppen (`cType=7`) und Zahlungen (`cType=8`) werden nicht als Produkte
interpretiert. Ein `TYPE=4` mit `ErasedRootInfo.DescDocumento=Rechnungsstorno`
macht den zugehörigen bereits importierten Verkauf anhand seiner Beleg-UUID
rückgängig; der ursprüngliche Verkauf muss bereits importiert sein. Stimmt der
Storno nicht mit dessen Artikelmengen überein, wird der gesamte Import abgebrochen.
Andere Ereignistypen mit Positionen werden gemeldet und nicht gebucht. Insbesondere
sind Typen 3 und 10 nicht ausreichend dokumentiert: Bestände nach dem Import
kontrollieren. `sold` wird nicht verändert.

Unbekannte PLUs werden gemeldet und übersprungen; negative Bestände werden mit
Warnung zugelassen. Nicht ganzzahlige Mengen, unbekannte Positionstypen, fehlende
Belegidentitäten und doppelte Datenbank-PLUs führen zum Abbruch. Der Import ist
transaktional und protokolliert jeden Beleg dauerhaft; auch überlappende oder
erneute Archive werden nicht doppelt gebucht. Das Protokoll nicht löschen und
zusammen mit `items` sichern und wiederherstellen. Übersprungene PLUs werden
bei einem späteren erneuten Import desselben Belegs nicht nachgebucht und müssen
manuell geprüft werden. Der Testlauf rollt sämtliche Datenbankänderungen zurück.
Für produktive Importe dieselbe Datenbank und Benutzerrechte für Lesen/Schreiben
auf `items` und `kasse_journal_events` verwenden.

Die isolierten Funktionstests laufen mit `php tests/cash_register.php` und
benötigen PDO SQLite. Optional kann der Pfad zur entpackten Beispiel-`journal.csv`
oder zum Beispiel-ZIP als zusätzliches Argument angegeben werden.

