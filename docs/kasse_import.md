![Logo Produkte](../html/App_Logo.png)

# Kassenjournal importieren
( [Inhalt](content.md) / Kassenjournal importieren )

<table><tr>
<td><img src="../html/App_Icon.png" width="100px"></td>
<td>
Das Skript <code>kasse_import.php</code> übernimmt Verkäufe und Rechnungsstornos
aus einem Kassenjournal in die Produktdatenbank und aktualisiert die Bestände.
</td></tr></table>

## Voraussetzungen

- PHP auf der Kommandozeile mit PDO MySQL; für ZIP-Dateien zusätzlich die
  PHP-ZIP-Erweiterung.
- Eine erreichbare MySQL- oder MariaDB-Produktdatenbank. Die Tabellen `items`
  und `kasse_journal_events` müssen InnoDB verwenden.
- Das PLU-Feld `items.plu` muss vorhanden sein; gegebenenfalls einmalig
  `sql/plu.sql` ausführen. Einmalig `sql/kasse.sql` für das Importprotokoll
  ausführen. Bei einer **bereits vorhandenen** Tabelle stattdessen einmalig
  `sql/kasse_journal_details.sql` ausführen: `CREATE TABLE IF NOT EXISTS`
  ergänzt keine Spalten. Die SQL-Dateien wählen die Datenbank `produkte` aus;
  bei einem anderen Datenbanknamen die Anweisungen entsprechend anpassen.
- Eine aktuelle Datenbanksicherung vor dem ersten Einsatz. `items` und
  `kasse_journal_events` immer gemeinsam sichern und wiederherstellen.
- Für bestehende Installationen mit den Spalten `price`, `line` und `date_time`
  zusätzlich einmalig `sql/kasse_journal_event_type.sql` ausführen. Bei einer
  neuen Tabelle ist `event_type` bereits in `sql/kasse.sql` enthalten.

Das Skript liest die Datenbankverbindung aus Umgebungsvariablen, nicht aus
den PHP-Konfigurationsdateien der Webanwendung:

| Variable | Bedeutung |
| --- | --- |
| `DB_HOST` | Datenbankserver; Standard: `localhost` |
| `DB_NAME` | Datenbankname; Standard: `produkte` |
| `DB_USER` | Datenbankbenutzer; muss gesetzt und nicht leer sein |
| `DB_PASS` | Datenbankpasswort; muss gesetzt sein |

Der Benutzer benötigt Lese- und Schreibrechte für `items` und
`kasse_journal_events`. Für Testlauf und Import dieselbe Datenbank und
entsprechende Rechte verwenden.

## Benötigte Dateien

Das Skript benötigt `src/CashRegister.php` aus der Anwendung und als Eingabe
entweder:

- ein Kassenarchiv `ArchiveFiscal*.zip`, das **genau ein inneres ZIP** enthält.
  Darin muss die Datei `Journal/journal.csv` liegen. Das innere ZIP und die
  Journaldatei dürfen jeweils höchstens 64 MiB groß sein; oder
- die bereits entpackte `journal.csv` direkt.

Die `smartTDE_DB_Export*.csv` wird für diesen Import nicht benötigt; sie dient
dem Artikelexport mit `kasse_export.php`.

## Import über die Weboberfläche

Im Menü **Import** öffnen, ein `ArchiveFiscal*.zip` oder eine entpackte
`journal.csv` auswählen und **Import** anklicken. Die Option **Testlauf** ist
zunächst aktiviert und prüft den Import, ohne Änderungen zu speichern. Für
einen tatsächlichen Import die Datei erneut auswählen, **Testlauf** deaktivieren
und **Import** anklicken.

Anschließend erscheinen Buchungen, Warnungen und Fehler im Importprotokoll der
Seite. Bei einem Abbruch werden die Änderungen des gesamten Laufs zurückgerollt;
bis dahin angezeigte Buchungen sind dann nicht gespeichert. Das angezeigte
Protokoll ist nur für den aktuellen Seitenaufruf sichtbar, während die
verarbeiteten Belege dauerhaft in `kasse_journal_events` gespeichert werden.
Warnungen zu unbekannten PLUs beachten: Diese werden nicht nachträglich gebucht.

Die Weboberfläche nutzt die Datenbankkonfiguration der Webanwendung und benötigt
die gleichen Tabellen und Zugriffsrechte wie der Kommandozeilenimport. Der
Webserver muss die PHP-Erweiterungen PDO MySQL und für ZIP-Dateien ZIP laden.
Die hochgeladene Datei darf höchstens 64 MiB groß sein; zusätzlich gelten die
serverseitigen PHP-Grenzen `upload_max_filesize` und `post_max_size`. Die
Menükonfiguration `config/produkte/frame_web.php` muss gegebenenfalls in die
aktive externe Konfiguration übernommen werden.

