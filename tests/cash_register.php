<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/CashRegister.php';

class TestDb extends PDO
{
    public function __construct()
    {
        parent::__construct('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->exec('CREATE TABLE items (id INTEGER PRIMARY KEY, plu INTEGER, name TEXT, category TEXT, subcategory TEXT, price TEXT, barcode TEXT, stock INTEGER)');
        $this->exec('CREATE TABLE kasse_journal_events (event_key TEXT PRIMARY KEY, fingerprint TEXT, positions TEXT, applied TEXT)');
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
    return [$line, 'date', $type, json_encode(['Payload' => ['Track' => $track]], JSON_THROW_ON_ERROR)];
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
    file_put_contents($smart, "#PLU;GROUP;DEPT;DESCRIPTION;LONG_DESCRIPTION;KP_PLU_NOTES;PRICE_1;PRICE_2;PRICE_3;PRICE_4;PRICE_5;PRICE_6;PREFERED;ON_TDE;BARCODE;\n6.014;x;x;x;;;;0;0;0;0;0;0;1;;\n\n#CLIENT;\n");
    $stream = cashJournalStream($smart, 'csv');
    check(str_starts_with((string)fgets($stream), '#PLU;'), 'CSV-Upload ohne Dateiendung nicht lesbar');
    fclose($stream);
    expectFailure(fn() => cashDb(['dbhost' => 'localhost']), 'Unvollständige Web-Datenbankkonfiguration akzeptiert');
    check(cashExport($db, $smart, $output) === 2, 'Exportanzahl falsch');
    check((int)$db->query('SELECT plu FROM items WHERE id=2')->fetchColumn() === 6015, 'Neue PLU falsch');
    $f = fopen($output, 'rb');
    $header = fgetcsv($f, 0, ';', '"', '');
    $first = fgetcsv($f, 0, ';', '"', '');
    $second = fgetcsv($f, 0, ';', '"', '');
    fclose($f);
    check($header[0] === '#PLU' && $first[6] === '1230' && $second[0] === '6015' && $second[6] === '99' && $second[14] === '987654321', 'Exportfelder falsch');
    check(cashPlu('3.115') === 3115, 'PLU-Format falsch');
    expectFailure(fn() => cashPlu('3.11'), 'Ungültige PLU akzeptiert');

    $positions = [['cType' => 6, 'iIDItem' => 123, 'iQnt' => 2], ['cType' => 8, 'iIDItem' => 123, 'iQnt' => 100]];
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
    ob_start();
    cashImport($db, events([$cancel]), false);
    cashImport($db, events([$cancel]), false);
    ob_end_clean();
    check((int)$db->query('SELECT stock FROM items WHERE id=1')->fetchColumn() === 10, 'Storno falsch gebucht');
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
    fputcsv($stream, ['LINE', 'TYPE', 'PAYLOAD'], ';', '"', '');
    fputcsv($stream, [8, 3, json_encode(['Payload' => ['Track' => ['ROWS' => [['cType' => 6]]]]])], ';', '"', '');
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
