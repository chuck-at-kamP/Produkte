![Logo Produkte](../html/App_Logo.png)

# Artikel anzeigen, ändern und löschen
( [Inhalt](content.md) / Artikel anzeigen, ändern und löschen )

<table><tr>
<td><img src="../html/App_Icon.png" width="100px"></td>
<td>
Über die Menüpunkte <strong>Anzeigen</strong>, <strong>Ändern</strong> und
<strong>Löschen</strong> können bestehende Artikel gesucht und verwaltet
werden.
</td></tr></table>

## Artikel suchen und auswählen

Die drei Seiten verwenden dieselbe Suche:

1. Im Menü **Anzeigen**, **Ändern** oder **Löschen** öffnen.
2. Unter **Category** die Kategorie auswählen. Die Auswahl der Kategorie lädt
   die Seite neu und passt die verfügbaren Unterkategorien an.
3. Unter **Subcategory** eine Unterkategorie auswählen.
4. Unter **Im Bestand** auswählen:
   - **Ja**: Artikel mit einem Bestand größer als null.
   - **Nein**: Artikel mit Bestand genau null.
   - **Alle**: Artikel unabhängig vom Bestand, einschließlich negativer Bestände.
5. Auf **Suchen ...** klicken. In der Ergebnisliste erscheinen passende
   Artikel mit Änderungszeitpunkt, ID und Name.
6. Einen konkreten Artikel aus der Liste auswählen und auf **Anzeigen** klicken.
   Erst danach werden die Daten des ausgewählten Artikels geladen.

Die Suche berücksichtigt die gewählte Kategorie und Unterkategorie. Falls ein
Artikel nicht erscheint, die Auswahl und den Bestandsfilter prüfen; insbesondere
werden negative Bestände nur bei **Alle** angezeigt. Nach einem Seitenwechsel
oder erneutem Laden die Suche gegebenenfalls wiederholen.

## Anzeigen

Unter **Anzeigen** nach der Suche einen Artikel auswählen und auf **Anzeigen**
klicken. Die Seite zeigt seine Angaben in einer Tabelle sowie eine Darstellung
mit Bild, Kurztext, Beschreibung, Preis, Bestand und Barcode.

Das Anzeigen verändert den Artikel nicht. Falls Bild oder Barcodegrafik fehlen,
die Anwendung betreuen lassen; ein fehlendes Bild bedeutet nicht unbedingt,
dass der Artikel selbst fehlt.

## Ändern

1. Im Menü **Ändern** den Artikel suchen, auswählen und mit **Anzeigen**
   laden.
2. Die gewünschten Angaben im Formular ändern und auf **Ändern** klicken.
   Pflichtfelder sind mit `*` markiert.
3. Die angezeigten Meldungen prüfen. Den Artikel bei Bedarf erneut suchen und
   anzeigen, um die gespeicherten Werte zu kontrollieren.

Die gemeinsamen Eingaben wie Name, Beschreibung, Preis, Bestand und Bild sind
unter [Neuen Web-Artikel anlegen](web_input.md) beschrieben. Zusätzlich können
hier Einkaufspreis, verkaufte Anzahl, Geschlecht und Zustand bearbeitet werden.
Auch die Kennzeichnungen **Angebot** und **Online** sind änderbar.

Der Barcode ist nicht direkt editierbar. Werden Kategorie oder Unterkategorie
gespeichert, erzeugt die Anwendung einen Barcode neu. Eine Änderung der
Kategorie lädt das Formular automatisch neu; dabei können die Artikelauswahl
oder noch nicht gespeicherte Eingaben verloren gehen. Deshalb die Kategorie
möglichst zuerst ändern und vor dem Speichern kontrollieren, dass weiterhin der
richtige Artikel und die gewünschten Werte angezeigt werden.

Ein neues Bild nur auswählen, wenn es ersetzt werden soll. Hinweise zu
Dateinamen und möglichen Uploadfehlern stehen in der
[Anleitung zur Artikeleingabe](web_input.md#hinweise-zu-bildern). Bei einer
Kategorieänderung muss eine bereits ausgewählte Datei nach dem Neuladen erneut
ausgewählt werden.

Änderungen werden nicht unmittelbar in WooCommerce übernommen; dafür ist ein
separater Synchronisationslauf notwendig.

## Löschen

1. Im Menü **Löschen** den Artikel suchen, auswählen und mit **Anzeigen** laden.
2. Namen, ID und weitere Angaben sorgfältig prüfen.
3. Nur wenn der richtige Artikel ausgewählt ist, auf **Löschen** klicken.

**Achtung:** Im gezeigten Ablauf gibt es keine zusätzliche Bestätigungsabfrage.
Der Klick auf **Löschen** entfernt den Datensatz aus der Produktdatenbank.
Eine Funktion zum Rückgängigmachen wird auf der Seite nicht angeboten; für die
Wiederherstellung die Anwendungsbetreuung und eine geeignete Sicherung nutzen.

Die Funktion löscht nicht automatisch das lokale Bild, die Barcodegrafik oder
ein vorhandenes WooCommerce-Produkt. Ein bereits aus der Datenbank gelöschter
Artikel wird vom normalen WooCommerce-Synchronisationslauf nicht mehr gefunden
und daher nicht automatisch aus dem Shop entfernt. Die Bereinigung mit der
Anwendungsbetreuung abstimmen. Auch spätere Kassenstornos können fehlschlagen,
wenn das zugehörige Produkt bereits gelöscht wurde.

## Wenn etwas nicht funktioniert

- **Keine Suchergebnisse:** Kategorie, Unterkategorie und Bestandsfilter prüfen
  und erneut **Suchen ...** anklicken.
- **Keine Artikeldaten sichtbar:** Nach der Suche einen Artikel markieren und
  zusätzlich auf **Anzeigen** klicken.
- **Änderung oder Bild fehlt:** Angezeigte Meldungen prüfen und den Artikel
  erneut laden. Bei Upload- oder Datenbankfehlern die Anwendungsbetreuung
  informieren.
- **Änderung erscheint nicht im Shop:** Den separaten WooCommerce-
  Synchronisationslauf prüfen lassen.
