![Logo Produkte](../html/App_Logo.png)

# Entwicklerdokumentation: `woo_diff.php`
( [Inhalt](content.md) / Entwicklerdokumentation: `woo_diff.php` )

<table><tr>
<td><img src="../html/App_Icon.png" width="100px"></td>
<td>
<code>woo_diff.php</code> vergleicht lokale Artikel mit WooCommerce-Produkten
über die REST API v3 und stellt Unterschiede als HTML-Tabelle dar.
</td></tr></table>

## Aufruf und Voraussetzungen

Die Seite wird im Browser über **Differenz** beziehungsweise
`/Produkte/woo_diff.php` geöffnet. Der Vergleich startet bei jedem Aufruf,
verwendet lesende Datenbank- und API-Zugriffe und synchronisiert nichts.

Vorausgesetzt sind die gemeinsame `MkCommon`-Einbindung und das Web-Frame,
PHP mit PDO MySQL und cURL sowie Zugriff auf die Datenbank und die
WooCommerce-REST-API. `array_is_list()` benötigt PHP 8.1 oder neuer.

`$init->getConfigFromFile()` lädt `config-app` und `config-db`. Im Repository
verweist `config.php` dafür auf `/var/www/config/produkte/produkte.php` und
`/var/www/config/produkte/db.php`. Die tatsächlichen Konfigurationen der
Installation müssen erreichbar sein:

| Konfiguration | Verwendete Schlüssel |
| --- | --- |
| `config-db` → `db` | `dbhost`, `dbname`, `dbuser`, `dbpass` |
| `config-app` → `wc` | `WC_URL`, `WC_KEY`, `WC_SECRET` |

Der Datenbankbenutzer benötigt Leserechte auf `items`; der WooCommerce-API-
Schlüssel benötigt Leserechte für Produkte. Die Zugangsdaten nicht in die
Dokumentation oder Versionsverwaltung übernehmen.

**Hinweis:** Der Kommentar am Dateianfang nennt Umgebungsvariablen, aber der
ausgeführte Code liest die WooCommerce-Zugangsdaten aus `config-app`.
`envValue()` ist vorhanden, wird im aktuellen Ablauf jedoch nicht aufgerufen.

## Ablauf und Zuordnung

1. Alle lokalen Datensätze werden mit `SELECT * FROM items ORDER BY id`
   gelesen. Die API liefert Produkte mit `status=any` seitenweise mit bis zu
   100 Produkten pro Anfrage.
2. Shop-Produkte mit nichtleerer SKU werden anhand der SKU indiziert. Bei
   mehrfach gleicher SKU überschreibt der zuletzt gelesene Eintrag den
   vorherigen; Produkte ohne beziehungsweise mit PHP-leerer SKU werden
   ausgelassen.
3. Für jeden lokalen Artikel wird die SKU `item-<id>` gesucht. Erwartet wird
   ein Shop-Produkt nur bei `online=1` und `stock > 0`. Ein vorhandenes
   Shop-Produkt für einen anderen lokalen Artikel oder ein fehlendes Produkt
   für einen aktiven Artikel wird als Unterschied gemeldet.
4. Für vorhandene aktive Artikel werden ausgewählte Merkmale verglichen.
   Jedes abweichende Merkmal erzeugt eine eigene Ergebniszeile.
5. Für Shop-SKUs prüft der Code abschließend, ob der Teil **nach den ersten
   fünf Zeichen** als lokale ID existiert. Er prüft dabei nicht, ob die SKU
   tatsächlich mit `item-` beginnt. Fremde SKUs können deshalb als fehlende
   Datenbankartikel erscheinen oder zufällig einer ID zugeordnet werden.

Die Anzahl „aktive Produkte verglichen“ zählt nur aktive lokale Artikel mit
passendem Shop-Produkt, nicht alle aktiven Artikel. Die Anzahl der Unterschiede
zählt Ergebniszeilen und nicht unterschiedliche Produkte.

## Vergleichte Werte

