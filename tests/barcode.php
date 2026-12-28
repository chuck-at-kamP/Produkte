<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/BarcodeValue.php';

function assertBarcode(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

function rejectsBarcode(callable $fn, string $message): void
{
    try {
        $fn();
    } catch (InvalidArgumentException $e) {
        return;
    }
    throw new RuntimeException($message);
}

$config = [
    'category' => ['Kleidung', 'Kinder', 'Wohnen'],
    'subcategory' => ['Wohnen' => ['Polstermöbel', 'Wohnmöbel', 'Sonstige']],
];
assertBarcode(BarcodeValue::generate(123, 'Wohnen', 'Sonstige', $config) === '2003030001236', 'Generierter Barcode ist falsch.');
assertBarcode(BarcodeValue::validate('4006381333931') === '4006381333931', 'Gültiger EAN-13 abgelehnt.');
assertBarcode(BarcodeValue::validate('0000000000000') === '0000000000000', 'Führende Nullen gingen verloren.');
assertBarcode(strlen(BarcodeValue::generate(999999, 'Wohnen', 'Sonstige', $config)) === 13, 'Maximale ID ist ungültig.');
rejectsBarcode(fn() => BarcodeValue::validate('4006381333932'), 'Falsche Prüfziffer akzeptiert.');
rejectsBarcode(fn() => BarcodeValue::validate('400638133393'), 'Zu kurzer Barcode akzeptiert.');
rejectsBarcode(fn() => BarcodeValue::validate('400638133393a'), 'Nichtnumerischer Barcode akzeptiert.');
rejectsBarcode(fn() => BarcodeValue::generate(1000000, 'Wohnen', 'Sonstige', $config), 'Zu große ID akzeptiert.');
rejectsBarcode(fn() => BarcodeValue::generate(0, 'Wohnen', 'Sonstige', $config), 'ID null akzeptiert.');
rejectsBarcode(fn() => BarcodeValue::generate(1, 'Wohnen', 'Unbekannt', $config), 'Unbekannte Unterkategorie akzeptiert.');
rejectsBarcode(fn() => BarcodeValue::generate(1, 'Unbekannt', 'Sonstige', $config), 'Unbekannte Kategorie akzeptiert.');

class TCPDF {}
require_once __DIR__ . '/../src/PriceLabel.php';
$priceLabelBarcode = new ReflectionMethod(PriceLabel::class, 'barcode');
assertBarcode($priceLabelBarcode->invoke(null, '400638133393') === '4006381333931', 'Preisschild ergänzt Prüfziffer falsch.');
assertBarcode($priceLabelBarcode->invoke(null, '4006381333931') === '4006381333931', 'Preisschild verändert gültigen EAN-13.');
try {
    $priceLabelBarcode->invoke(null, '4006381333932');
} catch (RuntimeException $e) {
    echo "Barcode-Tests erfolgreich.\n";
    exit(0);
}
throw new RuntimeException('Preisschild akzeptiert ungültige Prüfziffer.');
