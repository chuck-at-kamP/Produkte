<?php
declare(strict_types=1);

final class BarcodeValue
{
    public static function checkDigit(string $digits): string
    {
        if (!preg_match('/^[0-9]{12}$/D', $digits)) {
            throw new InvalidArgumentException('Ein EAN-13-Stamm muss genau 12 Ziffern enthalten.');
        }
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int)$digits[$i] * ($i % 2 === 0 ? 1 : 3);
        }
        return (string)((10 - $sum % 10) % 10);
    }

    public static function validate(string $barcode): string
    {
        if (!preg_match('/^[0-9]{13}$/D', $barcode)) {
            throw new InvalidArgumentException('Bitte einen 13-stelligen EAN-13-Barcode eingeben.');
        }
        if ($barcode[12] !== self::checkDigit(substr($barcode, 0, 12))) {
            throw new InvalidArgumentException('Die Prüfziffer des Barcodes ist ungültig.');
        }
        return $barcode;
    }

    public static function generate(int $id, string $category, string $subcategory, array $config): string
    {
        if ($id < 1 || $id > 999999) {
            throw new InvalidArgumentException('Für diesen Barcode muss die Artikel-ID zwischen 1 und 999999 liegen.');
        }
        $categories = $config['category'] ?? null;
        $subcategories = $config['subcategory'][$category] ?? null;
        if (!is_array($categories) || !is_array($subcategories)) {
            throw new InvalidArgumentException('Kategorie oder Unterkategorie ist nicht in der Barcode-Konfiguration enthalten.');
        }
        $cat = array_search($category, $categories, true);
        $sub = array_search($subcategory, $subcategories, true);
        if (!is_int($cat) || !is_int($sub) || $cat < 0 || $cat >= 99 || $sub < 0 || $sub >= 99) {
            throw new InvalidArgumentException('Kategorie oder Unterkategorie ist nicht in der Barcode-Konfiguration enthalten.');
        }
        $digits = sprintf('20%02d%02d%06d', $cat + 1, $sub + 1, $id);
        return $digits . self::checkDigit($digits);
    }
}
