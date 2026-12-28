<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur per Kommandozeile ausführen.\n");
}
require_once __DIR__ . '/src/CashRegister.php';

if ($argc !== 2) {
    fwrite(STDERR, "Aufruf: php kasse_export.php kasse/artikel.csv\n");
    exit(1);
}
try {
    $db = cashDb();
    cashLock($db, ['items', 'kasse_artikel', 'kasse_artikel_import']);
    $count = cashExport($db, $argv[1]);
    echo "$count Artikel exportiert: {$argv[1]}\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Fehler: {$e->getMessage()}\n");
    exit(1);
}