## Aufruf auf der Kommandozeile

Im Anwendungsverzeichnis beispielsweise:

```sh
export DB_HOST=localhost DB_NAME=produkte DB_USER=BENUTZER
read -rs DB_PASS; export DB_PASS
php kasse_import.php kasse/ArchiveFiscal.zip --dry-run
php kasse_import.php kasse/ArchiveFiscal.zip
```

Dateinamen und Benutzer an die eigene Umgebung anpassen. Alternativ:

```sh
php kasse_import.php pfad/zur/journal.csv --dry-run
php kasse_import.php pfad/zur/journal.csv
```

`--dry-run` führt einen Testlauf durch: Die Datenbank wird einschließlich der
Schreibvorgänge geprüft, die Änderungen werden anschließend zurückgerollt.
Warnungen prüfen, bevor der Import ohne `--dry-run` gespeichert wird. Das
Skript kann nur auf der Kommandozeile ausgeführt werden.

## Felder im Journal

Die Journaldatei ist eine semikolongetrennte CSV-Datei mit Kopfzeile. Die
folgenden Spalten müssen vorhanden sein; weitere Spalten werden nicht für die
Bestandsbuchung verwendet.

| Spalte | Verwendung |
| --- | --- |
| `LINE` | Zeilen- bzw. Ereignisnummer für Ausgaben, Fehlermeldungen und Importprotokoll; bis zu 64 Ziffern |
| `DATE_TIME` | Belegzeitpunkt im Format `TT-MM-JJJJ HH:MM:SS`; wird ohne Zeitzonenumrechnung gespeichert |
| `TYPE` | Ereignistyp: `1` für Verkauf, `4` für Rechnungsstorno |
| `PAYLOAD` | JSON-Daten mit Belegidentität und Positionen |

Auch bei nicht gebuchten Ereignistypen muss `PAYLOAD` vorhanden und gültiges
JSON sein. Andere Typen werden nicht gebucht; enthalten sie Positionen, gibt
das Skript eine Warnung aus. Insbesondere die Typen `3` und `10` sind nicht
ausreichend dokumentiert; die Bestände nach dem Import kontrollieren.

### Felder in `PAYLOAD`

Die folgenden Pfade beziehen sich auf das JSON in der Spalte `PAYLOAD`:

| Feld | Verwendung |
| --- | --- |
| `Payload.Track.FinalizeS_UID` | Teil der Belegidentität; bei Verkauf und Storno erforderlich |
| `Payload.Track.FinalizeUUID` | Teil der Belegidentität; bei Verkauf und Storno erforderlich |
| `Payload.Track.ROWS` | Liste der Positionen; bei Verkauf und Storno erforderlich |
| `Payload.Track.ROWS[].cType` | Positionstyp: `6` Artikel, `7` Warengruppe, `8` Zahlung |
| `Payload.Track.ROWS[].iIDItem` | PLU einer Artikelposition; Zuordnung zu `items.plu` |
| `Payload.Track.ROWS[].iQnt` | Positive ganzzahlige Artikelmenge |
| `Payload.Track.ROWS[].lPrezzo` | Bei `cType=8` Zahlungsbetrag in Cent als Ganzzahl; mehrere Zahlungen werden addiert |
| `Payload.Track.ErasedRootInfo.DescDocumento` | Bei `TYPE=4` muss der Wert `Rechnungsstorno` sein |
| `Payload.Track.ErasedRootInfo.FinalizeUUID` | Bei `TYPE=4` erforderliche, nicht leere Stornoangabe |

Nur Positionen mit `cType=6` verändern Bestände. Warengruppen werden
übersprungen, Zahlungen nur für das Importprotokoll ausgewertet; unbekannte
Positionstypen führen zum Abbruch. Mehrere
Artikelpositionen mit derselben PLU werden je Beleg zusammengezählt. Eine PLU
muss eine positive Ganzzahl bis 2147483647 sein; Tausenderpunkte wie in `3.115`
sind zulässig.

## Datenbank und Importprotokoll

### Produktdaten in `items`

| Feld | Verwendung beim Import |
| --- | --- |
| `id` | Interne Produkt-ID; identifiziert das Produkt bei der Bestandsbuchung und im Importprotokoll |
| `plu` | Kassennummer des Produkts; verbindet `iIDItem` im Journal mit dem Produkt. Eine PLU darf in `items` nicht mehrfach vorkommen |
| `stock` | Lagerbestand; wird bei einem Verkauf vermindert und beim zugehörigen Storno wieder erhöht |
| `sold` | Anzahl verkaufter Produkte; wird vom Import **nicht** verändert |

### Importprotokoll `kasse_journal_events`

