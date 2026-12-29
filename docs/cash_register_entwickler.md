![Logo Produkte](../html/App_Logo.png)

# Entwicklerdokumentation: `CashRegister.php`
( [Inhalt](content.md) / Entwicklerdokumentation: `CashRegister.php` )

<table><tr>
<td><img src="../html/App_Icon.png" width="100px"></td>
<td>
<code>src/CashRegister.php</code> enthält gemeinsam genutzte Funktionen für den
CSV-Austausch mit der Kasse, die PLU-Verarbeitung und die Verbuchung von
Journalereignissen in der Produktdatenbank.
</td></tr></table>

## Überblick

Die Datei wird von `kasse_export.php`, `kasse_artikel_import.php`,
`kasse_export_gui.php`, `kasse_import.php` und `kasse_import_gui.php`
eingebunden. Sie enthält keine eigene CLI-Einstiegs-
oder Weblogik. Die Export- und Importprogramme prüfen den Aufruf, verwenden
`cashDb()` und `cashLock()` und rufen danach `cashExport()` beziehungsweise
`cashJournalStream()`, `cashReadJournal()` und `cashImport()` auf.

Import und Export verwenden PDO für MySQL/MariaDB. `cashDb()` aktiviert
Ausnahmebehandlung und native Prepared Statements. Export und Import benötigen
InnoDB-Tabellen. Der Advisory Lock `produkte_kasse` serialisiert die
Export-/Importprogramme untereinander; `cashLock()` gibt ihn nicht explizit
frei, sondern er wird mit dem Ende der Datenbankverbindung freigegeben.

## Funktionen

### Datenbank und PLUs

| Funktion | Verhalten |
| --- | --- |
| `cashDb(?array $config = null): PDO` | Liest ohne Argument `DB_USER` und `DB_PASS` sowie optional `DB_HOST` (Standard `localhost`) und `DB_NAME` (Standard `produkte`) aus der Umgebung. Alternativ wird die Web-Datenbankkonfiguration mit `dbhost`, `dbname`, `dbuser` und `dbpass` übergeben. Verbindet sich mit MySQL/MariaDB über `utf8mb4`, aktiviert PDO-Ausnahmen und schaltet `STRICT_ALL_TABLES` für die Sitzung ein. |
| `cashLock(PDO $db, array $tables): void` | Fordert mit einer Wartezeit von zehn Sekunden den gemeinsamen MySQL-Advisory-Lock `produkte_kasse` an und prüft danach für jeden Tabellennamen, dass die Tabelle in der aktuellen Datenbank existiert und InnoDB verwendet. |
| `cashPlu($value): int` | Normalisiert eine positive PLU zu einer Ganzzahl. Akzeptiert Ziffern ohne Trennzeichen oder gruppierte Tausender mit Punkten, zum Beispiel `3115` oder `3.115`; der Höchstwert ist 2147483647. |
| `cashPriceCents($price): string` | Prüft einen nichtnegativen Dezimalpreis mit null bis zwei Nachkommastellen und gibt ihn als Cent-Ziffernfolge zurück, zum Beispiel `12.3` → `1230`, `0.99` → `99`, `0` → `0`. |

### Kassen-Artikeldatei

| Funktion | Verhalten |
| --- | --- |
| `cashReadSmart(string $path): array` | Liest den `#PLU`-Abschnitt, validiert Kopfzeile, Zeilenlänge und PLUs und gibt `header` sowie eine Map `articles` von normalisierter PLU auf vollständige CSV-Zeile zurück. Andere Abschnitte werden nicht gelesen. |
| `cashImportArticles(PDO $db, string $path): int` | Prüft die Kassen-CSV und ersetzt `kasse_artikel` und den Importnachweis in `kasse_artikel_import` atomar. Speichert alle 15 Artikelfelder, Zusatzfelder und Kopfzeile und gibt die Artikelzahl zurück. |
| `cashExport(PDO $db, string $output): int` | Liest den importierten Kassenbestand und alle Produkte aus `items`, erkennt doppelte Produkt-PLUs und Barcode-Konflikte, vergibt fehlende PLUs und schreibt die Artikel-CSV. Ohne Importnachweis oder bei abweichender Artikelzahl wird abgebrochen. Die neuen PLUs werden in `items.plu` gespeichert. Die Transaktion wird vor dem Veröffentlichen der temporären Datei festgeschrieben. |