| Merkmal | Vergleich |
| --- | --- |
| Name | Direkter Stringvergleich. |
| Preis | `items.price` und `regular_price` werden auf zwei Dezimalstellen formatiert; ein leerer Shop-Preis bleibt leer. |
| Kurzbeschreibung | HTML-Tags werden mit einem regulären Ausdruck entfernt, anschließend werden nachfolgende Leerzeichen entfernt. |
| Beschreibung | Wie Kurzbeschreibung; zusätzlich werden Folgen von Whitespace durch je ein Leerzeichen ersetzt. |
| Lagerverwaltung, Bestand, Status | Erwartet `manage_stock=true`, den lokalen Bestand als String und Status `publish`. |
| Kategorien | Vergleicht sortierte Namen aus Kategorie, gegebenenfalls Unterkategorie und bei `offer=1` `Angebote` mit den Namen im Shop; die Kategoriehierarchie wird nicht geprüft. |
| Bild | Vergleicht den lokalen Dateinamen mit dem URL-dekodierten Dateinamen des ersten Shop-Bilds; `-scaled` wird auf der Shop-Seite entfernt. Bildinhalt und weitere Bilder werden nicht geprüft. |
| Metadaten | Vergleicht `barcode`, `state`, `gender`, `cost` und `location_id` mit `_produkte_<feld>`, aber nur, wenn der lokale Wert nicht `null` und nicht leer ist. |

Die Ergebnisanzeige verwendet `(leer)` für leere Werte und maskiert die
ausgegebenen Tabellenwerte für HTML. Der Vergleich berücksichtigt weder
unterschiedliche Produktbilder hinter demselben Namen noch veraltete
Shop-Metadaten, wenn der lokale Wert leer ist.

## Funktionen

| Funktion | Aufgabe |
| --- | --- |
| `h(mixed $value): string` | Wandelt den Wert in einen String und maskiert HTML-Sonderzeichen für die Ausgabe. |
| `envValue(string $key): string` | Liest eine Pflicht-Umgebungsvariable und löst bei fehlendem oder leerem Wert eine Exception aus; aktuell ungenutzt. |
| `wcGet(string $url, string $key, string $secret, array $query): array` | Führt einen cURL-GET mit Basic Authentication und 60 Sekunden Timeout aus, dekodiert JSON und gibt ein Array zurück. Bei cURL-Fehler, HTTP-Status ab 400 oder nicht als Array dekodierbarer Antwort wird eine Exception ausgelöst. |
| `fetchWooProducts(string $baseUrl, string $key, string $secret): array` | Lädt `/wp-json/wc/v3/products` seitenweise mit `per_page=100`, `status=any` und aufsteigender Seitenzahl. Erwartet pro Seite ein Listen-Array und gibt alle geladenen Produkte zurück. |
| `displayValue(mixed $value): string` | Formatiert Arrays als kommaseparierte Liste und leere Werte als `(leer)` für die Ergebnistabelle. |

## Fehler und Diagnose

Exceptions innerhalb des Vergleichs werden abgefangen und als Fehlermeldung auf
der Seite angezeigt; bei einem Fehler wird keine Ergebnistabelle ausgegeben.
Das Laden der Konfiguration erfolgt vor dem `try` und wird durch diesen Handler
nicht erfasst.

| Meldung | Mögliche Ursache |
| --- | --- |
| `WooCommerce-Verbindung fehlgeschlagen: ...` | cURL konnte die API nicht erreichen, beispielsweise wegen Netzwerk-, DNS- oder Verbindungsproblemen. |
| `WooCommerce-API antwortete mit HTTP <Status>.` | HTTP-Fehler, etwa durch fehlende Rechte oder ungültige Zugangsdaten, oder eine Antwort, die nicht als JSON-Array dekodiert werden konnte. |
| `Unerwartetes Antwortformat der WooCommerce-Produktliste.` | Eine API-Seite ist zwar ein PHP-Array, aber keine Liste von Produkten. |
| PDO-Fehlermeldung | Datenbank nicht erreichbar, Zugangsdaten ungültig oder fehlende Rechte beziehungsweise Tabelle. |
| `Fehlende Umgebungsvariable: <Name>` | Von `envValue()` vorgesehen; im aktuellen Vergleichsablauf nicht ausgelöst, da die Funktion nicht aufgerufen wird. |

Im Debug-Log protokolliert der Vergleich unter anderem Produktnamen, SKUs und
Vergleichswerte. Logzugriff und Aufbewahrung entsprechend beschränken.

## TLS-Hinweis

`wcGet()` setzt derzeit `CURLOPT_SSL_VERIFYHOST` auf `0` und
`CURLOPT_SSL_VERIFYPEER` auf `false`. Damit werden Zertifikat und Hostname
trotz gesetztem `CURLOPT_CAINFO` nicht zuverlässig geprüft. Zugangsdaten und
übertragene Daten können durch Man-in-the-Middle-Angriffe gefährdet sein.
Vor produktivem Betrieb Zertifikats- und Hostnamenprüfung aktivieren und mit
einer gültigen CA-Konfiguration testen.

## Verwandte Dokumentation

- [Benutzerdokumentation: Unterschiede zu WooCommerce](woo_diff.md)
- [Entwicklerdokumentation: `woo_sync.php`](woo_sync_entwickler.md)
