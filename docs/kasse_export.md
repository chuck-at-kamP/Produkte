![Logo Produkte](../html/App_Logo.png)

# Artikel für die Kasse exportieren
( [Inhalt](content.md) / Artikel für die Kasse exportieren )

<table><tr>
<td><img src="../html/App_Icon.png" width="100px"></td>
<td>
Das Skript <code>kasse_export.php</code> erstellt aus der Produktdatenbank eine
Artikeldatei für die Kasse. Produkten ohne PLU weist es dabei eine Nummer zu.
</td></tr></table>

## Voraussetzungen

- PHP auf der Kommandozeile mit PDO MySQL und eine erreichbare MySQL- oder
  MariaDB-Produktdatenbank.
- Die Tabelle `items` muss InnoDB verwenden und das Feld `plu` besitzen.
  Falls das Feld fehlt, einmalig `sql/plu.sql` ausführen. Die Datei wählt die
  Datenbank `produkte` aus; bei einem anderen Datenbanknamen die Anweisungen
  entsprechend anpassen.
- Einmalig `sql/kasse_artikel.sql` in der Produktdatenbank ausführen; bei
  anderem Datenbanknamen `USE produkte` entsprechend anpassen. Die Tabellen
  `kasse_artikel` und `kasse_artikel_import` müssen InnoDB verwenden.
- Vor dem ersten Export eine vollständige `smartTDE_DB_Export*.csv` aus der
  Kasse importieren sowie ein beschreibbares Ausgabeverzeichnis bereitstellen.
- Vor dem ersten Einsatz eine Sicherung der Produktdatenbank und der
  Kassendaten erstellen.

Das Skript verwendet nicht die PHP-Konfigurationsdateien der Webanwendung,
sondern folgende Umgebungsvariablen:

| Variable | Bedeutung |
| --- | --- |
| `DB_HOST` | Datenbankserver; Standard: `localhost` |
| `DB_NAME` | Datenbankname; Standard: `produkte` |
| `DB_USER` | Datenbankbenutzer; muss gesetzt und nicht leer sein |
| `DB_PASS` | Datenbankpasswort; muss gesetzt sein |

Der Datenbankbenutzer benötigt Lese- und Schreibrechte für `items`,
`kasse_artikel` und `kasse_artikel_import`.

## Export über die Weboberfläche

Im Menü **Export** zunächst die vollständige `smartTDE_DB_Export*.csv`
auswählen und **Kassenartikel importieren** anklicken. Jeder erfolgreiche
Import ersetzt den bisherigen Kassenartikelbestand vollständig; ein
fehlgeschlagener Import lässt ihn unverändert. Importdatum und Artikelzahl
werden angezeigt.

Danach kann **Export** unabhängig und wiederholt ohne Dateiauswahl ausgeführt
werden. Das Exportprotokoll zeigt die Anzahl der exportierten Artikel oder
eine Fehlermeldung. Die erzeugte Datei über **Artikeldatei herunterladen** als
`artikel.csv` speichern.

Die Kassendatei erneut importieren, sobald sich die Kassenartikel ändern. Ein
veralteter Stand kann unbemerkte PLU-Doppelbelegungen verursachen; die Anwendung
kann die Aktualität nicht automatisch feststellen. Der Import aktualisiert
keine PLUs in `items`; der Export berücksichtigt sowohl den Kassenstand als
auch die bereits in `items` gespeicherten PLUs.

**Achtung:** Der Export vergibt fehlende PLUs und speichert sie dauerhaft in
der Datenbank. Es gibt keinen Testlauf. Auch wenn die Bereitstellung des
Downloads fehlschlägt, können PLUs bereits gespeichert sein; den Export dann
erneut ausführen. Die Download-Datei steht nur in der aktuellen Sitzung und bis
zum nächsten Export zur Verfügung.