Die aufrufenden Programme müssen vor Artikelimport und Export `cashLock()`
verwenden. Der Import prüft beide neuen Tabellen, der Export zusätzlich
`items`. `sql/kasse_artikel.sql` legt die benötigten InnoDB-Tabellen an.

### Journal und Import

| Funktion | Verhalten |
| --- | --- |
| `cashJournalStream(string $path, ?string $format = null)` | Gibt einen lesbaren Stream zurück. Das optionale Format `zip` erlaubt das Lesen einer ZIP-Uploaddatei ohne entsprechende Endung am temporären Pfad. Ohne Format entscheidet die Dateiendung. Bei ZIP wird `Journal/journal.csv` aus einem äußeren ZIP mit genau einem inneren ZIP gelesen. Der Aufrufer muss den Stream mit `fclose()` schließen. |
| `cashPositions(array $track, string $line): array` | Validiert `Track.ROWS`, ignoriert Positionen vom Typ `7` und `8`, akzeptiert Artikel vom Typ `6` und addiert Mengen derselben PLU. Gibt eine numerisch nach PLU sortierte Map `PLU => Menge` zurück. |
| `cashPaymentTotal(array $track, string $line): ?int` | Summiert ganzzahlige `lPrezzo`-Centbeträge der Zahlungspositionen (`cType=8`), prüft Überlauf und gibt ohne Zahlung `null` zurück. Erwartet durch `cashPositions()` validierte Positionen. |
| `cashReadJournal($stream, ?callable $report = null): array` | Liest eine semikolongetrennte Journal-CSV. Prüft die erforderlichen Spalten `LINE`, `DATE_TIME`, `TYPE` und `PAYLOAD`, dekodiert das JSON und bildet Ereignisse für Verkäufe (`TYPE=1`) und Rechnungsstornos (`TYPE=4`). Andere Typen werden übersprungen. |
| `cashReport(string $message, bool $warning, ?callable $report): void` | Gibt Meldungen standardmäßig auf STDOUT beziehungsweise Warnungen auf STDERR aus oder übergibt sie an den Callback. |
| `cashImport(PDO $db, array $events, bool $dryRun, ?callable $report = null): void` | Verarbeitet Ereignisse atomar in einer Datenbanktransaktion. Prüft doppelte PLUs, überspringt bereits identische Ereignisse, vermindert für Verkäufe `items.stock` und bucht bei passenden Stornos die zuvor angewendeten Mengen zurück. Schreibt Idempotenz- und Positionsdaten in `kasse_journal_events`. Bei `$dryRun === true` wird die Transaktion zurückgerollt. |

Der optionale Callback erhält Meldung und Warnungsflag. Ohne Callback bleibt
die bisherige Ausgabe auf STDOUT beziehungsweise STDERR erhalten. Die
Weboberfläche sammelt damit die Meldungen und maskiert sie bei der HTML-Ausgabe.

`cashReadJournal()` liefert Ereignis-Arrays mit den Schlüsseln `line`, `type`,
`sale`, `key`, `fingerprint`, `positions`, `price` und `date_time`. `price`
enthält die Summe in Cent oder `null`; `date_time` das formatierte Datum ohne
Zeitzonenumrechnung. `sale`, `key` und `fingerprint`
sind SHA-256-Hashes. `positions` ist die von `cashPositions()` erzeugte
PLU-Mengen-Map. `cashImport()` erwartet diese Struktur und Ereignistypen als
Strings (`'1'` oder `'4'`), wie sie `cashReadJournal()` erzeugt.
Bei bereits verarbeiteten Ereignissen mit gleichem Fingerabdruck ergänzt
`cashImport()` fehlende Angaben, ohne Bestände erneut zu buchen. Vorhandene
abweichende Angaben bleiben erhalten und werden als Warnung gemeldet. Die
bestehende Fingerprint-Berechnung bleibt unverändert.
Auch `event_type` (`1` Verkauf, `4` Storno) wird so ergänzt. Bestehende
Datenbanken benötigen einmalig `sql/kasse_journal_event_type.sql`.

