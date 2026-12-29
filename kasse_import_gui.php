<?php
declare(strict_types=1);

require_once __DIR__ . '/../../MkCommon/src/autoload.php';
require_once __DIR__ . '/src/CashRegister.php';

use MkCommon\Init;

$app = 'Produkte/kasse_import_gui.php';
[$sess, $error, $db, $init] = Init::initialize($app);
$log = $GLOBALS['log'];
$user = $sess->getFullname();
$frame = $init->getConfigFromFile('config-frame-web');
$messages = [];
$failure = '';
$submitted = $_SERVER['REQUEST_METHOD'] === 'POST';
$dryRun = isset($_POST['dry_run']);

if ($submitted) {
    try {
        if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            throw new RuntimeException('Keine Formulardaten empfangen. Bitte die PHP-Grenze post_max_size prüfen.');
        }
        $token = $_POST['csrf'] ?? '';
        if (!is_string($token) || !isset($_SESSION['kasse_import_csrf']) ||
            !hash_equals($_SESSION['kasse_import_csrf'], $token)) {
            throw new RuntimeException('Die Sitzung oder das Formular ist abgelaufen. Bitte Datei erneut auswählen.');
        }
        unset($_SESSION['kasse_import_csrf']);
        $file = $_FILES['journal'] ?? null;
        if (!is_array($file) || !isset($file['error']) || is_array($file['error'])) {
            throw new RuntimeException('Keine Datei empfangen. Bitte eine Datei auswählen und die Upload-Grenzen prüfen.');
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $uploadErrors = [
                UPLOAD_ERR_INI_SIZE => 'Die Datei überschreitet die PHP-Uploadgrenze.',
                UPLOAD_ERR_FORM_SIZE => 'Die Datei überschreitet die Formular-Uploadgrenze.',
                UPLOAD_ERR_PARTIAL => 'Die Datei wurde nur teilweise hochgeladen.',
                UPLOAD_ERR_NO_FILE => 'Bitte eine Datei auswählen.',
                UPLOAD_ERR_NO_TMP_DIR => 'Das temporäre Upload-Verzeichnis fehlt.',
                UPLOAD_ERR_CANT_WRITE => 'Die hochgeladene Datei konnte nicht gespeichert werden.',
                UPLOAD_ERR_EXTENSION => 'Eine PHP-Erweiterung hat den Upload abgebrochen.',
            ];
            throw new RuntimeException($uploadErrors[$file['error']] ?? 'Der Datei-Upload ist fehlgeschlagen.');
        }
        if (!isset($file['name'], $file['tmp_name'], $file['size']) ||
            !is_string($file['name']) || !is_string($file['tmp_name']) ||
            !is_int($file['size']) || !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Die hochgeladene Datei ist ungültig.');
        }
        if ($file['size'] > 64 * 1024 * 1024) {
            throw new RuntimeException('Die hochgeladene Datei darf höchstens 64 MiB groß sein.');
        }
        $format = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($format, ['csv', 'zip'], true)) {
            throw new RuntimeException('Bitte eine Journal-CSV oder ein Kassenarchiv im ZIP-Format auswählen.');
        }
        $report = static function (string $message, bool $warning) use (&$messages): void {
            $messages[] = ['text' => $message, 'warning' => $warning];
        };
        $stream = cashJournalStream($file['tmp_name'], $format);
        try {
            $events = cashReadJournal($stream, $report);
        } finally {
            fclose($stream);
        }
        $config = $init->getConfigFromFile('config-db');
        if (!is_array($config) || !isset($config['db']) || !is_array($config['db'])) {
            throw new RuntimeException('Die Datenbankkonfiguration der Anwendung ist unvollständig.');
        }
        $importDb = cashDb($config['db']);
        cashLock($importDb, ['items', 'kasse_journal_events']);
        cashImport($importDb, $events, $dryRun, $report);
    } catch (PDOException $e) {
        $log->error('Kassenimport: Datenbankfehler: ' . $e->getMessage());
        $failure = 'Datenbankfehler beim Import. Bitte die Anwendungsbetreuung informieren.';
    } catch (Throwable $e) {
        $log->error('Kassenimport: ' . $e->getMessage());
        $failure = $e->getMessage();
    }
}

if (!isset($_SESSION['kasse_import_csrf'])) {
    $_SESSION['kasse_import_csrf'] = bin2hex(random_bytes(32));
}
$escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<?php include __DIR__ . '/../../MkCommon/head.php'; ?>
<main class="content">
    <h1>Kassenjournal importieren</h1>
    <p>Ein Kassenarchiv (ZIP) oder eine entpackte Journaldatei (CSV) auswählen.</p>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= $escape($_SESSION['kasse_import_csrf']) ?>">
        <label for="journal">Datei:</label>
        <input type="file" id="journal" name="journal" accept=".zip,.csv" required>
        <label><input type="checkbox" name="dry_run" value="1" <?= !$submitted || $dryRun ? 'checked' : '' ?>> Testlauf (keine Änderungen speichern)</label>
        <button type="submit">Import</button>
    </form>
    <?php if ($submitted): ?>
        <h2>Importprotokoll</h2>
        <?php if ($failure !== ''): ?>
            <p class="error">Fehler: <?= $escape($failure) ?></p>
            <p>Der Import wurde nicht als erfolgreich bestätigt. Bei einem Datenbankfehler Bestand und Importprotokoll vor einem erneuten Versuch prüfen.</p>
        <?php endif; ?>
        <?php if ($messages): ?>
            <ul>
                <?php foreach ($messages as $message): ?>
                    <li<?= $message['warning'] ? ' class="error"' : '' ?>><?= $escape($message['text']) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/../../MkCommon/foot.php'; ?>
