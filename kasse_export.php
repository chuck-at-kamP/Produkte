<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur per Kommandozeile ausführen.\n");
}
require_once __DIR__ . '/src/CashRegister.php';

if ($argc !== 3) {
    fwrite(STDERR, "Aufruf: php kasse_export.php kasse/smartDATEI.csv kasse/artikel.csv\n");
    exit(1);
}
try {
    $db = cashDb();
    cashLock($db, ['items']);
    $count = cashExport($db, $argv[1], $argv[2]);
    echo "$count Artikel exportiert: {$argv[2]}\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Fehler: {$e->getMessage()}\n");
    exit(1);
}