Das Skript legt für jeden neu verarbeiteten Verkauf und Rechnungsstorno einen
eigenen Eintrag an, auch wenn keine Artikelposition gebucht wurde. Das Protokoll
enthält nicht das vollständige Journal: Zum Beispiel werden einzelne
Artikelpreise und der ursprüngliche `PAYLOAD` nicht gespeichert.

| Feld | Typ | Bedeutung |
| --- | --- | --- |
| `event_key` | `CHAR(64)`, Primärschlüssel | SHA-256-Prüfwert aus Ereignistyp und Belegidentität (`FinalizeS_UID` und `FinalizeUUID`). Erkennt einen bereits verarbeiteten Verkauf oder Storno; Verkauf und Storno haben unterschiedliche Schlüssel |
| `fingerprint` | `CHAR(64)` | SHA-256-Prüfwert der zusammengefassten Artikelpositionen und bei Stornos der `ErasedRootInfo.FinalizeUUID`. Damit erkennt das Skript Änderungen an diesen Daten bei einem erneuten Import; nicht der gesamte Beleginhalt wird verglichen |
| `positions` | `LONGTEXT` | JSON-Daten mit PLU und Gesamtmenge aller Artikelpositionen des Belegs, einschließlich unbekannter PLUs. Dient unter anderem zum Vergleich von Verkauf und Storno |
| `applied` | `LONGTEXT` | JSON-Daten mit Produkt-ID und tatsächlich gebuchter Menge. Unbekannte PLUs fehlen hier. Bei einem Storno stehen hier die Mengen des Verkaufs, die wieder zum Bestand addiert wurden |
| `price` | `BIGINT`, nullable | Summe der `lPrezzo`-Werte aller Zahlungspositionen (`cType=8`) in Cent. Ohne Zahlungsposition `NULL`, bei Nullbetrag `0`. Beim Storno wird der Betrag unverändert aus dem Journal übernommen; er wird nicht automatisch negiert |
| `line` | `VARCHAR(64)`, nullable | Ursprünglicher Wert von `LINE` als Ziffernfolge |
| `date_time` | `DATETIME`, nullable | Ursprünglicher `DATE_TIME` als Datenbankdatum ohne Zeitzonenumrechnung |
| `event_type` | `TINYINT`, nullable | Ereignistyp: `1` Verkauf, `4` Rechnungsstorno; wird für den Tagesvergleich benötigt |
| `imported_at` | `TIMESTAMP` | Zeitpunkt des Einfügens, automatisch durch die Datenbank gesetzt |

Bestehende Einträge erhalten nach der Migration zunächst `NULL`. Ein erneuter
Import derselben Journale ergänzt fehlende Werte, ohne Bestände erneut zu
buchen. Bereits gespeicherte Werte bleiben bei Abweichungen erhalten und
erzeugen eine Warnung. Auch diese Ergänzungen werden im Testlauf zurückgerollt.
Für ältere Einträge ohne verfügbares Journal bleiben die Angaben `NULL`.

Beispiel für einen Verkauf mit zwei Artikelpositionen:

```text
positions: {"123":2,"456":1}
applied:   {"42":2}
```

Die PLU `123` wurde zweimal verkauft und dem Produkt mit `id=42` zugeordnet.
Die PLU `456` war unbekannt und wurde deshalb nicht gebucht. Sind keine
Positionen vorhanden beziehungsweise keine Produkte gebucht worden, kann das
jeweilige JSON-Feld `[]` enthalten. Im Testlauf werden auch die Protokolleinträge
nicht dauerhaft gespeichert.

## Verarbeitung und Hinweise

Ein Verkauf reduziert `items.stock` um die verkaufte Menge; `items.sold` wird
nicht verändert. Ein Rechnungsstorno macht die zuvor gebuchten Bestandsänderungen
des zugehörigen Verkaufs rückgängig. Der Verkauf muss bereits verarbeitet sein
und die Artikelmengen des Stornos müssen mit ihm übereinstimmen.

Das Importprotokoll verhindert eine erneute Buchung bereits verarbeiteter
Belege, auch bei überlappenden Archiven. Ein veränderter, bereits importierter
Beleg führt zum Abbruch. Das Protokoll nicht löschen: Es wird für die
Duplikaterkennung und für Stornos benötigt.

Unbekannte PLUs werden mit Warnung übersprungen. Der Beleg gilt trotzdem als
verarbeitet; die fehlenden Positionen werden bei einem erneuten Import nicht
nachgebucht und müssen manuell geprüft werden. Negative Bestände sind möglich
und werden ebenfalls gemeldet. Doppelte PLUs in der Datenbank, ungültige Mengen,
fehlende Belegidentitäten oder nicht zuordenbare Stornos brechen den Import ab.
Bei einem Fehler werden die Änderungen des gesamten Importlaufs zurückgerollt.
