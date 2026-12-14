<?php
require_once __DIR__ . '/../../MkCommon/src/autoload.php';
use MkCommon\Init;

$app = 'Produkte/preisschild_pdf.php';
[$sess, $error, $db, $init] = Init::initialize($app);

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$format = $_GET['format'] ?? '';
if ($id === false || $id === null || !is_string($format) || !in_array($format, ['a4', 'tag'], true)) {
	http_response_code(400);
	exit('Ungültige Produkt-ID oder ungültiges Format.');
}

$result = $db->fetch('items_query', [$id]);
if (($result['status'] ?? '') !== 'success') {
	$GLOBALS['log']->error('Preisschild: Produktabfrage fehlgeschlagen: ' . json_encode($result));
	http_response_code(500);
	exit('Das Produkt konnte nicht geladen werden.');
}
if (empty($result['data']) || !is_array($result['data'])) {
	http_response_code(404);
	exit('Das Produkt wurde nicht gefunden.');
}
if (!is_file('/var/www/TCPDF-main/tcpdf.php')) {
	$GLOBALS['log']->error('Preisschild: TCPDF wurde nicht gefunden.');
	http_response_code(500);
	exit('Die PDF-Bibliothek ist nicht verfügbar.');
}

require_once '/var/www/TCPDF-main/tcpdf.php';
require_once __DIR__ . '/src/PriceLabel.php';

try {
	$pdf = PriceLabel::create($result['data'], $format, __DIR__ . '/html/logo-preisschild.jpg');
	header('Content-Type: application/pdf');
	header('Content-Disposition: inline; filename="preisschild-' . $id . '-' . $format . '.pdf"');
	header('X-Content-Type-Options: nosniff');
	echo $pdf;
} catch (RuntimeException $e) {
	$GLOBALS['log']->error('Preisschild: ' . $e->getMessage());
	http_response_code(422);
	header('Content-Type: text/plain; charset=UTF-8');
	echo $e->getMessage();
} catch (Exception $e) {
	$GLOBALS['log']->error('Preisschild: PDF-Erstellung fehlgeschlagen: ' . $e->getMessage());
	http_response_code(500);
	header('Content-Type: text/plain; charset=UTF-8');
	echo 'Das PDF konnte nicht erstellt werden.';
}
