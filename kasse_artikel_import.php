<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur per Kommandozeile ausführen.\n");
}
require_once __DIR__ . '/src/CashRegister.php';

if ($argc !== 2) {
    fwrite(STDERR, "Aufruf: php kasse_artikel_import.php kasse/smartDATEI.csv\n");
    exit(1);
}
try {
    $db = cashDb();
    cashLock($db, ['kasse_artikel', 'kasse_artikel_import']);
    $count = cashImportArticles($db, $argv[1]);
    echo "$count Kassenartikel importiert.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Fehler: {$e->getMessage()}\n");
    exit(1);
}
