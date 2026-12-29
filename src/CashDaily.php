<?php
declare(strict_types=1);

function cashDailyDate($year, $month, $day): string
{
    foreach ([$year, $month, $day] as $value) {
        if (!is_string($value) || !preg_match('/^[0-9]{1,4}$/D', $value)) {
            throw new InvalidArgumentException('Bitte ein gültiges Datum auswählen.');
        }
    }
    if ((int)$year < 1000 || (int)$year > 9999 || !checkdate((int)$month, (int)$day, (int)$year)) {
        throw new InvalidArgumentException('Bitte ein gültiges Datum auswählen.');
    }
    return sprintf('%04d-%02d-%02d', $year, $month, $day);
}

function cashDailyEuro(int $cents): string
{
    $digits = (string)$cents;
    $negative = str_starts_with($digits, '-');
    if ($negative) $digits = substr($digits, 1);
    $digits = str_pad($digits, 3, '0', STR_PAD_LEFT);
    return ($negative ? '-' : '') . substr($digits, 0, -2) . ',' . substr($digits, -2) . ' €';
}

function cashDailyReport(PDO $db, string $date): array
{
    $query = $db->prepare('SELECT line, date_time, price, event_type FROM kasse_journal_events WHERE date_time >= ? AND date_time <= ? ORDER BY date_time, line, event_key');
    $query->execute([$date . ' 00:00:00', $date . ' 23:59:59']);
    $rows = $query->fetchAll(PDO::FETCH_ASSOC);
    $total = 0;
    $incomplete = 0;
    foreach ($rows as &$row) {
        $row['amount'] = null;
        if ($row['price'] === null || !in_array((string)$row['event_type'], ['1', '4'], true)) {
            $incomplete++;
            continue;
        }
        $price = (int)$row['price'];
        if ((string)$price !== (string)$row['price']) {
            throw new RuntimeException('Ein gespeicherter Betrag liegt außerhalb des darstellbaren Bereichs.');
        }
        if ((string)$row['event_type'] === '4' && $price > 0) $price = -$price;
        if (($price > 0 && $total > PHP_INT_MAX - $price) ||
            ($price < 0 && $total < PHP_INT_MIN - $price)) {
            throw new RuntimeException('Die Tagessumme liegt außerhalb des darstellbaren Bereichs.');
        }
        $total += $price;
        $row['amount'] = $price;
    }
    unset($row);
    $undated = (int)$db->query('SELECT COUNT(*) FROM kasse_journal_events WHERE date_time IS NULL')->fetchColumn();
    return ['rows' => $rows, 'total' => $total, 'incomplete' => $incomplete, 'undated' => $undated];
}
