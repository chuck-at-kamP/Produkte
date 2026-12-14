<?php
// Aufruf: TCPDF_PATH=/pfad/zu/tcpdf.php php tests/price_label.php
$tcpdf = getenv('TCPDF_PATH') ?: '/var/www/TCPDF-main/tcpdf.php';
require_once $tcpdf;
require_once __DIR__ . '/../src/PriceLabel.php';

$item = [
	'name' => 'Schöner Stuhl',
	'short' => 'Ein guter Stuhl',
	'description' => '<p>Aus Holz &amp; Metall.</p><p>Sehr bequem.</p>',
	'price' => '12.50',
	'barcode' => '010100000001',
];
$logo = __DIR__ . '/../html/logo-preisschild.jpg';

foreach (['a4' => [595.276, 841.89], 'tag' => [226.772, 453.543]] as $format => $size) {
	$pdf = PriceLabel::create($item, $format, $logo);
	if (substr($pdf, 0, 5) !== '%PDF-' ||
		!preg_match('~/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+([\d.]+)\s+([\d.]+)\s*\]~', $pdf, $box) ||
		abs((float)$box[1] - $size[0]) > 0.01 || abs((float)$box[2] - $size[1]) > 0.01 ||
		!preg_match('~/Type\s*/Pages\b[^>]*?/Count\s+1\b~', $pdf)) {
		throw new Exception("Ungültiges PDF oder Papierformat: $format");
	}
}

$formatted = array_replace($item, [
	'description' => '<p>Normal <em>kursiv</em> und <strong><em>fettkursiv</em></strong></p>'
		. '<ul><li>Erster Punkt</li><li>Zweiter Punkt</li></ul>'
		. '<tcpdf method="AddPage" params=""></tcpdf><img src="/nicht-vorhanden.png">',
]);
foreach (['a4', 'tag'] as $format) {
	$pdf = PriceLabel::create($formatted, $format, $logo);
	if (strpos($pdf, 'DejaVuSans-Oblique') === false ||
		strpos($pdf, 'DejaVuSans-BoldOblique') === false ||
		!preg_match('~/Type\s*/Pages\b[^>]*?/Count\s+1\b~', $pdf)) {
		throw new Exception("HTML-Formatierung oder Sicherheit fehlgeschlagen: $format");
	}
}

foreach ([
	['barcode' => ''],
	['barcode' => '0101000000012'],
	['price' => null],
	['description' => str_repeat('Ein langer Produkttext. ', 1000)],
	['description' => '<p><strong>' . str_repeat('Ein langer Produkttext. ', 1000) . '</strong></p>'],
] as $changed) {
	try {
		PriceLabel::create(array_replace($item, $changed), 'tag', $logo);
		throw new Exception('Ungültige Produktdaten wurden nicht abgewiesen.');
	} catch (RuntimeException $expected) {
		// Invalid data and text that does not fit must be reported.
	}
}

echo "Preisschild-Tests erfolgreich.\n";
