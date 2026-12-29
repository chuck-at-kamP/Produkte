![Logo Produkte](../html/App_Logo.png)

# Entwicklerdokumentation: `woo_sync.php`
( [Inhalt](content.md) / Entwicklerdokumentation: `woo_sync.php` )

<table><tr>
<td><img src="../html/App_Icon.png" width="100px"></td>
<td>
<code>woo_sync.php</code> gleicht Datensätze aus der MySQL-Tabelle
<code>items</code> mit WooCommerce-Produkten über die REST API v3 ab. Es legt
Produkte an, aktualisiert sie oder löscht sie abhängig von Online-Status und
Bestand.
</td></tr></table>

## Überblick

Das Skript ist ausschließlich für die Kommandozeile vorgesehen. Es liest
Konfiguration aus Umgebungsvariablen, verbindet sich mit der Produktdatenbank,
und verarbeitet dann alle Datensätze aus `items` oder – mit `--id` – einen
einzelnen Artikel.

Die SKU eines Produkts wird deterministisch aus der lokalen ID gebildet:
`item-<id>`. Anhand dieser SKU sucht das Skript das WooCommerce-Produkt. Es
verarbeitet Artikel mit `online=1` und `stock > 0` als Shop-Produkte. Alle
anderen lokalen Artikel werden, falls sie im Shop existieren, samt nicht
anderweitig verwendeter Produktbilder gelöscht.

Ein Fehler bei einem einzelnen Artikel wird ausgegeben und gezählt; die
Verarbeitung der weiteren Artikel wird fortgesetzt. Datenbankverbindungs- und
Abfragefehler vor oder während der Iteration werden dagegen nicht durch die
Artikelbehandlung abgefangen.

## Aufruf

```sh
php woo_sync.php [--dry-run] [--id=123]
```

- `--dry-run` zeigt geplante Neuanlagen, Aktualisierungen und Löschungen an,
  ohne WooCommerce-Produkte, Kategorien, Medien oder die lokale Datenbank zu
  verändern.
- `--id=123` beschränkt den Lauf auf den Datensatz mit dieser ID. Der Wert wird
  in einen Integer umgewandelt. Ohne `=` kann `getopt()` die Option ohne Wert
  interpretieren; die Form `--id=123` verwenden.
- Die Optionen können zusammen verwendet werden, z. B.
  `php woo_sync.php --dry-run --id=123`.

Der Prozess endet mit Status `0`, wenn kein Artikel fehlschlägt, und Status
`2`, wenn mindestens ein Artikel fehlschlägt. Fehlende Pflichtkonfiguration
beendet das Skript mit Status `1`.

## Voraussetzungen und Konfiguration

Benötigt werden PHP CLI mit PDO MySQL, cURL und mbstring sowie eine erreichbare
WordPress-/WooCommerce-Instanz mit aktivierter REST API.

| Variable | Pflicht | Verwendung |
| --- | --- | --- |
| `DB_HOST` | Nein | Datenbankserver; Standard `localhost` |
| `DB_NAME` | Nein | Datenbankname; Standard `produkte` |
| `DB_USER` | Ja | MySQL-Benutzer |
| `DB_PASS` | Ja | MySQL-Passwort |
| `WC_URL` | Ja | Basis-URL des WordPress-Shops, z. B. `https://shop.example.de`; abschließende `/` wird entfernt |
| `WC_KEY` | Ja | WooCommerce REST API Consumer Key mit Lese-/Schreibrechten |
| `WC_SECRET` | Ja | WooCommerce REST API Consumer Secret |
| `IMAGE_BASE_URL` | Nein | Öffentliche Basis-URL für Dateien aus `items.image`, wenn Bilder über `src` referenziert werden |
| `IMAGE_DIR` | Nein | Lokales Bildverzeichnis für Uploads in die WordPress-Mediathek; Standard `./uploads` neben `woo_sync.php` |
| `WP_USER` | Nein | WordPress-Benutzer für REST-Medien-Upload und -Löschung |
| `WP_APP_PASS` | Nein | Application Password des WordPress-Benutzers |

Für die Mediathek-Integration müssen `WP_USER` und `WP_APP_PASS` gemeinsam
gesetzt sein. Sind sie nicht gesetzt, verwendet das Skript `IMAGE_BASE_URL`
für Bildquellen und kann keine nicht mehr verwendeten WordPress-Medien löschen.
Bilddateien müssen im lokalen `IMAGE_DIR` vorhanden sein, wenn sie hochgeladen
werden sollen.

