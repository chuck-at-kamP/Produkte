<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur per Kommandozeile ausführen.\n");
}
require_once __DIR__ . '/src/CashRegister.php';

if ($argc < 2 || $argc > 3 || ($argc === 3 && $argv[2] !== '--dry-run')) {
    fwrite(STDERR, "Aufruf: php kasse_import.php kasse/ArchiveFiscal.zip [--dry-run]\n");
    exit(1);
}
try {
    $stream = cashJournalStream($argv[1]);
    try {
        $events = cashReadJournal($stream);
    } finally {
        fclose($stream);
    }
    $db = cashDb();
    cashLock($db, ['items', 'kasse_journal_events']);
    cashImport($db, $events, $argc === 3);
} catch (Throwable $e) {
    fwrite(STDERR, "Fehler: {$e->getMessage()}\n");
    exit(1);
}
