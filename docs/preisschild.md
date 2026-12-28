![Logo Produkte](../html/App_Logo.png)

# Info- und Preisschild erstellen
( [Inhalt](content.md) / Info- und Preisschild erstellen )

<table><tr>
<td><img src="../html/App_Icon.png" width="100px"></td>
<td>
Über den Menüpunkt <strong>Preisschild</strong> lässt sich für einen Artikel
ein Info- und Preisschild als PDF öffnen und ausdrucken.
</td></tr></table>

## Artikel auswählen

1. In der Produkte-Anwendung im Browser **Preisschild** öffnen.
2. Unter **Category** die Kategorie und unter **Subcategory** die
   Unterkategorie auswählen. Bei einer Änderung der Kategorie wird die Seite
   neu geladen und die Auswahl der Unterkategorien angepasst.
3. Unter **Im Bestand** den gewünschten Bereich wählen:
   - **Ja**: Artikel mit einem Bestand größer als null.
   - **Nein**: Artikel mit Bestand genau null.
   - **Alle**: alle Bestände, einschließlich negativer Bestände.
4. Auf **Suchen ...** klicken, den Artikel in der Ergebnisliste markieren und
   auf **Anzeigen** klicken.

Anschließend erscheinen unter dem Artikelnamen die Links zu den PDF-Formaten.
Die Auswahl verändert den Artikel nicht.

## PDF öffnen und drucken

Unter **PDF anzeigen** das gewünschte Format anklicken:

| Format | Verwendung |
| --- | --- |
| **DIN A4** | Großes Schild auf einer DIN-A4-Seite. |
| **Anhänger (80 × 160 mm)** | Kleines Schild zum Anhängen; der Kreis oben markiert die Stelle für das Band. |

Das PDF öffnet sich in einem neuen Browser-Tab. Im Druckdialog **Tatsächliche
Größe** beziehungsweise **100 %** wählen, damit die Maße erhalten bleiben.
Das PDF enthält Logo, Artikelname, Kurztext, Beschreibung, Preis und Barcode.

Die Schrift wird bei längeren Texten automatisch verkleinert. Passt der Text
auch dann nicht auf eine Seite, wird kein unvollständiges Schild ausgegeben:
Ein größeres Format wählen oder den Produkttext unter
[Ändern](web_artikel_verwalten.md#ändern) kürzen und das PDF erneut öffnen.

Einfache Formatierungen der Beschreibung wie Absätze, Zeilenumbrüche, Fett-
und Kursivschrift sowie Listen werden übernommen. Bilder, Attribute und aktive
Inhalte der Beschreibung erscheinen nicht auf dem Schild.

## Wenn etwas nicht funktioniert

| Meldung oder Problem | Vorgehen |
| --- | --- |
| **Bitte ein Produkt auswählen.** | Nach der Suche einen Artikel in der Liste markieren und erneut **Anzeigen** klicken. |
| **Das Produkt wurde nicht gefunden.** | Erneut suchen; möglicherweise wurde der Artikel zwischenzeitlich gelöscht. |
| **Das Produkt konnte nicht geladen werden.** | Erneut versuchen und bei anhaltendem Fehler die Anwendungsbetreuung informieren. |
| **Für dieses Produkt ist kein gültiger EAN-13-Barcode vorhanden.** oder **Die Prüfziffer des Barcodes ist ungültig.** | Barcode des Artikels prüfen lassen. |
| **Für dieses Produkt ist kein gültiger Preis vorhanden.** | Preis in den Artikeldaten prüfen und korrigieren. |
| **Der Produkttext ist für dieses Format zu lang.** | DIN A4 wählen oder den Text kürzen. |
| **Das Logo für das Preisschild ist nicht verfügbar.**, **Die PDF-Bibliothek ist nicht verfügbar.** oder eine Meldung zur PHP-DOM-Erweiterung | Die Anwendungsbetreuung informieren; eine benötigte Serverkomponente fehlt oder ist nicht verfügbar. |
| **Das PDF konnte nicht erstellt werden.** | Die Anwendungsbetreuung informieren und die Serverprotokolle prüfen lassen. |
| **Kein Artikel in der Ergebnisliste** | Kategorie, Unterkategorie und Bestandsfilter prüfen; negative Bestände erscheinen nur bei **Alle**. |