## Ausgaben und Meldungen

### Fehler (Exceptions)

Die folgenden Texte werden als `RuntimeException` ausgelöst. Die CLI-Skripte
fangen Exceptions ab, schreiben den Text mit Präfix `Fehler:` auf `STDERR` und
beenden sich mit Fehlerstatus. PDO- und JSON-Fehler können zusätzlich ihre
eigenen Exception-Texte liefern.

| Funktion | Fehlermeldung | Mögliche Ursache |
| --- | --- | --- |
| `cashDb` | `DB_USER und DB_PASS müssen gesetzt sein.` | `DB_USER` fehlt oder ist leer, oder `DB_PASS` wurde nicht gesetzt. |
| `cashLock` | `Kassensperre konnte nicht erworben werden.` | Der Lock war nach zehn Sekunden nicht verfügbar oder die Datenbank konnte ihn nicht vergeben. |
| `cashLock` | `Tabelle <Name> fehlt oder verwendet nicht InnoDB.` | Eine angeforderte Tabelle fehlt in der aktuellen Datenbank oder verwendet eine andere Engine als InnoDB. |
| `cashPlu` | `Ungültige PLU: <Wert>` | PLU ist nicht positiv oder nicht als Ziffernfolge beziehungsweise gruppierte Tausender mit Punkten formatiert. |
| `cashPlu` | `PLU außerhalb des Datenbankbereichs: <Wert>` | PLU überschreitet den INT-Höchstwert 2147483647. |
| `cashReadSmart` | `Kassendatei nicht lesbar: <Pfad>` | Eingabedatei fehlt oder ist nicht lesbar. |
| `cashReadSmart` | `Unerwarteter oder doppelter PLU-Header.` | Der `#PLU`-Header fehlt in der erwarteten Spaltenreihenfolge oder kommt mehrfach vor. |
| `cashReadSmart` | `Unvollständige Artikelzeile in der Kassendatei.` | Eine Zeile im `#PLU`-Abschnitt enthält weniger als 15 Felder. |
| `cashReadSmart` | `Artikelzeile ohne PLU in der Kassendatei.` | Eine nicht leere Artikelzeile hat keine PLU. |
| `cashReadSmart` | `Doppelte Kassen-PLU: <PLU>` | Dieselbe PLU kommt mehrfach im Kassenabschnitt vor. |
| `cashReadSmart` | `PLU-Header in der Kassendatei fehlt.` | Kein gültiger `#PLU`-Abschnitt wurde gefunden. |
| `cashPriceCents` | `Ungültiger Preis: <Wert>` | Preis ist negativ, enthält ein Komma/anderes Format oder mehr als zwei Nachkommastellen. |
| `cashExport` | `Noch kein Kassenartikelbestand importiert. Bitte zuerst eine vollständige smart-Datei importieren.` | Noch kein erfolgreicher Kassenartikelimport vorhanden. |
| `cashExport` | `Der gespeicherte Kassenartikelbestand ist unvollständig. Bitte die smart-Datei erneut importieren.` | Die Artikelzahl stimmt nicht mit dem Importnachweis überein. |
| `cashExport` | `Ausgabeverzeichnis nicht beschreibbar: <Pfad>` | Temporäre Datei kann im Ausgabeverzeichnis nicht angelegt werden. |
| `cashExport` | `PLU <PLU> ist in der Produktdatenbank mehrfach vergeben.` | Mehrere Datensätze in `items` verwenden dieselbe PLU. |
| `cashExport` | `Barcode-Konflikt für PLU <PLU> zwischen Kasse und Produktdatenbank.` | PLU ist in beiden Datenquellen vorhanden und beide Barcodes sind befüllt, stimmen aber nicht überein. |
| `cashExport` | `Keine PLU oberhalb der vorhandenen PLUs verfügbar.` | Die nächste automatisch zu vergebende PLU läge über 2147483647. |
| `cashExport` | `Temporäre Ausgabedatei nicht beschreibbar.` | Temporäre Datei lässt sich nicht zum Schreiben öffnen. |
| `cashExport` | `Fehler beim Schreiben der Artikeldatei.` | Ein CSV-Datensatz konnte nicht geschrieben werden. |
| `cashExport` | `Fehler beim Abschließen der Artikeldatei.` | Schreibpuffer konnte nicht erfolgreich geleert werden. |
| `cashExport` | `PLUs wurden gespeichert, aber die Ausgabedatei konnte nicht veröffentlicht werden. Export erneut ausführen.` | Datenbanktransaktion war erfolgreich, aber die temporäre Datei ließ sich nicht an den endgültigen Ausgabepfad verschieben. Export erneut ausführen. |
| `cashJournalStream` | `Journal nicht lesbar: <Pfad>` | Eine nicht als ZIP erkannte Eingabedatei lässt sich nicht öffnen. |
| `cashJournalStream` | `Für ZIP-Dateien wird die PHP-Erweiterung zip benötigt.` | Die PHP-ZIP-Erweiterung beziehungsweise `ZipArchive` ist nicht verfügbar. |
| `cashJournalStream` | `ZIP-Datei nicht lesbar: <Pfad>` | Äußeres Archiv ist ungültig oder kann nicht geöffnet werden. |
| `cashJournalStream` | `Äußeres Archiv muss genau ein inneres ZIP bis 64 MiB enthalten.` | Kein inneres ZIP, mehrere innere ZIP-Dateien oder inneres ZIP größer als 64 MiB. |
| `cashJournalStream` | `Inneres ZIP kann nicht gelesen werden.` | Der Inhalt des inneren ZIPs konnte nicht aus dem äußeren Archiv extrahiert werden. |
| `cashJournalStream` | `Temporäre ZIP-Datei kann nicht angelegt werden.` | Das Systemverzeichnis für temporäre Dateien ist nicht verfügbar oder nicht beschreibbar. |
| `cashJournalStream` | `Inneres ZIP kann nicht zwischengespeichert werden.` | Inneres ZIP konnte nicht vollständig in die temporäre Datei geschrieben werden. |
| `cashJournalStream` | `Inneres ZIP kann nicht geöffnet werden.` | Extrahierte temporäre ZIP-Datei ist ungültig oder nicht lesbar. |
| `cashJournalStream` | `Journal fehlt im inneren ZIP oder ist größer als 64 MiB.` | `Journal/journal.csv` fehlt oder überschreitet die Größenbegrenzung. |
| `cashJournalStream` | `Journal kann nicht gelesen werden.` | Journalinhalt konnte nicht aus dem inneren ZIP extrahiert werden. |
| `cashJournalStream` | `Journal kann nicht zwischengespeichert werden.` | Temporärer Speicherstream konnte nicht geöffnet oder vollständig beschrieben werden. |
| `cashPositions` | `Journalzeile <Nr>: ROWS fehlt.` | `Track.ROWS` fehlt oder ist kein Array. |
| `cashPositions` | `Journalzeile <Nr>: Position ohne cType.` | Eine Zeile in `ROWS` ist kein Array oder enthält kein Feld `cType`. |
| `cashPositions` | `Journalzeile <Nr>: unbekannter Positionstyp <Typ>.` | Positionstyp ist weder Artikel (`6`), Warengruppe (`7`) noch Zahlung (`8`). |
| `cashPositions` | `Journalzeile <Nr>: ungültige oder nicht ganzzahlige Menge für PLU <PLU>.` | Artikelmenge ist keine positive Ganzzahl, liegt außerhalb des INT-Bereichs oder die aufsummierte Menge übersteigt diesen. |
| `cashReadJournal` | `Journal ist leer.` | CSV enthält keine Kopfzeile. |
| `cashReadJournal` | `Journalspalte <Spalte> fehlt.` | Kopfzeile enthält eine der erforderlichen Spalten `LINE`, `DATE_TIME`, `TYPE` oder `PAYLOAD` nicht. |
| `cashReadJournal` | `Journalzeile <Nr>: ungültige LINE.` | Ereignisnummer fehlt, enthält keine reine Ziffernfolge oder ist länger als 64 Stellen. |
| `cashReadJournal` | `Journalzeile <Nr>: ungültiger DATE_TIME-Zeitstempel.` | Datum fehlt, ist ungültig oder entspricht nicht `TT-MM-JJJJ HH:MM:SS`. |
| `cashPaymentTotal` | `Journalzeile <Nr>: ungültiger Zahlungsbetrag lPrezzo.` | Ein Zahlungsbetrag ist keine Ganzzahl in Cent oder die Summe läuft über. |
| `cashReadJournal` | `Journalzeile <Nr>: PAYLOAD fehlt.` | Datenzeile hat kein Feld an der Position der `PAYLOAD`-Spalte. |
| `cashReadJournal` | `Journalzeile <Nr>: Belegidentität fehlt.` | Bei `TYPE=1` oder `TYPE=4` fehlt `Payload.Track`, `FinalizeS_UID` oder `FinalizeUUID`. |
| `cashReadJournal` | `Journalzeile <Nr>: unbekannter Storno.` | `TYPE=4` hat keine `ErasedRootInfo` mit `DescDocumento=Rechnungsstorno` und `FinalizeUUID`. |
| `cashImport` | `PLU <PLU> ist in der Produktdatenbank mehrfach vergeben.` | Mindestens zwei nichtleere `items.plu`-Werte sind identisch. |
| `cashImport` | `Journalzeile <Nr>: bereits importierter Beleg wurde verändert.` | Derselbe Ereignisschlüssel existiert, aber der gespeicherte Fingerabdruck stimmt nicht überein. |
| `cashImport` | `Journalzeile <Nr>: ursprünglicher Verkauf fehlt oder Positionen stimmen nicht überein.` | Storno hat keinen gespeicherten passenden Verkauf oder die PLU-Mengen weichen ab. |
| `cashImport` | `Storno: Produkt-ID <ID> existiert nicht mehr.` | Ein Produkt, dessen Verkauf gebucht wurde, wurde vor dem Storno gelöscht. |

