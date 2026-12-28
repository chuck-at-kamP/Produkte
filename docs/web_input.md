![Logo Produkte](../html/App_Logo.png)

# Neuen Web-Artikel anlegen
( [Inhalt](content.md) / Neuen Web-Artikel anlegen )

<table><tr>
<td><img src="../html/App_Icon.png" width="100px"></td>
<td>
Mit <code>web_input.php</code> wird über die Weboberfläche ein neuer Artikel
in der Produktdatenbank angelegt. Die Eingaben bilden die Produktdaten für
die Website.
</td></tr></table>

## Seite öffnen

In der Produkte-Anwendung im Menü **Neu** auswählen. Das Formular wird im
Browser ausgefüllt; `web_input.php` ist keine Kommandozeilen-Anwendung.

## Artikel eingeben

Mit `*` markierte Felder sind im Formular Pflichtfelder.

| Feld | Bedeutung und Hinweise |
| --- | --- |
| **Kategorie** * | Hauptkategorie des Artikels. Die verfügbaren Werte kommen aus der Datenbank. Nach einer Änderung wird das Formular mit den passenden Unterkategorien aus der Anwendungskonfiguration neu geladen. |
| **Unterkategorie** * | Unterteilung innerhalb der gewählten Kategorie. Eine passende Unterkategorie auswählen. |
| **Angebot** | Kennzeichnet den Artikel als Angebot. Bei einem neuen Artikel ist diese Option standardmäßig deaktiviert. |
| **Online** | Gibt an, ob der Artikel online geführt werden soll. Bei einem neuen Artikel ist diese Option standardmäßig aktiviert. |
| **Name** * | Artikelname, zum Beispiel „Jeanshose, blau“. |
| **Kurztext** * | Kurze Zusatzinformation, zum Beispiel Größe oder Zustand. |
| **Beschreibung (HTML)** * | Ausführlichere Beschreibung. Das Feld ist für HTML-Inhalt vorgesehen. |
| **Bild** * | Bilddatei vom eigenen Gerät auswählen. Für neue Artikel ist die Auswahl erforderlich. |
| **Preis (€)** * | Verkaufspreis in Euro; das Formular zeigt zum Beispiel `10,20` als Eingabeformat. |
| **Bestand** * | Anzahl der aktuell verfügbaren Stücke. Als ganze Stückzahl eingeben. |
| **Barcode** | **Generieren** auswählen oder **Bestehenden EAN-13 scannen** wählen und den 13-stelligen Barcode eingeben. |

## Speichern und Ergebnis

Auf **Sichern** klicken. Der Artikel wird in `items` angelegt. Bei
**Generieren** erzeugt die Anwendung einen EAN-13 aus Präfix `20`,
zweistelliger Kategorie und Unterkategorie, sechsstelliger Artikel-ID und
Prüfziffer. Die interne Artikel-ID darf dafür höchstens 999999 sein. Die
Nummern für Kategorien und Unterkategorien stammen aus der Konfiguration.
Der Präfixbereich `20` bis `29` ist für interne Anwendungen vorgesehen und
stellt keine weltweit eindeutige Produktkennung sicher.

Bei **Bestehenden EAN-13 scannen** den vollständigen 13-stelligen Code
einschließlich Prüfziffer scannen oder eintippen. Ungültige oder bereits
vergebene Barcodes werden abgelehnt. Die Barcodegrafik wird mit dem Artikel
angelegt. Spätere Kategorieänderungen lassen einen gespeicherten Barcode
unverändert, auch bei älteren Artikeln.

Nach dem Speichern die angezeigte Erfolgsmeldung prüfen. Der Webartikel wird
erst durch einen separaten Synchronisationslauf in WooCommerce veröffentlicht;
das Anlegen in diesem Formular überträgt ihn nicht unmittelbar in den Shop.

Das Formular kann nach dem Speichern erneut zum Anlegen eines Artikels verwendet
werden. Die Browser-Aktualisieren-Funktion nach dem Absenden möglichst nicht
verwenden, da sie den Speichervorgang erneut absenden und einen weiteren Artikel
anlegen kann.

## Hinweise zu Bildern

Das ausgewählte Bild wird im Serververzeichnis
`/var/www/html/Produkte/uploads/` abgelegt und unter seinem Dateinamen mit dem
Artikel verknüpft. Einen eindeutigen Dateinamen verwenden: Bei gleichem Namen
kann eine bereits vorhandene Bilddatei ersetzt werden.

Die Kategorie möglichst vor der Bilddatei auswählen. Bei einem erneuten Laden
des Formulars nach einer Kategorieänderung muss die Bilddatei vor dem Speichern
erneut ausgewählt werden.

Die Anwendung prüft den Bildtyp und die Dateigröße im Upload-Code derzeit
nicht selbst; zusätzliche Begrenzungen des Webservers können dennoch gelten.
Der Datenbankeintrag wird vor dem Verschieben der Bilddatei gespeichert. Wenn
der Upload fehlschlägt, kann der Artikel daher bereits angelegt sein, obwohl
das Bild fehlt. In diesem Fall den Artikel nicht nochmals anlegen, sondern
zuerst prüfen lassen, ob die Bilddatei im Upload-Verzeichnis vorhanden ist.

## Wenn etwas nicht funktioniert

- **Unterkategorie fehlt:** Zuerst eine Kategorie auswählen. Die Auswahl der
  Unterkategorien hängt von der gewählten Kategorie ab.
- **Speichern meldet einen Fehler:** Pflichtfelder und Eingabeformat prüfen.
  Bei Datenbank- oder Barcodefehlern die angezeigte Meldung an die
  Anwendungsbetreuung weitergeben.
- **Artikel ist angelegt, aber ohne Bild:** Upload-Verzeichnis und Dateirechte
  prüfen lassen. Den Artikel nicht erneut anlegen, da der Datenbankeintrag
  bereits bestehen kann.
- **Artikel erscheint nicht im Online-Shop:** Den separaten WooCommerce-
  Synchronisationslauf prüfen lassen. Der Artikel muss dafür online geschaltet
  sein und einen Bestand größer null haben.
