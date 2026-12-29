<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/CashDaily.php';

function assertDaily(bool $value, string $message): void
{
    if (!$value) throw new RuntimeException($message);
}
function rejectsDaily(callable $fn): void
{
    try { $fn(); } catch (InvalidArgumentException $e) { return; }
    throw new RuntimeException('Ungültiges Datum akzeptiert.');
}

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('CREATE TABLE kasse_journal_events (event_key TEXT, line TEXT, date_time TEXT, price INTEGER, event_type INTEGER)');
$stmt = $db->prepare('INSERT INTO kasse_journal_events VALUES (?, ?, ?, ?, ?)');
foreach ([
    ['a', '1', '2026-12-16 00:00:00', 12345, 1],
    ['b', '2', '2026-12-16 14:00:00', 2345, 4],
    ['c', '3', '2026-12-16 23:59:59', -100, 4],
    ['d', '4', '2026-12-17 00:00:00', 500, 1],
    ['e', '5', '2026-12-16 13:00:00', 300, null],
    ['f', '6', '2026-12-16 15:00:00', null, 1],
    ['g', null, null, 500, null],
] as $row) $stmt->execute($row);

assertDaily(cashDailyDate('2026', '12', '16') === '2026-12-16', 'Datum falsch.');
rejectsDaily(fn() => cashDailyDate('2026', '2', '29'));
rejectsDaily(fn() => cashDailyDate(['2026'], '12', '16'));
rejectsDaily(fn() => cashDailyDate('2026', '12', "1 OR 1=1"));
$report = cashDailyReport($db, '2026-12-16');
assertDaily(count($report['rows']) === 5 && $report['total'] === 9900, 'Tagesfilter oder Summe falsch.');
assertDaily($report['incomplete'] === 2 && $report['undated'] === 1, 'Unvollständige Ereignisse nicht erkannt.');
assertDaily(cashDailyEuro($report['total']) === '99,00 €' && cashDailyEuro(-2345) === '-23,45 €' && cashDailyEuro(PHP_INT_MIN) === '-92233720368547758,08 €', 'Cent falsch formatiert.');
$next = cashDailyReport($db, '2026-12-17');
assertDaily(count($next['rows']) === 1 && $next['total'] === 500, 'Tagesgrenze falsch.');
$empty = cashDailyReport($db, '2025-01-01');
assertDaily(!$empty['rows'] && $empty['total'] === 0 && $empty['undated'] === 1, 'Leerer Tag falsch behandelt.');
echo "Tagesabschluss-Tests erfolgreich.\n";