PDO-Verbindungs-, SQL-, Transaktions- und Berechtigungsfehler werden nicht in
eigene Meldungen übersetzt, sondern als PDO-Exceptions weitergereicht.
Ungültiges JSON im Journal löst wegen `JSON_THROW_ON_ERROR` eine `JsonException`
aus.

### Warnungen und Statusmeldungen

Diese Meldungen sind keine Exceptions:

| Ausgabe | Bedeutung |
| --- | --- |
| `Warnung: Journalzeile <Nr> (TYPE <Typ>) enthält Positionen und wird nicht gebucht.` | Nicht unterstützter Ereignistyp enthält Positionen; die Zeile wird übersprungen. |
| `Warnung: Zeile <Nr>: PLU <PLU> nicht in der Produktdatenbank; nicht gebucht.` | Verkauf enthält eine unbekannte PLU. Der Beleg wird dennoch protokolliert und bei einem späteren Wiederimport nicht nachgebucht. |
| `Warnung: PLU <PLU> erhält einen negativen Bestand.` | Die Verkaufsmenge ist größer als der aktuelle Bestand; die Buchung wird trotzdem durchgeführt. |
| `Zeile <Nr>: bereits verarbeitet.` | Ereignisschlüssel war bereits vorhanden und Fingerabdruck unverändert; es erfolgt keine erneute Buchung. |
| `Zeile <Nr>: PLU <PLU>, Bestand -<Menge>.` | Verkauf wurde auf das Produkt angewendet. |
| `Zeile <Nr>: Rechnungsstorno gebucht.` | Rückbuchung des passenden Verkaufs wurde angewendet. |
| `Testlauf: keine Änderungen gespeichert.` | Importtransaktion wurde zurückgerollt. |
| `Import gespeichert.` | Importtransaktion wurde festgeschrieben. |
| `Warnung: Zeile <Nr>: gespeichertes Feld <Feld> weicht vom Journal ab; bisheriger Wert bleibt erhalten.` | Bereits protokolliertes Datum, Zeilennummer oder Preis stimmt nicht mit dem erneuten Import überein. |

## Verwandte Dokumentation und Tests

- [Artikel für die Kasse exportieren](kasse_export.md)
- [Kassenjournal importieren](kasse_import.md)
- Isolierte Funktionstests: `php tests/cash_register.php`
- Optional kann der Pfad zu einem Beispieljournal oder Beispiel-ZIP als
  zusätzliches Testargument übergeben werden.
