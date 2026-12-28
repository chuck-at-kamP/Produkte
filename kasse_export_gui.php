<?php
declare(strict_types=1);

require_once __DIR__ . '/../../MkCommon/src/autoload.php';
require_once __DIR__ . '/src/CashRegister.php';

use MkCommon\Init;

$app = 'Produkte/kasse_export_gui.php';
[$sess, $error, $db, $init] = Init::initialize($app);
$log = $GLOBALS['log'];
$user = $sess->getFullname();
$frame = $init->getConfigFromFile('config-frame-web');
header('Cache-Control: no-store');

if (isset($_GET['download'])) {
    $token = $_GET['download'];
    $export = $_SESSION['kasse_export_download'] ?? null;
    if (!is_string($token) || !is_array($export) ||
        !isset($export['token'], $export['contents']) ||
        !is_string($export['token']) || !is_string($export['contents']) ||
        !hash_equals($export['token'], $token)) {
        http_response_code(404);
        exit('Die Exportdatei ist nicht verfügbar. Bitte den Export erneut ausführen.');
    }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="artikel.csv"');
    header('Content-Length: ' . strlen($export['contents']));
    header('X-Content-Type-Options: nosniff');
    echo $export['contents'];
    exit;
}

$failure = '';
$count = null;
$downloadToken = null;
$submitted = $_SERVER['REQUEST_METHOD'] === 'POST';

if ($submitted) {
    $output = null;
    $exportStarted = false;
    try {
        if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            throw new RuntimeException('Keine Formulardaten empfangen. Bitte die PHP-Grenze post_max_size prüfen.');
        }
        $token = $_POST['csrf'] ?? '';
        if (!is_string($token) || !isset($_SESSION['kasse_export_csrf']) ||
            !hash_equals($_SESSION['kasse_export_csrf'], $token)) {
            throw new RuntimeException('Die Sitzung oder das Formular ist abgelaufen. Bitte Datei erneut auswählen.');
        }
        unset($_SESSION['kasse_export_csrf'], $_SESSION['kasse_export_download']);
        $file = $_FILES['smart'] ?? null;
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
        if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'csv') {
            throw new RuntimeException('Bitte eine smartTDE-Kassendatei im CSV-Format auswählen.');
        }
        $config = $init->getConfigFromFile('config-db');
        if (!is_array($config) || !isset($config['db']) || !is_array($config['db'])) {
            throw new RuntimeException('Die Datenbankkonfiguration der Anwendung ist unvollständig.');
        }
        $output = tempnam(sys_get_temp_dir(), 'kasse-export-');
        if ($output === false) {
            $output = null;
            throw new RuntimeException('Die temporäre Exportdatei konnte nicht angelegt werden.');
        }
        $exportDb = cashDb($config['db']);
        cashLock($exportDb, ['items']);
        $exportStarted = true;
        $count = cashExport($exportDb, $file['tmp_name'], $output);
        $contents = file_get_contents($output);
        if ($contents === false) {
            throw new RuntimeException('Die Exportdatei konnte nicht für den Download gelesen werden.');
        }
        $downloadToken = bin2hex(random_bytes(32));
        $_SESSION['kasse_export_download'] = ['token' => $downloadToken, 'contents' => $contents, 'count' => $count];
        $_SESSION['kasse_export_csrf'] = bin2hex(random_bytes(32));
        if (!session_write_close()) {
            throw new RuntimeException('Die Exportdatei konnte nicht in der Sitzung bereitgestellt werden.');
        }
    } catch (PDOException $e) {
        $log->error('Kassenexport: Datenbankfehler: ' . $e->getMessage());
        $failure = 'Datenbankfehler beim Export. Bitte die Anwendungsbetreuung informieren.';
    } catch (Throwable $e) {
        $log->error('Kassenexport: ' . $e->getMessage());
        $failure = $e->getMessage();
    } finally {
        if ($output !== null && is_file($output) && !unlink($output)) {
            $log->error('Kassenexport: Temporäre Exportdatei konnte nicht gelöscht werden.');
        }
    }
}

if (!$submitted && isset($_SESSION['kasse_export_download']['token'], $_SESSION['kasse_export_download']['count'])) {
    $downloadToken = $_SESSION['kasse_export_download']['token'];
    $count = $_SESSION['kasse_export_download']['count'];
}
if (session_status() === PHP_SESSION_ACTIVE && !isset($_SESSION['kasse_export_csrf'])) {
    $_SESSION['kasse_export_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['kasse_export_csrf'];
$escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<?php include __DIR__ . '/../../MkCommon/head.php'; ?>
<main class="content">
    <h1>Artikel für die Kasse exportieren</h1>
    <p>Aktuelle, vollständige smartTDE-Kassendatei (CSV) auswählen.</p>
    <p>Beim Export werden fehlende PLUs dauerhaft in der Produktdatenbank gespeichert.</p>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
        <label for="smart">Kassendatei:</label>
        <input type="file" id="smart" name="smart" accept=".csv" required>
        <button type="submit">Export</button>
    </form>
    <?php if ($submitted || $downloadToken !== null): ?>
        <h2>Exportprotokoll</h2>
        <?php if ($failure !== ''): ?>
            <p class="error">Fehler: <?= $escape($failure) ?></p>
            <?php if ($exportStarted): ?>
                <p>Neue PLUs können bereits gespeichert sein. Bitte Datenbank und Protokoll prüfen und den Export gegebenenfalls erneut ausführen.</p>
            <?php endif; ?>
        <?php else: ?>
            <p><?= $count ?> Artikel exportiert.</p>
            <p><a href="?download=<?= $escape($downloadToken) ?>">Artikeldatei herunterladen (artikel.csv)</a></p>
        <?php endif; ?>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/../../MkCommon/foot.php'; ?>
