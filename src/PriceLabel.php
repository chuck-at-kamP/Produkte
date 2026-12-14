<?php

class PriceLabelPdf extends TCPDF {
	public function Error($message) {
		throw new Exception('TCPDF: ' . $message);
	}
}

class PriceLabel {
	private static function text($html) {
		$html = preg_replace('~<\s*br\s*/?\s*>|</\s*(p|div|li|h[1-6])\s*>~i', "\n", (string)$html);
		return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
	}

	private static function barcode($value) {
		$value = (string)$value;
		if (!preg_match('/^\d{12,13}$/D', $value)) {
			throw new RuntimeException('Für dieses Produkt ist kein gültiger EAN-13-Barcode vorhanden.');
		}
		$sum = 0;
		for ($i = 0; $i < 12; $i++) {
			$sum += (int)$value[$i] * ($i % 2 === 0 ? 1 : 3);
		}
		$check = (10 - $sum % 10) % 10;
		if (strlen($value) === 13 && (int)$value[12] !== $check) {
			throw new RuntimeException('Die Prüfziffer des Barcodes ist ungültig.');
		}
		return substr($value, 0, 12) . $check;
	}

	public static function create($item, $format, $logo) {
		if (!in_array($format, ['a4', 'tag'], true)) {
			throw new InvalidArgumentException('Ungültiges Format.');
		}
		if (!is_file($logo) || !is_readable($logo)) {
			throw new RuntimeException('Das Logo für das Preisschild ist nicht verfügbar.');
		}
		if (!isset($item['price']) || !is_numeric($item['price'])) {
			throw new RuntimeException('Für dieses Produkt ist kein gültiger Preis vorhanden.');
		}
		$barcode = self::barcode($item['barcode'] ?? '');
		$isTag = $format === 'tag';
		$size = $isTag ? [80, 160] : 'A4';
		$margin = $isTag ? 5 : 15;
		$width = $isTag ? 70 : 180;
		$height = $isTag ? 160 : 297;
		$logoSize = $isTag ? 20 : 42;
		$baseFont = $isTag ? 11 : 20;

		// Reduce text only as far as legibility permits; never silently cut content.
		for ($font = $baseFont; $font >= 7; $font--) {
			$pdf = new PriceLabelPdf('P', 'mm', $size, true, 'UTF-8', false);
			$pdf->setPrintHeader(false);
			$pdf->setPrintFooter(false);
			$pdf->SetMargins($margin, $margin, $margin);
			$pdf->SetAutoPageBreak(true, $margin);
			$pdf->AddPage();
			if ($isTag) {
				$pdf->Circle(40, 4, 1.5);
				$pdf->SetY(7);
			}
			$pdf->Image($logo, ($isTag ? 80 : 210) / 2 - $logoSize / 2, $pdf->GetY(), $logoSize, $logoSize, 'JPEG');
			$pdf->SetY($pdf->GetY() + $logoSize + 3);
			foreach ([
				[$item['name'] ?? '', 'B', $font + 3],
				[$item['short'] ?? '', 'B', $font],
				[$item['description'] ?? '', '', $font],
				[number_format((float)$item['price'], 2, ',', '.') . ' €', 'B', $font + 4],
			] as [$text, $style, $fontSize]) {
				$pdf->SetFont('dejavusans', $style, $fontSize);
				$pdf->MultiCell($width, 0, self::text($text), 0, 'C', false, 1);
				$pdf->Ln($isTag ? 1 : 3);
			}
			$barcodeHeight = $isTag ? 18 : 28;
			if ($pdf->getNumPages() === 1 && $pdf->GetY() + $barcodeHeight <= $height - $margin) {
				$barcodeWidth = $isTag ? 50 : 70;
				$pdf->write1DBarcode($barcode, 'EAN13', ($isTag ? 80 : 210) / 2 - $barcodeWidth / 2, $pdf->GetY(), $barcodeWidth, $barcodeHeight, null, [
					'position' => '', 'border' => false, 'padding' => 'auto', 'stretch' => true,
					'fgcolor' => [0, 0, 0], 'bgcolor' => false,
					'text' => true, 'font' => 'dejavusans', 'fontsize' => $isTag ? 8 : 10,
				], 'N');
				return $pdf->Output('', 'S');
			}
		}
		throw new RuntimeException('Der Produkttext ist für dieses Format zu lang. Bitte ein größeres Format wählen oder den Text kürzen.');
	}
}
