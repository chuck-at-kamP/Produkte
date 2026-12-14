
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


