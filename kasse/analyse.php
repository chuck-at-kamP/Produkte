<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur per Kommandozeile ausführen.\n");
}
require_once __DIR__ . '/../src/CashRegister.php';

if ($argc < 2 || $argc > 3 || ($argc === 3 && $argv[2] !== '--dry-run')) {
    fwrite(STDERR, "Aufruf: php analyse.php kasse/ArchiveFiscal.zip [--dry-run]\n");
    exit(1);
}
try {
    $stream = cashJournalStream($argv[1]);
    try {
        $events = cashReadJournalAll($stream);
    } finally {
        fclose($stream);
    }
	# $json = json_encode($events);
	# echo $json . "\n\n";
	$sum1 = 0;
	$sum2 = 0;
	$sum3 = 0;
	$remains = 0;
	$group  = [];
	foreach($events as $e) {
		# echo json_encode($e) . "\n";
		printf("%3d %2d %6d %s", $e['line'], $e['type'], $e['price'], $e['date_time']);
		echo "\n";
		if(isset($e['payload']['Payload']['Track']['ROWS'])) {
			$rows = $e['payload']['Payload']['Track']['ROWS'];
			$sum_single = 0;
			$prezzo_single = 0;
			foreach($rows as $r) {
				printf("\t%2d %6d %2d %6d ", $r['cType'], $r['iIDItem'], $r['iQnt'], $r['lPrezzo']);
				if($r['cType'] == 8) {
					$sum1 += $r['lPrezzo'];
					$prezzo_single = $r['lPrezzo'];
				}
				else { 
					printf("(%2d/%2d)", $r['IdTaxRec'], $r['IdTaxGroup']);
					$sum2 += $r['lPrezzo'];
					$sum_single += $r['lPrezzo'];
					$tax = $r['lPrezzo'] - $r['lPrezzoNoTax'];
					if(!isset($group[$r['sDesGroup']])) $group[$r['sDesGroup']] = [];
					if(!isset($group[$r['sDesGroup']]['nr'])) $group[$r['sDesGroup']]['nr'] = 0;
					$group[$r['sDesGroup']]['nr'] += $r['iQnt'];
					if(!isset($group[$r['sDesGroup']]['pr'])) $group[$r['sDesGroup']]['pr'] = 0;
					$group[$r['sDesGroup']]['pr'] += $r['lPrezzo'];
					if(!isset($group[$r['sDesGroup']]['pr_no_tax'])) $group[$r['sDesGroup']]['pr_no_tax'] = 0;
					$group[$r['sDesGroup']]['pr_no_tax'] += $r['lPrezzoNoTax'];
					if(!isset($group[$r['sDesGroup']]['tax'])) $group[$r['sDesGroup']]['tax'] = 0;
					$group[$r['sDesGroup']]['tax'] += $tax;
					if(!isset($group[$r['sDesGroup']][$r['sDes']]['nr'])) $group[$r['sDesGroup']][$r['sDes']]['nr'] = 0;
					$group[$r['sDesGroup']][$r['sDes']]['nr'] += $r['iQnt'];
					if(!isset($group[$r['sDesGroup']][$r['sDes']]['pr'])) $group[$r['sDesGroup']][$r['sDes']]['pr'] = 0;
					$group[$r['sDesGroup']][$r['sDes']]['pr'] += $r['lPrezzo'];
					if(!isset($group[$r['sDesGroup']][$r['sDes']][$r['iIDItem']]['nr'])) $group[$r['sDesGroup']][$r['sDes']][$r['iIDItem']]['nr'] = 0;
					$group[$r['sDesGroup']][$r['sDes']][$r['iIDItem']]['nr'] += $r['iQnt'];
					if(!isset($group[$r['sDesGroup']][$r['sDes']][$r['iIDItem']]['pr'])) $group[$r['sDesGroup']][$r['sDes']][$r['iIDItem']]['pr'] = 0;
					$group[$r['sDesGroup']][$r['sDes']][$r['iIDItem']]['pr'] += $r['lPrezzo'];
				}
				printf("%20s - ", $r['sDes']);
				if(isset($r['sDesGroup'])) printf("%s", $r['sDesGroup']);
				echo "\n";
			}
			print "\t-----------------------\n";
			print "\tSumme: " . $sum_single . "\n";
			print "\t-----------------------\n";
			if($sum_single != $prezzo_single) {
				# print "\t======= Fehler =====\n";
				# print var_dump($e,json_encode($e,JSON_NUMERIC_CHECK)) . "\n";
				# print var_dump($e) . "\n";
				# print_r($e['payload']['Payload']['Track']);
				# print "\t====================\n";
			}
		}
		if(isset($e['payload']['Payload']['Track'])) {
			$beleg = $e['payload']['Payload']['Track'];
			$sum3 += $beleg['lGrandTotale'];
			if(isset($beleg['lCashRemainder'])) $remains += $beleg['lCashRemainder'];
		}
	}
	print "\n============================================\n";
	print "Summe: lPrezzo=" . $sum1 . ", lPrezzo=" . $sum2 . ", lGrandTotale=" . $sum3 . ", lCashRemainder=" . $remains . "\n";
	$verify1 = $sum3 + $remains;
	print "Verify cash=$sum1, price=$sum3, remainder=$remains, verify(total+remainder)=$verify1\n";
	print "\n============================================\n";

	foreach($group as $k => $v) {
		if(isset($v['nr'])) {
			$brutto = $v['pr'];
			$netto  = $v['pr_no_tax'];
			$tax1 = $brutto * 0.07;
			$tax2 = $netto * 0.07;
			printf("%-25s nbr=%2d, price=%6d, tax=%6d, netto=%6d, (calc=%6d/%6d)\n", $k, $v['nr'], $v['pr'], $v['tax'], $v['pr_no_tax'], $tax1, $tax2);
		}
		else if(isset($v['pr'])) {
		}
		foreach($v as $k1 => $v1) {
			if(($k1 !== "nr") && ($k1 !== "pr") && ($k1 !== "tax") && ($k1 !== "pr_no_tax")) {
				printf(" - %-22s nbr=%2d, price=%6d\n", $k1, $v1['nr'], $v1['pr']);
			}
			$t = gettype($v1);
			# print "\tV1=" . $v1 . ", Type=$t\n";
			if($t !== "integer") {
			foreach($v1 as $k2 => $v2) {
				if(($k2 !== "nr") && ($k2 !== "pr")) printf(" - - %-20s nbr=%2d, price=%6d\n", $k2, $v2['nr'], $v2['pr']);
			}
			}
		}
	}
	
} catch (Throwable $e) {
    fwrite(STDERR, "Fehler: {$e->getMessage()}\n");
    exit(1);
}
