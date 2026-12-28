<?php
declare(strict_types=1);
require_once __DIR__ . '/../../MkCommon/src/autoload.php';
require_once __DIR__ . '/src/CashDaily.php';

use MkCommon\Init;

$app = 'Produkte/kasse_tagesabschluss.php';
[$sess, $error, $db, $init] = Init::initialize($app);
$log = $GLOBALS['log'];
$user = $sess->getFullname();
$frame = $init->getConfigFromFile('config-frame-web');
header('Cache-Control: no-store');

$today = date('Y-m-d');
$year = $_GET['year'] ?? substr($today, 0, 4);
$month = $_GET['month'] ?? substr($today, 5, 2);
$day = $_GET['day'] ?? substr($today, 8, 2);
$failure = '';
$report = null;
try {
    $date = cashDailyDate($year, $month, $day);
    $report = cashDailyReport($db->getPdo(), $date);
} catch (InvalidArgumentException $e) {
    $failure = $e->getMessage();
} catch (Throwable $e) {
    $log->error('Tagesabschluss: ' . $e->getMessage());
    $failure = 'Die Journaldaten konnten nicht ausgewertet werden. Bitte die Anwendungsbetreuung informieren.';
}
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<?php include __DIR__ . '/../../MkCommon/head.php'; ?>
<main class="content">
    <h1>Tagesabschluss vergleichen</h1>
    <form method="get">
        <label for="year">Jahr:</label>
        <input id="year" name="year" type="number" min="1000" max="9999" required value="<?= $escape(is_string($year) ? $year : '') ?>">
        <label for="month">Monat:</label>
        <input id="month" name="month" type="number" min="1" max="12" required value="<?= $escape(is_string($month) ? $month : '') ?>">
        <label for="day">Tag:</label>
        <input id="day" name="day" type="number" min="1" max="31" required value="<?= $escape(is_string($day) ? $day : '') ?>">
        <button type="submit">Anzeigen</button>
    </form>
    <?php if ($failure !== ''): ?>
        <p class="error"><?= $escape($failure) ?></p>
    <?php elseif ($report !== null): ?>
        <p>Verkäufe werden addiert, Stornos abgezogen. Diese Auswertung belegt nicht die Vollständigkeit des Journals.</p>
        <?php if ($report['undated'] > 0): ?>
            <p class="error"><?= $report['undated'] ?> gespeicherte Ereignisse ohne Datum können keinem Tag zugeordnet werden. Alte Journale erneut importieren.</p>
        <?php endif; ?>
        <?php if ($report['incomplete'] > 0): ?>
            <p class="error"><?= $report['incomplete'] ?> Ereignisse ohne Betrag oder bekannten Ereignistyp fehlen in der Summe. Journal und Import prüfen.</p>
        <?php endif; ?>
        <?php if (!$report['rows']): ?><p>Für diesen Tag wurden keine Ereignisse gefunden.</p><?php endif; ?>
        <table class="data">
            <thead><tr><th>LINE</th><th>DATE_TIME</th><th>Preis</th></tr></thead>
            <tbody>
            <?php foreach ($report['rows'] as $row): ?>
                <tr>
                    <td><?= $row['line'] === null ? 'Nicht vorhanden' : $escape($row['line']) ?></td>
                    <td><?= $escape($row['date_time']) ?></td>
                    <td><?php if ($row['amount'] !== null): ?><?= $escape(cashDailyEuro($row['amount'])) ?><?= (string)$row['event_type'] === '4' ? ' (Storno)' : '' ?><?php elseif ($row['price'] !== null): ?><?= $escape(cashDailyEuro((int)$row['price'])) ?> (Typ unbekannt, nicht berücksichtigt)<?php else: ?>Kein Betrag<?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="2"><?= $report['incomplete'] || $report['undated'] ? 'Unvollständige Summe' : 'Summe' ?></th><th><?= $escape(cashDailyEuro($report['total'])) ?></th></tr></tfoot>
        </table>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/../../MkCommon/foot.php'; ?>