Beispiel:

```sh
export DB_HOST=localhost DB_NAME=produkte DB_USER=BENUTZER
read -rs DB_PASS; export DB_PASS
export WC_URL=https://shop.example.de WC_KEY=ck_... WC_SECRET=cs_...
export IMAGE_BASE_URL=https://produkte.example.de/uploads
php woo_sync.php --dry-run
```

## Synchronisierte Datenfelder

| Feld in `items` | WooCommerce-Verwendung |
| --- | --- |
| `id` | Bestandteil der SKU `item-<id>` |
| `online` | Zusammen mit `stock` entscheidet, ob das Shop-Produkt veröffentlicht oder gelöscht wird |
| `stock` | Lagerverwaltung wird aktiviert (`manage_stock=true`); Wert wird als `stock_quantity` synchronisiert |
| `name` | Produktname |
| `price` | `regular_price`, formatiert auf zwei Nachkommastellen mit Punkt |
| `short` | Kurzbeschreibung |
| `description` | Beschreibung |
| `category` | WooCommerce-Elternkategorie; wird bei Bedarf angelegt |
| `subcategory` | Unterkategorie mit `category` als Elternkategorie; wird nur angelegt, wenn `category` gesetzt ist |
| `offer` | Bei `1` wird das Produkt zusätzlich der Kategorie `Angebote` zugeordnet |
| `image` | Produktbild: lokaler Upload mit WordPress-Zugangsdaten oder URL aus `IMAGE_BASE_URL` |
| `barcode`, `state`, `gender`, `cost`, `location_id` | Nichtleere Werte werden als Produkt-Metadaten `_produkte_<feld>` gespeichert |

Es werden einfache, veröffentlichte Produkte (`type=simple`, `status=publish`)
erstellt. Vorhandene Produkte behalten ihr WooCommerce-Bild, wenn dort bereits
ein Bild eingetragen ist. Eine Änderung des lokalen Bildnamens ersetzt daher
nicht automatisch ein bereits vorhandenes Shop-Bild.

## Funktionen

| Funktion | Verhalten |
| --- | --- |
| `cfg(string $k, ?string $default = null): string` | Liest eine Umgebungsvariable. Bei fehlendem Pflichtwert wird eine Meldung nach `STDERR` geschrieben und das Programm sofort mit Status `1` beendet; sonst liefert die Funktion den Standardwert. |
| `wc(string $method, string $path, array $query = [], ?array $body = null): array` | Sendet einen JSON-Aufruf an `/wp-json/wc/v3/` mit WooCommerce-Key/Secret, HTTP-Methode, optionaler Query und optionalem JSON-Body. Gibt die dekodierte Antwort als Array zurück. |
| `uploadImage(string $file, bool $dry): ?int` | Lädt eine lokale Datei über `/wp-json/wp/v2/media` hoch und liefert die WordPress-Medien-ID. Fehlende Dateien werden gemeldet und liefern `null`; im Testlauf wird kein Upload durchgeführt. Wiederholte Uploads derselben Datei werden innerhalb des Prozesses gecacht. |
| `deleteMedia(int $id): void` | Löscht ein WordPress-Medium endgültig über `/wp-json/wp/v2/media/<id>?force=true`. |
| `imageUsedByAnotherProduct(int $mediaId, int $excludedProductId): bool` | Durchsucht WooCommerce-Produkte seitenweise und prüft, ob ein Bild von einem anderen Produkt verwendet wird. Das zu löschende Produkt wird ausgeschlossen. |
| `categoryId(string $name, int $parent = 0): int` | Sucht eine Kategorie unter dem angegebenen Elternknoten, vergleicht Namen ohne Beachtung der Groß-/Kleinschreibung und legt sie bei Bedarf an. Ergebnisse werden für den Prozess gecacht; im Testlauf wird eine nicht vorhandene Kategorie nicht angelegt und mit ID `0` repräsentiert. |

## Verarbeitungsablauf

1. Optionen und Konfiguration werden gelesen; anschließend wird die Datenbank
   verbunden und `items` nach ID aufsteigend geladen.
2. Für jeden Artikel wird die WooCommerce-API nach der SKU `item-<id>` gefragt.
3. Ist `online` nicht `1` oder `stock` nicht positiv, wird ein vorhandenes
   Shop-Produkt gelöscht. Vorher werden seine Medien auf Verwendung durch
   andere Produkte geprüft; nur nicht anderweitig verwendete Medien werden
   gelöscht.
