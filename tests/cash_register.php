<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/CashRegister.php';

class TestDb extends PDO
{
    public function __construct()
    {
        parent::__construct('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->exec('CREATE TABLE items (id INTEGER PRIMARY KEY, plu INTEGER, name TEXT, category TEXT, subcategory TEXT, price TEXT, barcode TEXT, stock INTEGER)');
        $this->exec('CREATE TABLE kasse_journal_events (event_key TEXT PRIMARY KEY, fingerprint TEXT, positions TEXT, applied TEXT, price INTEGER, line TEXT, date_time TEXT, event_type INTEGER)');
        $this->exec('CREATE TABLE kasse_artikel (plu INTEGER PRIMARY KEY, original_plu TEXT NOT NULL, artikelgruppe TEXT NOT NULL, abteilung TEXT NOT NULL, beschreibung TEXT NOT NULL, langbeschreibung TEXT NOT NULL, notizen TEXT NOT NULL, preis_1 TEXT NOT NULL, preis_2 TEXT NOT NULL, preis_3 TEXT NOT NULL, preis_4 TEXT NOT NULL, preis_5 TEXT NOT NULL, preis_6 TEXT NOT NULL, bevorzugt TEXT NOT NULL, auf_kasse TEXT NOT NULL, barcode TEXT NOT NULL, weitere_felder TEXT NOT NULL)');
        $this->exec('CREATE TABLE kasse_artikel_import (id INTEGER PRIMARY KEY, artikelzahl INTEGER NOT NULL, importiert_am TEXT NOT NULL, spalten TEXT NOT NULL)');
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        return parent::query(str_replace(' FOR UPDATE', '', $query));
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return parent::prepare(str_replace(' FOR UPDATE', '', $query), $options);
    }
}

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function expectFailure(callable $fn, string $message): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        return;
    }
    throw new RuntimeException($message);
}

function eventRow(int $line, int $type, string $uuid, array $positions): array
{
    $track = ['FinalizeS_UID' => 'register1', 'FinalizeUUID' => $uuid, 'ROWS' => $positions];
    if ($type === 4) {
        $track['ErasedRootInfo'] = ['DescDocumento' => 'Rechnungsstorno', 'FinalizeUUID' => 'cancel-' . $uuid];
    }
    return [$line, '16-12-2026 10:47:58', $type, json_encode(['Payload' => ['Track' => $track]], JSON_THROW_ON_ERROR)];
}

function events(array $rows): array
{
    $stream = fopen('php://temp', 'w+b');
    fputcsv($stream, ['LINE', 'DATE_TIME', 'TYPE', 'PAYLOAD'], ';', '"', '');
    foreach ($rows as $row) {
        fputcsv($stream, $row, ';', '"', '');
    }
    rewind($stream);
    try {
        return cashReadJournal($stream);
    } finally {
        fclose($stream);
    }
}