Die Weboberfläche verwendet die Datenbankkonfiguration der Webanwendung und
benötigt PHP mit PDO MySQL sowie Schreibrechte für `items` und das temporäre
Verzeichnis. Die Eingabedatei darf höchstens 64 MiB groß sein; zusätzlich gelten
die PHP-Grenzen `upload_max_filesize` und `post_max_size`. Die Menüänderung in
`config/produkte/frame_web.php` muss gegebenenfalls in die aktive externe
Konfiguration übernommen werden.

## Aufruf und Dateien auf der Kommandozeile

Im Anwendungsverzeichnis beispielsweise:

```sh
export DB_HOST=localhost DB_NAME=produkte DB_USER=BENUTZER
read -rs DB_PASS; export DB_PASS
php kasse_artikel_import.php kasse/smartTDE_DB_Export.csv
php kasse_export.php kasse/artikel.csv
```

Die Dateinamen und den Benutzer an die eigene Umgebung anpassen. Das Skript
läuft nur auf der Kommandozeile und benötigt `src/CashRegister.php` aus der
Anwendung.

| Datei | Bedeutung |
| --- | --- |
| Importargument | Aktueller, vollständiger `smartTDE`-Export der Kasse. Er wird gelesen und nicht verändert |
| Exportargument | Zu erzeugende Artikeldatei. Eine bereits vorhandene Ausgabedatei wird ersetzt |

Der Export nimmt keine smart-Datei mehr als Argument entgegen. Die beiden
Aufrufe deshalb gegebenenfalls in bestehenden Automationen anpassen.

**Achtung:** Der Export ist kein Testlauf: Fehlende PLUs werden dauerhaft in
`items` gespeichert. Es gibt keine `--dry-run`-Option.

## Eingabedatei der Kasse

Die Eingabe ist eine semikolongetrennte CSV-Datei. Sie muss einen `#PLU`-Abschnitt
mit mindestens den folgenden 15 Spalten in genau dieser Reihenfolge enthalten:

```text
#PLU;GROUP;DEPT;DESCRIPTION;LONG_DESCRIPTION;KP_PLU_NOTES;PRICE_1;PRICE_2;PRICE_3;PRICE_4;PRICE_5;PRICE_6;PREFERED;ON_TDE;BARCODE
```

| Feld | Verwendung beim Einlesen |
| --- | --- |
| `#PLU` | Originalwert und normalisierte PLU werden gespeichert; die PLU verhindert die Vergabe einer bereits belegten Nummer |
| `BARCODE` | Wird gespeichert und bei gleicher PLU mit dem Produkt-Barcode auf einen Konflikt geprüft, sofern beide Werte belegt sind |
| Übrige Spalten | Alle Artikelwerte werden in `kasse_artikel` gespeichert, aber nicht in die aus `items` erzeugte Ausgabedatei übernommen |

Zusätzliche Felder hinter `BARCODE` werden als JSON in `weitere_felder`
gespeichert; die vollständige CSV-Kopfzeile steht als JSON in
`kasse_artikel_import.spalten`. Weitere Abschnitte wie Kunden und Kondimente
werden nicht importiert.

Die Spalten in `kasse_artikel` enthalten die ursprünglichen Textwerte:
`original_plu`, `artikelgruppe`, `abteilung`, `beschreibung`,
`langbeschreibung`, `notizen`, `preis_1` bis `preis_6`, `bevorzugt`,
`auf_kasse` und `barcode` entsprechen der Reihenfolge der Eingabefelder.
`plu` enthält zusätzlich die normalisierte Nummer als Primärschlüssel.
`kasse_artikel_import` speichert Artikelzahl und Zeitpunkt des letzten Imports.

Der `#PLU`-Abschnitt endet beim nächsten Abschnitt, dessen erste Spalte mit
`#` beginnt. Ungültige oder doppelte PLUs und unvollständige Artikelzeilen
führen zum Abbruch. Eine PLU muss eine positive Ganzzahl bis 2147483647 sein;
Tausenderpunkte wie in `3.115` sind zulässig.

