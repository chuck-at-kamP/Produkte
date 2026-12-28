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
- Eine aktuelle, vollständige Artikeldatei `smartTDE_DB_Export*.csv` aus der
  Kasse sowie ein beschreibbares Ausgabeverzeichnis.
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

Der Datenbankbenutzer benötigt Lese- und Schreibrechte für `items`, da der
Export neue PLUs in der Datenbank speichert.

## Export über die Weboberfläche

Im Menü **Export** die aktuelle, vollständige `smartTDE_DB_Export*.csv` aus
der Kasse auswählen und **Export** anklicken. Das Exportprotokoll zeigt die
Anzahl der exportierten Artikel oder eine Fehlermeldung. Anschließend die
erzeugte Datei über **Artikeldatei herunterladen** als `artikel.csv` speichern.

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
php kasse_export.php kasse/smartTDE_DB_Export.csv kasse/artikel.csv
```

Die Dateinamen und den Benutzer an die eigene Umgebung anpassen. Das Skript
läuft nur auf der Kommandozeile und benötigt `src/CashRegister.php` aus der
Anwendung.

| Datei | Bedeutung |
| --- | --- |
| Erstes Argument | Aktueller, vollständiger `smartTDE`-Export der Kasse. Er wird gelesen und nicht verändert |
| Zweites Argument | Zu erzeugende Artikeldatei. Eine bereits vorhandene Ausgabedatei wird ersetzt; die Eingabedatei darf nicht als Ausgabe verwendet werden |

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
| `#PLU` | Bereits in der Kasse vergebene Artikelnummer; verhindert die Vergabe einer bereits belegten PLU |
| `BARCODE` | Wird bei gleicher PLU mit dem Datenbank-Barcode auf einen Konflikt geprüft, sofern beide Werte belegt sind |
| Übrige Spalten | Müssen in der Kopfzeile vorhanden sein, werden aber nicht in die Produktdatenbank oder Ausgabedatei übernommen |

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
bereits in der Kassendatei oder Datenbank vorhandenen PLU vergeben. Sind keine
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
Aktualität des Kassenexports vor dem Hochladen kontrollieren.

Die PLU-Vergabe erfolgt innerhalb einer Datenbanktransaktion. Erst nach deren
Abschluss wird die fertige Ausgabedatei veröffentlicht. Falls das Veröffentlichen
fehlschlägt, können neue PLUs bereits gespeichert sein; in diesem Fall den
Export erneut ausführen.

Wie die Kasse die Datei importiert (Ergänzen oder Ersetzen und Behandlung neuer
Gruppen und Abteilungen), ist nicht dokumentiert. Deshalb zunächst mit Sicherung
und wenigen Testartikeln an der Kasse prüfen. Eine Anleitung zum Rückimport der
Verkäufe steht unter [Kassenjournal importieren](kasse_import.md).