$db = new TestDb();
$db->exec("INSERT INTO items VALUES (1, 123, 'Regal', 'Wohnen', 'Regale', '12.30', '123456789', 10), (2, NULL, 'Stuhl', 'Wohnen', 'Stühle', '0.99', '987654321', 3)");
$smart = tempnam(sys_get_temp_dir(), 'smart-');
$output = tempnam(sys_get_temp_dir(), 'artikel-');
try {
    $headerLine = "#PLU;GROUP;DEPT;DESCRIPTION;LONG_DESCRIPTION;KP_PLU_NOTES;PRICE_1;PRICE_2;PRICE_3;PRICE_4;PRICE_5;PRICE_6;PREFERED;ON_TDE;BARCODE;EXTRA\n";
    file_put_contents($smart, $headerLine . "6.014;Gruppe;Abteilung;Name;Langtext;Notiz;100;2;3;4;5;6;0;1;001234;Zusatz\n\n#CLIENT;\n");
    $stream = cashJournalStream($smart, 'csv');
    check(str_starts_with((string)fgets($stream), '#PLU;'), 'CSV-Upload ohne Dateiendung nicht lesbar');
    fclose($stream);
    expectFailure(fn() => cashDb(['dbhost' => 'localhost']), 'Unvollständige Web-Datenbankkonfiguration akzeptiert');
    expectFailure(fn() => cashExport($db, $output), 'Export ohne Kassenimport akzeptiert');
    check(cashImportArticles($db, $smart) === 1, 'Importanzahl falsch');
    $stored = $db->query('SELECT * FROM kasse_artikel')->fetch(PDO::FETCH_ASSOC);
    check($stored['original_plu'] === '6.014' && $stored['beschreibung'] === 'Name' && $stored['preis_6'] === '6' && $stored['barcode'] === '001234' && json_decode($stored['weitere_felder'], true) === ['Zusatz'], 'Kassenartikel nicht vollständig gespeichert');
    $columns = json_decode($db->query('SELECT spalten FROM kasse_artikel_import')->fetchColumn(), true);
    check(end($columns) === 'EXTRA', 'Zusätzliche Spalte nicht gespeichert');
    unlink($smart);
    check(cashExport($db, $output) === 2, 'Exportanzahl falsch');
    check((int)$db->query('SELECT plu FROM items WHERE id=2')->fetchColumn() === 6015, 'Neue PLU falsch');
    $f = fopen($output, 'rb');
    $header = fgetcsv($f, 0, ';', '"', '');
    $first = fgetcsv($f, 0, ';', '"', '');
    $second = fgetcsv($f, 0, ';', '"', '');
    fclose($f);
    check($header[0] === '#PLU' && $first[6] === '1230' && $second[0] === '6015' && $second[6] === '99' && $second[14] === '987654321', 'Exportfelder falsch');
    check(cashExport($db, $output) === 2 && (int)$db->query('SELECT plu FROM items WHERE id=2')->fetchColumn() === 6015, 'Wiederholter Export veränderte PLU');
    check(cashPlu('3.115') === 3115, 'PLU-Format falsch');
    expectFailure(fn() => cashPlu('3.11'), 'Ungültige PLU akzeptiert');
    file_put_contents($smart, $headerLine . "7;g;d;n;l;k;1;2;3;4;5;6;0;1;0007;A\n7;g;d;n;l;k;1;2;3;4;5;6;0;1;0007;B\n");
    expectFailure(fn() => cashImportArticles($db, $smart), 'Doppelte Kassen-PLU akzeptiert');
    check((int)$db->query('SELECT plu FROM kasse_artikel')->fetchColumn() === 6014, 'Fehlerhafter Import veränderte Kassenbestand');
    file_put_contents($smart, $headerLine . ";g;d;n;l;k;1;2;3;4;5;6;0;1;0007;A\n");
    expectFailure(fn() => cashImportArticles($db, $smart), 'Artikel ohne PLU akzeptiert');
    check((int)$db->query('SELECT plu FROM kasse_artikel')->fetchColumn() === 6014, 'Artikel ohne PLU veränderte Kassenbestand');
    file_put_contents($smart, $headerLine . "7;g;d;n;l;k;1;2;3;4;5;6;0;1;0007;A\n");
    $db->exec("CREATE TRIGGER fail_kassenimport BEFORE INSERT ON kasse_artikel BEGIN SELECT RAISE(FAIL, 'test'); END");
    expectFailure(fn() => cashImportArticles($db, $smart), 'Fehlgeschlagener Datenbankimport akzeptiert');
    check((int)$db->query('SELECT plu FROM kasse_artikel')->fetchColumn() === 6014 && (int)$db->query('SELECT artikelzahl FROM kasse_artikel_import')->fetchColumn() === 1, 'Importfehler wurde nicht zurückgerollt');
    $db->exec('DROP TRIGGER fail_kassenimport');
    check(cashImportArticles($db, $smart) === 1 && (int)$db->query('SELECT plu FROM kasse_artikel')->fetchColumn() === 7, 'Import ersetzte Kassenbestand nicht');
    $db->exec("UPDATE kasse_artikel SET plu = 123, barcode = 'anderer-code'");
    expectFailure(fn() => cashExport($db, $output), 'Barcode-Konflikt nicht erkannt');
    $db->exec('UPDATE kasse_artikel_import SET artikelzahl = 2');
    expectFailure(fn() => cashExport($db, $output), 'Unvollständiger Kassenbestand akzeptiert');
    file_put_contents($smart, $headerLine . "#CLIENT;\n");
    check(cashImportArticles($db, $smart) === 0 && cashExport($db, $output) === 2, 'Leerer importierter Kassenbestand nicht unterstützt');

    $positions = [['cType' => 6, 'iIDItem' => 123, 'iQnt' => 2], ['cType' => 8, 'lPrezzo' => 500], ['cType' => 8, 'lPrezzo' => 140]];
    $sale = eventRow(1, 1, 'sale1', $positions);
    $cancel = eventRow(2, 4, 'sale1', $positions);
    ob_start();
    cashImport($db, events([$sale]), true);
    ob_end_clean();
    check((int)$db->query('SELECT stock FROM items WHERE id=1')->fetchColumn() === 10, 'Testlauf änderte Bestand');
    ob_start();
    cashImport($db, events([$sale]), false);
    cashImport($db, events([$sale]), false);
    ob_end_clean();
    check((int)$db->query('SELECT stock FROM items WHERE id=1')->fetchColumn() === 8, 'Verkauf doppelt oder falsch gebucht');
    $savedSale = $db->query('SELECT price, line, date_time FROM kasse_journal_events')->fetch(PDO::FETCH_ASSOC);
    check((int)$savedSale['price'] === 640 && $savedSale['line'] === '1' && $savedSale['date_time'] === '2026-12-16 10:47:58', 'Journalangaben falsch gespeichert');
    $db->exec('UPDATE kasse_journal_events SET price = NULL, line = NULL, date_time = NULL, event_type = NULL');
    ob_start();
    cashImport($db, events([$sale]), true);
    ob_end_clean();
    check($db->query('SELECT price FROM kasse_journal_events')->fetchColumn() === null, 'Testlauf ergänzte Altbeleg dauerhaft');
    check($db->query('SELECT event_type FROM kasse_journal_events')->fetchColumn() === null, 'Testlauf ergänzte Ereignistyp dauerhaft');
    $laterFailure = eventRow(99, 4, 'unknown-sale', $positions);
    expectFailure(fn() => cashImport($db, events([$sale, $laterFailure]), false, static function ($message, $warning) {}), 'Fehlerhafter Import nach Ergänzung akzeptiert');
    check($db->query('SELECT price FROM kasse_journal_events')->fetchColumn() === null, 'Fehlerhafter Import ergänzte Altbeleg dauerhaft');
    ob_start();
    cashImport($db, events([$sale]), false);
    ob_end_clean();
    $savedSale = $db->query('SELECT price, line, date_time, event_type FROM kasse_journal_events')->fetch(PDO::FETCH_ASSOC);
    check((int)$savedSale['price'] === 640 && $savedSale['line'] === '1' && $savedSale['date_time'] === '2026-12-16 10:47:58' && (int)$savedSale['event_type'] === 1 && (int)$db->query('SELECT stock FROM items WHERE id=1')->fetchColumn() === 8, 'Altbeleg nicht korrekt ohne Bestandsänderung ergänzt');
    $changedPayment = eventRow(11, 1, 'sale1', [['cType' => 6, 'iIDItem' => 123, 'iQnt' => 2], ['cType' => 8, 'lPrezzo' => 700]]);
    $warnings = [];
    cashImport($db, events([$changedPayment]), false, static function ($message, $warning) use (&$warnings) { if ($warning) $warnings[] = $message; });
    check(count($warnings) === 2 && (int)$db->query('SELECT price FROM kasse_journal_events')->fetchColumn() === 640, 'Abweichende Angaben überschrieben oder Warnung fehlt');
    ob_start();
    cashImport($db, events([$cancel]), false);
    cashImport($db, events([$cancel]), false);
    ob_end_clean();
    check((int)$db->query('SELECT stock FROM items WHERE id=1')->fetchColumn() === 10, 'Storno falsch gebucht');
    $savedCancel = $db->query("SELECT price, line, event_type FROM kasse_journal_events WHERE line = '2'")->fetch(PDO::FETCH_ASSOC);
    check((int)$savedCancel['price'] === 640 && (int)$savedCancel['event_type'] === 4, 'Stornobetrag oder Ereignistyp ist falsch');
    $withoutPayment = eventRow(12, 1, 'no-payment', [['cType' => 6, 'iIDItem' => 123, 'iQnt' => 1]]);
    check(events([$withoutPayment])[0]['price'] === null, 'Fehlende Zahlung muss NULL bleiben');
    $zeroPayment = eventRow(13, 1, 'zero-payment', [['cType' => 8, 'lPrezzo' => 0]]);
    check(events([$zeroPayment])[0]['price'] === 0, 'Nullzahlung muss von fehlender Zahlung unterscheidbar sein');
    $invalidPayment = eventRow(14, 1, 'bad-payment', [['cType' => 8, 'lPrezzo' => '1.50']]);
    expectFailure(fn() => events([$invalidPayment]), 'Ungültiger Zahlungsbetrag akzeptiert');
    $overflowPayment = eventRow(15, 1, 'overflow', [['cType' => 8, 'lPrezzo' => PHP_INT_MAX], ['cType' => 8, 'lPrezzo' => 1]]);
    expectFailure(fn() => events([$overflowPayment]), 'Überlaufender Zahlungsbetrag akzeptiert');
    $invalidDate = $sale;
    $invalidDate[1] = '31-02-2026 10:47:58';
    expectFailure(fn() => events([$invalidDate]), 'Ungültiger Zeitstempel akzeptiert');
    $invalidLine = $sale;
    $invalidLine[0] = '1x';
    expectFailure(fn() => events([$invalidLine]), 'Ungültige Ereignisnummer akzeptiert');
    $missingDate = fopen('php://temp', 'w+b');
    fputcsv($missingDate, ['LINE', 'TYPE', 'PAYLOAD'], ';', '"', '');
    rewind($missingDate);
    expectFailure(fn() => cashReadJournal($missingDate), 'Fehlende DATE_TIME-Spalte akzeptiert');
    fclose($missingDate);
    $bad = eventRow(3, 1, 'sale1', [['cType' => 6, 'iIDItem' => 123, 'iQnt' => 1]]);
    expectFailure(fn() => cashImport($db, events([$bad]), false), 'Geänderter Beleg akzeptiert');
    $missing = eventRow(4, 4, 'missing', $positions);
    expectFailure(fn() => cashImport($db, events([$missing]), false), 'Storno ohne Verkauf akzeptiert');
    $fraction = eventRow(5, 1, 'sale2', [['cType' => 6, 'iIDItem' => 123, 'iQnt' => 1.5]]);
    expectFailure(fn() => events([$fraction]), 'Bruchteilige Menge akzeptiert');
    $unknown = eventRow(6, 1, 'sale3', [['cType' => 9, 'iIDItem' => 123, 'iQnt' => 1]]);
    expectFailure(fn() => events([$unknown]), 'Unbekannter Positionstyp akzeptiert');
    $different = eventRow(7, 4, 'sale1', [['cType' => 6, 'iIDItem' => 123, 'iQnt' => 1]]);
    expectFailure(fn() => cashImport($db, events([$different]), false), 'Geänderter Storno akzeptiert');

    $messages = [];
    $report = static function (string $message, bool $warning) use (&$messages): void {
        $messages[] = [$message, $warning];
    };
    $stream = fopen('php://temp', 'w+b');
    fputcsv($stream, ['LINE', 'DATE_TIME', 'TYPE', 'PAYLOAD'], ';', '"', '');
    fputcsv($stream, [8, '16-12-2026 10:47:58', 3, json_encode(['Payload' => ['Track' => ['ROWS' => [['cType' => 6]]]]])], ';', '"', '');
    rewind($stream);
    check(cashReadJournal($stream, $report) === [], 'Unbekannter Ereignistyp wurde verarbeitet');
    fclose($stream);
    $unknownPlu = eventRow(9, 1, 'unknown', [['cType' => 6, 'iIDItem' => 999, 'iQnt' => 1]]);
    $knownPlu = eventRow(10, 1, 'known', [['cType' => 6, 'iIDItem' => 123, 'iQnt' => 11]]);
    cashImport($db, events([$unknownPlu, $knownPlu]), true, $report);
    check(count($messages) === 5 && $messages[0][1] && $messages[1][1] && $messages[2][1], 'Warnungen fehlen im Protokoll');
    check(str_contains($messages[3][0], 'Bestand -11') && $messages[4][0] === 'Testlauf: keine Änderungen gespeichert.', 'Buchung oder Testlauf fehlt im Protokoll');
    check((int)$db->query('SELECT stock FROM items WHERE id=1')->fetchColumn() === 10, 'Protokollierter Testlauf änderte Bestand');
    check((int)$db->query('SELECT COUNT(*) FROM kasse_journal_events')->fetchColumn() === 2, 'Testlauf speicherte Ereignisse');
    expectFailure(fn() => cashImport($db, events([$knownPlu, $missing]), false, $report), 'Fehlerhafter Import akzeptiert');
    check((int)$db->query('SELECT stock FROM items WHERE id=1')->fetchColumn() === 10, 'Fehlerhafter Import wurde nicht zurückgerollt');
    if (isset($argv[1])) {
        $f = cashJournalStream($argv[1]);
        try {
            $journal = cashReadJournal($f);
        } finally {
            fclose($f);
        }
        $lines = array_column($journal, null, 'line');
        check(count($journal) === 74, 'Beispieljournal: falsche Ereigniszahl');
        check($lines[42]['sale'] === $lines[75]['sale'] && $lines[42]['positions'] === $lines[75]['positions'], 'Beispieljournal: Storno nicht zugeordnet');
        check($lines[76]['sale'] !== $lines[42]['sale'], 'Beispieljournal: Ersatzverkauf falsch zugeordnet');
        $exampleDb = new TestDb();
        $exampleDb->exec("INSERT INTO items VALUES (1, 5701, 'Kleinteil', '', '', '1.00', '', 1000)");
        ob_start();
        cashImport($exampleDb, $journal, false);
        $stock = (int)$exampleDb->query('SELECT stock FROM items')->fetchColumn();
        cashImport($exampleDb, $journal, false);
        ob_end_clean();
        check($stock === (int)$exampleDb->query('SELECT stock FROM items')->fetchColumn(), 'Beispieljournal doppelt gebucht');
    }
    echo "Kassentests erfolgreich.\n";
} finally {
    unlink($smart);
    unlink($output);
}