## Datenbankfelder

Der Export liest alle Produkte aus `items`, auch Produkte ohne Bestand.
Bestände werden nicht in die Artikeldatei übernommen.

| Feld in `items` | Verwendung |
| --- | --- |
| `id` | Interne Produkt-ID; bestimmt die Reihenfolge der Ausgabe und identifiziert Produkte beim Speichern neuer PLUs |
| `plu` | Artikelnummer für die Kasse. Vorhandene PLUs bleiben erhalten; bei `NULL` wird eine neue PLU vergeben und gespeichert |
| `name` | Artikelbezeichnung für `DESCRIPTION` |
| `category` | Produktkategorie für `GROUP` |
| `subcategory` | Unterkategorie für `DEPT` |
| `price` | Preis für `PRICE_1`; wird in Cent umgerechnet |
| `barcode` | Barcode für `BARCODE` und Prüfung auf erkennbare Konflikte mit der Kassendatei |

Neue PLUs werden in der Reihenfolge der Produkt-IDs oberhalb der höchsten
im importierten Kassenbestand oder in `items` vorhandenen PLU vergeben. Sind keine
PLUs vorhanden, beginnt die Vergabe bei `1`. Während des Exports dürfen keine
anderen Programme PLUs vergeben.

## Felder der Ausgabedatei

Die erzeugte Datei ist eine semikolongetrennte CSV-Datei mit `#PLU`-Kopfzeile
und einer Zeile pro Produkt. Sie enthält nur den Artikelabschnitt und keine
sonstigen Kassenartikel, Kunden oder Kondimente.

| Ausgabefeld | Inhalt |
| --- | --- |
| `#PLU` | `items.plu` |
| `GROUP` | `items.category` |
| `DEPT` | `items.subcategory` |
| `DESCRIPTION` | `items.name` |
| `LONG_DESCRIPTION`, `KP_PLU_NOTES` | Leer |
| `PRICE_1` | `items.price` in Cent, z. B. `12.30` wird zu `1230` |
| `PRICE_2` bis `PRICE_6` | Jeweils `0` |
| `PREFERED` | `0` |
| `ON_TDE` | `1` |
| `BARCODE` | `items.barcode` |

Nach `BARCODE` wird ein weiteres leeres Feld ausgegeben. Preise müssen
nichtnegative Zahlen mit höchstens zwei Nachkommastellen und gegebenenfalls
einem Punkt als Dezimaltrennzeichen sein.

## Verarbeitung und Hinweise

Der Export bricht bei doppelten PLUs in Kasse oder Datenbank und bei erkennbaren
Barcode-Konflikten ab. Ist bei gleicher PLU ein Barcode leer, lässt sich die
Identität nicht automatisch prüfen. Deshalb diese Zuordnungen und die
Aktualität des importierten Kassenstands vor dem Export kontrollieren.

Der Import ersetzt die Kassenartikeltabelle und ihren Importnachweis in einer
Transaktion. Auch ein leerer gültiger Artikelabschnitt gilt als importierter
Stand. Der Export ohne vorherigen Import oder mit unvollständigem gespeicherten
Stand wird abgelehnt. Import und Export verwenden dieselbe Kassensperre.

Die PLU-Vergabe erfolgt innerhalb einer Datenbanktransaktion. Erst nach deren
Abschluss wird die fertige Ausgabedatei veröffentlicht. Falls das Veröffentlichen
fehlschlägt, können neue PLUs bereits gespeichert sein; in diesem Fall den
Export erneut ausführen.

Wie die Kasse die Datei importiert (Ergänzen oder Ersetzen und Behandlung neuer
Gruppen und Abteilungen), ist nicht dokumentiert. Deshalb zunächst mit Sicherung
und wenigen Testartikeln an der Kasse prüfen. Eine Anleitung zum Rückimport der
Verkäufe steht unter [Kassenjournal importieren](kasse_import.md).