4. Andernfalls werden Kategorien und optionale Metadaten aufgebaut und das
   WooCommerce-Produkt angelegt oder aktualisiert.
5. Bei `--dry-run` werden Schreiboperationen übersprungen. API-Lesezugriffe
   finden dennoch statt. Fehlende lokale Bilddateien können weiterhin als
   Warnung gemeldet werden.
6. Am Ende werden die Anzahlen für angelegte, aktualisierte, gelöschte und
   fehlgeschlagene Produkte ausgegeben.

Die Synchronisation ist nicht transaktional über den gesamten Lauf: Bereits
erfolgreiche Änderungen im Shop bleiben bestehen, wenn später ein anderes
Produkt fehlschlägt. Fehler daher anhand der SKU auswerten und den Lauf nach
Korrektur erneut ausführen.

## Fehler und Meldungen

| Meldung | Mögliche Ursache |
| --- | --- |
| `Nur per Kommandozeile ausführen.` | Das Skript wurde über HTTP statt über PHP CLI aufgerufen. |
| `Fehlende Umgebungsvariable: <Name>` | Eine Pflichtvariable wie `WC_URL`, `WC_KEY`, `WC_SECRET`, `DB_USER` oder `DB_PASS` ist nicht gesetzt oder leer. |
| `cURL: <Fehler>` | DNS-, TLS-, Netzwerk- oder Verbindungsfehler beim WooCommerce-Aufruf oder Medien-Upload. |
| `HTTP <Status> bei <Methode> <Pfad>: <Antwort>` | WooCommerce lieferte einen Fehlerstatus oder keine JSON-Antwort als Array; mögliche Ursachen sind ungültige Zugangsdaten, fehlende Berechtigungen, ungültige Daten oder ein API-Fehler. |
| `Bilddatei nicht gefunden: <Pfad>` | Lokales Produktbild fehlt. Upload wird übersprungen; sofern konfiguriert, versucht das Skript den URL-Fallback. |
| `HTTP <Status> beim Bild-Upload: <Antwort>` | WordPress-Medien-API lehnte den Upload ab oder lieferte keine gültige Antwort mit Medien-ID. Zugangsdaten, Upload-Berechtigung und Dateityp prüfen. |
| `HTTP <Status> beim Löschen des Bildes <ID>: <Antwort>` | WordPress konnte das Medium nicht löschen; Berechtigung, Medien-ID und API-Antwort prüfen. |
| `cURL beim Löschen des Bildes: <Fehler>` | Netzwerk- oder TLS-Problem beim Medien-Löschaufruf. |
| `WP_USER und WP_APP_PASS werden zum Löschen der Produktbilder benötigt.` | Ein Produkt soll gelöscht werden und hat nicht anderweitig verwendete Bilder, aber die WordPress-Zugangsdaten fehlen. |
| `Fertig: ... fehlgeschlagen` mit Exit-Code `2` | Mindestens ein Artikel schlug fehl. Die vorherigen Meldungen enthalten SKU und Ursache. |

Datenbankverbindungs- und SQL-Fehler stammen direkt von PDO und werden nicht
in eine eigene Fehlermeldung übersetzt. Ungültige JSON-Daten beziehungsweise
Fehler beim Kodieren können ebenfalls PHP-Exceptions auslösen.

## TLS-Hinweis

In den cURL-Aufrufen sind derzeit sowohl `CURLOPT_SSL_VERIFYHOST` auf `0` als
auch `CURLOPT_SSL_VERIFYPEER` auf `false` gesetzt. Damit wird das Zertifikat
des Servers nicht zuverlässig geprüft, obwohl an einigen Stellen `CURLOPT_CAINFO`
konfiguriert ist. Zugangsdaten und API-Inhalte können dadurch gegenüber
Man-in-the-Middle-Angriffen ungeschützt sein. Vor produktivem Betrieb sollten
die Zertifikats- und Hostnamenprüfung aktiviert und mit einer gültigen
CA-Konfiguration getestet werden.

## Verwandte Dokumentation

- [Artikel für die Kasse exportieren](kasse_export.md)
- [Kassenjournal importieren](kasse_import.md)
- [Entwicklerdokumentation: `CashRegister.php`](cash_register_entwickler.md)
