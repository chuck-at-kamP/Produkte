<?php
declare(strict_types=1);

function cashDb(?array $config = null): PDO
{
    if ($config === null) {
        $user = getenv('DB_USER');
        $pass = getenv('DB_PASS');
        if ($user === false || $user === '' || $pass === false) {
            throw new RuntimeException('DB_USER und DB_PASS müssen gesetzt sein.');
        }
        $host = getenv('DB_HOST') ?: 'localhost';
        $name = getenv('DB_NAME') ?: 'produkte';
    } else {
        foreach (['dbhost', 'dbname', 'dbuser', 'dbpass'] as $key) {
            if (!isset($config[$key]) || !is_string($config[$key]) || ($key !== 'dbpass' && $config[$key] === '')) {
                throw new RuntimeException("Datenbankkonfiguration unvollständig: $key.");
            }
        }
        $host = $config['dbhost'];
        $name = $config['dbname'];
        $user = $config['dbuser'];
        $pass = $config['dbpass'];
    }
    $db = new PDO(
        sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $name),
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
    );
    $db->exec("SET SESSION sql_mode = CONCAT_WS(',', @@SESSION.sql_mode, 'STRICT_ALL_TABLES')");
    return $db;
}

function cashLock(PDO $db, array $tables): void
{
    if ($db->query("SELECT GET_LOCK('produkte_kasse', 10)")->fetchColumn() != 1) {
        throw new RuntimeException('Kassensperre konnte nicht erworben werden.');
    }
    $check = $db->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    foreach ($tables as $table) {
        $check->execute([$table]);
        if (strcasecmp((string)$check->fetchColumn(), 'InnoDB') !== 0) {
            throw new RuntimeException("Tabelle $table fehlt oder verwendet nicht InnoDB.");
        }
    }
}

function cashPlu($value): int
{
    $value = trim((string)$value);
    if (preg_match('/^[1-9][0-9]*$/D', $value)) {
        $digits = $value;
    } elseif (preg_match('/^[1-9][0-9]{0,2}(?:\.[0-9]{3})+$/D', $value)) {
        $digits = str_replace('.', '', $value);
    } else {
        throw new RuntimeException("Ungültige PLU: $value");
    }
    if (strlen($digits) > 10 || (float)$digits > 2147483647) {
        throw new RuntimeException("PLU außerhalb des Datenbankbereichs: $value");
    }
    return (int)$digits;
}

function cashReadSmart(string $path): array
{
    $f = fopen($path, 'rb');
    if ($f === false) {
        throw new RuntimeException("Kassendatei nicht lesbar: $path");
    }
    $items = [];
    $header = false;
    $columns = [];
    try {
        while (($row = fgetcsv($f, 0, ';', '"', '')) !== false) {
            $first = ltrim((string)($row[0] ?? ''), "\xEF\xBB\xBF");
            if ($first === '#PLU') {
                $expected = ['#PLU','GROUP','DEPT','DESCRIPTION','LONG_DESCRIPTION','KP_PLU_NOTES','PRICE_1','PRICE_2','PRICE_3','PRICE_4','PRICE_5','PRICE_6','PREFERED','ON_TDE','BARCODE'];
                $row[0] = $first;
                if ($header || array_slice($row, 0, 15) !== $expected) {
                    throw new RuntimeException('Unerwarteter oder doppelter PLU-Header.');
                }
                $header = true;
                $columns = $row;
                continue;
            }
            if (!$header) {
                continue;
            }
            if ($first === '') {
                if (count($row) === 1 && ($row[0] === null || $row[0] === '')) {
                    continue;
                }
                throw new RuntimeException('Artikelzeile ohne PLU in der Kassendatei.');
            }
            if ($first[0] === '#') {
                break;
            }
            if (count($row) < 15) {
                throw new RuntimeException('Unvollständige Artikelzeile in der Kassendatei.');
            }
            $plu = cashPlu($first);
            if (isset($items[$plu])) {
                throw new RuntimeException("Doppelte Kassen-PLU: $plu");
            }
            $items[$plu] = $row;
        }
    } finally {
        fclose($f);
    }
    if (!$header) {
        throw new RuntimeException('PLU-Header in der Kassendatei fehlt.');
    }
    return ['header' => $columns, 'articles' => $items];
}

function cashImportArticles(PDO $db, string $path): int
{
    $smart = cashReadSmart($path);
    $articles = $smart['articles'];
    $db->beginTransaction();
    try {
        $db->exec('DELETE FROM kasse_artikel');
        $insert = $db->prepare('INSERT INTO kasse_artikel (plu, original_plu, artikelgruppe, abteilung, beschreibung, langbeschreibung, notizen, preis_1, preis_2, preis_3, preis_4, preis_5, preis_6, bevorzugt, auf_kasse, barcode, weitere_felder) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($articles as $plu => $row) {
            $insert->execute([$plu, ...array_slice($row, 0, 15), json_encode(array_slice($row, 15), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
        }
        $db->exec('DELETE FROM kasse_artikel_import');
        $insertImport = $db->prepare('INSERT INTO kasse_artikel_import (id, artikelzahl, importiert_am, spalten) VALUES (1, ?, CURRENT_TIMESTAMP, ?)');
        $insertImport->execute([count($articles), json_encode($smart['header'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
        $db->commit();
    } finally {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
    }
    return count($articles);
}

function cashPriceCents($price): string
{
    $price = (string)$price;
    if (!preg_match('/^(0|[1-9][0-9]*)(?:\.([0-9]{1,2}))?$/D', $price, $m)) {
        throw new RuntimeException("Ungültiger Preis: $price");
    }
    return ltrim($m[1] . str_pad($m[2] ?? '', 2, '0'), '0') ?: '0';
}

function cashExport(PDO $db, string $output): int
{
    $dir = dirname($output);
    $tmp = tempnam($dir, '.artikel-');
    if ($tmp === false) {
        throw new RuntimeException("Ausgabeverzeichnis nicht beschreibbar: $dir");
    }
    try {
        $db->beginTransaction();
        $import = $db->query('SELECT artikelzahl FROM kasse_artikel_import WHERE id = 1')->fetchColumn();
        if ($import === false) {
            throw new RuntimeException('Noch kein Kassenartikelbestand importiert. Bitte zuerst eine vollständige smart-Datei importieren.');
        }
        $existing = [];
        foreach ($db->query('SELECT plu, barcode FROM kasse_artikel') as $article) {
            $existing[cashPlu($article['plu'])] = $article['barcode'];
        }
        if (count($existing) !== (int)$import) {
            throw new RuntimeException('Der gespeicherte Kassenartikelbestand ist unvollständig. Bitte die smart-Datei erneut importieren.');
        }
        $items = $db->query('SELECT id, plu, name, category, subcategory, price, barcode FROM items ORDER BY id FOR UPDATE')->fetchAll(PDO::FETCH_ASSOC);
        $used = $existing;
        $dbPlu = [];
        foreach ($items as $item) {
            if ($item['plu'] === null) {
                continue;
            }
            $plu = cashPlu($item['plu']);
            if (isset($dbPlu[$plu])) {
                throw new RuntimeException("PLU $plu ist in der Produktdatenbank mehrfach vergeben.");
            }
            $dbPlu[$plu] = true;
            if (isset($existing[$plu]) && $existing[$plu] !== '' && !empty($item['barcode']) && $existing[$plu] !== $item['barcode']) {
                throw new RuntimeException("Barcode-Konflikt für PLU $plu zwischen Kasse und Produktdatenbank.");
            }
            $used[$plu] = true;
        }
        $next = $used ? max(array_keys($used)) + 1 : 1;
        $update = $db->prepare('UPDATE items SET plu = ? WHERE id = ?');
        $out = fopen($tmp, 'wb');
        if ($out === false) {
            throw new RuntimeException('Temporäre Ausgabedatei nicht beschreibbar.');
        }
        try {
            $write = static function (array $row) use ($out): void {
                if (fputcsv($out, $row, ';', '"', '', "\r\n") === false) {
                    throw new RuntimeException('Fehler beim Schreiben der Artikeldatei.');
                }
            };
            $write(['#PLU','GROUP','DEPT','DESCRIPTION','LONG_DESCRIPTION','KP_PLU_NOTES','PRICE_1','PRICE_2','PRICE_3','PRICE_4','PRICE_5','PRICE_6','PREFERED','ON_TDE','BARCODE','']);
            foreach ($items as $item) {
                if ($item['plu'] === null) {
                    if ($next > 2147483647) {
                        throw new RuntimeException('Keine PLU oberhalb der vorhandenen PLUs verfügbar.');
                    }
                    $item['plu'] = $next++;
                    $update->execute([$item['plu'], $item['id']]);
                }
                $write([(string)$item['plu'], (string)$item['category'], (string)$item['subcategory'], (string)$item['name'], '', '', cashPriceCents($item['price']), '0', '0', '0', '0', '0', '0', '1', (string)$item['barcode'], '']);
            }
            if (!fflush($out)) {
                throw new RuntimeException('Fehler beim Abschließen der Artikeldatei.');
            }
        } finally {
            fclose($out);
        }
        $db->commit();
        if (!rename($tmp, $output)) {
            throw new RuntimeException('PLUs wurden gespeichert, aber die Ausgabedatei konnte nicht veröffentlicht werden. Export erneut ausführen.');
        }
        return count($items);
    } finally {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        if (is_file($tmp)) {
            unlink($tmp);
        }
    }
}

function cashJournalStream(string $path, ?string $format = null)
{
    if (($format ?? strtolower(pathinfo($path, PATHINFO_EXTENSION))) !== 'zip') {
        $stream = fopen($path, 'rb');
        if ($stream === false) {
            throw new RuntimeException("Journal nicht lesbar: $path");
        }
        return $stream;
    }
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('Für ZIP-Dateien wird die PHP-Erweiterung zip benötigt.');
    }
    $outer = new ZipArchive();
    if ($outer->open($path) !== true) {
        throw new RuntimeException("ZIP-Datei nicht lesbar: $path");
    }
    try {
        $names = [];
        for ($i = 0; $i < $outer->numFiles; $i++) {
            $stat = $outer->statIndex($i);
            if (strtolower(pathinfo($stat['name'], PATHINFO_EXTENSION)) === 'zip') {
                $names[] = $stat;
            }
        }
        if (count($names) !== 1 || $names[0]['size'] > 64 * 1024 * 1024) {
            throw new RuntimeException('Äußeres Archiv muss genau ein inneres ZIP bis 64 MiB enthalten.');
        }
        $bytes = $outer->getFromName($names[0]['name']);
        if ($bytes === false) {
            throw new RuntimeException('Inneres ZIP kann nicht gelesen werden.');
        }
    } finally {
        $outer->close();
    }
    $tmp = tempnam(sys_get_temp_dir(), 'kasse-zip-');
    if ($tmp === false) {
        throw new RuntimeException('Temporäre ZIP-Datei kann nicht angelegt werden.');
    }
    try {
        if (file_put_contents($tmp, $bytes) !== strlen($bytes)) {
            throw new RuntimeException('Inneres ZIP kann nicht zwischengespeichert werden.');
        }
        $inner = new ZipArchive();
        if ($inner->open($tmp) !== true) {
            throw new RuntimeException('Inneres ZIP kann nicht geöffnet werden.');
        }
        try {
            $stat = $inner->statName('Journal/journal.csv');
            if ($stat === false || $stat['size'] > 64 * 1024 * 1024) {
                throw new RuntimeException('Journal fehlt im inneren ZIP oder ist größer als 64 MiB.');
            }
            $bytes = $inner->getFromName('Journal/journal.csv');
            if ($bytes === false) {
                throw new RuntimeException('Journal kann nicht gelesen werden.');
            }
        } finally {
            $inner->close();
        }
    } finally {
        unlink($tmp);
    }
    $stream = fopen('php://temp/maxmemory:2097152', 'w+b');
    if ($stream === false || fwrite($stream, $bytes) !== strlen($bytes)) {
        throw new RuntimeException('Journal kann nicht zwischengespeichert werden.');
    }
    rewind($stream);
    return $stream;
}

function cashPositions(array $track, string $line): array
{
    if (!isset($track['ROWS']) || !is_array($track['ROWS'])) {
        throw new RuntimeException("Journalzeile $line: ROWS fehlt.");
    }
    $positions = [];
    foreach ($track['ROWS'] as $row) {
        if (!is_array($row) || !isset($row['cType'])) {
            throw new RuntimeException("Journalzeile $line: Position ohne cType.");
        }
        if ($row['cType'] === 7 || $row['cType'] === 8) {
            continue;
        }
        if ($row['cType'] !== 6) {
            throw new RuntimeException("Journalzeile $line: unbekannter Positionstyp {$row['cType']}.");
        }
        $plu = cashPlu($row['iIDItem'] ?? '');
        $qty = $row['iQnt'] ?? null;
        if (!is_int($qty) || $qty <= 0 || $qty > 2147483647 || ($positions[$plu] ?? 0) > 2147483647 - $qty) {
            throw new RuntimeException("Journalzeile $line: ungültige oder nicht ganzzahlige Menge für PLU $plu.");
        }
        $positions[$plu] = ($positions[$plu] ?? 0) + $qty;
    }
    ksort($positions, SORT_NUMERIC);
    return $positions;
}

function cashPaymentTotal(array $track, string $line): ?int
{
    $total = null;
    foreach ($track['ROWS'] as $row) {
        if ($row['cType'] !== 8) {
            continue;
        }
        $amount = $row['lPrezzo'] ?? null;
        if (!is_int($amount) ||
            ($amount > 0 && ($total ?? 0) > PHP_INT_MAX - $amount) ||
            ($amount < 0 && ($total ?? 0) < PHP_INT_MIN - $amount)) {
            throw new RuntimeException("Journalzeile $line: ungültiger Zahlungsbetrag lPrezzo.");
        }
        $total = ($total ?? 0) + $amount;
    }
    return $total;
}

function cashReadJournalAll($stream, ?callable $report = null): array
{
    $header = fgetcsv($stream, 0, ';', '"', '');
    if ($header === false) {
        throw new RuntimeException('Journal ist leer.');
    }
    $header[0] = ltrim($header[0], "\xEF\xBB\xBF");
    $map = array_flip($header);
    foreach (['LINE', 'DATE_TIME', 'TYPE', 'PAYLOAD'] as $column) {
        if (!isset($map[$column])) {
            throw new RuntimeException("Journalspalte $column fehlt.");
        }
    }
    $events = [];
    while (($row = fgetcsv($stream, 0, ';', '"', '')) !== false) {
        $line = $row[$map['LINE']] ?? '?';
        $type = $row[$map['TYPE']] ?? '';
        if (!isset($row[$map['PAYLOAD']])) {
            throw new RuntimeException("Journalzeile $line: PAYLOAD fehlt.");
        }
        $payload = json_decode($row[$map['PAYLOAD']], true, 512, JSON_THROW_ON_ERROR);
        $track = $payload['Payload']['Track'] ?? null;
        if ($type !== '1' && $type !== '4') {
            if (is_array($track) && !empty($track['ROWS'])) {
                cashReport("Warnung: Journalzeile $line (TYPE $type) enthält Positionen und wird nicht gebucht.", true, $report);
            }
            continue;
        }
        if (!is_array($track) || empty($track['FinalizeS_UID']) || empty($track['FinalizeUUID'])) {
            throw new RuntimeException("Journalzeile $line: Belegidentität fehlt.");
        }
        if ($type === '4' && (($track['ErasedRootInfo']['DescDocumento'] ?? '') !== 'Rechnungsstorno' || empty($track['ErasedRootInfo']['FinalizeUUID']))) {
            throw new RuntimeException("Journalzeile $line: unbekannter Storno.");
        }
        if (!is_string($line) || !preg_match('/^[0-9]{1,64}$/D', $line)) {
            throw new RuntimeException("Journalzeile $line: ungültige LINE.");
        }
        $dateValue = $row[$map['DATE_TIME']] ?? '';
        $date = DateTimeImmutable::createFromFormat('!d-m-Y H:i:s', $dateValue);
        if ($date === false || $date->format('d-m-Y H:i:s') !== $dateValue || (int)$date->format('Y') < 1000) {
            throw new RuntimeException("Journalzeile $line: ungültiger DATE_TIME-Zeitstempel.");
        }
        $positions = cashPositions($track, (string)$line);
        $price = cashPaymentTotal($track, $line);
        $identity = hash('sha256', json_encode([(string)$track['FinalizeS_UID'], (string)$track['FinalizeUUID']], JSON_THROW_ON_ERROR));
        $events[] = [
            'line' => $line, 'type' => $type, 'sale' => $identity,
            'key' => hash('sha256', $type . ':' . $identity),
            'fingerprint' => hash('sha256', json_encode([$positions, $type === '4' ? $track['ErasedRootInfo']['FinalizeUUID'] : null], JSON_THROW_ON_ERROR)),
            'positions' => $positions, 'price' => $price, 'date_time' => $date->format('Y-m-d H:i:s'),
			'payload' => $payload,
        ];
    }
    return $events;
}

function cashReadJournal($stream, ?callable $report = null): array
{
    $header = fgetcsv($stream, 0, ';', '"', '');
    if ($header === false) {
        throw new RuntimeException('Journal ist leer.');
    }
    $header[0] = ltrim($header[0], "\xEF\xBB\xBF");
    $map = array_flip($header);
    foreach (['LINE', 'DATE_TIME', 'TYPE', 'PAYLOAD'] as $column) {
        if (!isset($map[$column])) {
            throw new RuntimeException("Journalspalte $column fehlt.");
        }
    }
    $events = [];
    while (($row = fgetcsv($stream, 0, ';', '"', '')) !== false) {
        $line = $row[$map['LINE']] ?? '?';
        $type = $row[$map['TYPE']] ?? '';
        if (!isset($row[$map['PAYLOAD']])) {
            throw new RuntimeException("Journalzeile $line: PAYLOAD fehlt.");
        }
        $payload = json_decode($row[$map['PAYLOAD']], true, 512, JSON_THROW_ON_ERROR);
        $track = $payload['Payload']['Track'] ?? null;
        if ($type !== '1' && $type !== '4') {
            if (is_array($track) && !empty($track['ROWS'])) {
                cashReport("Warnung: Journalzeile $line (TYPE $type) enthält Positionen und wird nicht gebucht.", true, $report);
            }
            continue;
        }
        if (!is_array($track) || empty($track['FinalizeS_UID']) || empty($track['FinalizeUUID'])) {
            throw new RuntimeException("Journalzeile $line: Belegidentität fehlt.");
        }
        if ($type === '4' && (($track['ErasedRootInfo']['DescDocumento'] ?? '') !== 'Rechnungsstorno' || empty($track['ErasedRootInfo']['FinalizeUUID']))) {
            throw new RuntimeException("Journalzeile $line: unbekannter Storno.");
        }
        if (!is_string($line) || !preg_match('/^[0-9]{1,64}$/D', $line)) {
            throw new RuntimeException("Journalzeile $line: ungültige LINE.");
        }
        $dateValue = $row[$map['DATE_TIME']] ?? '';
        $date = DateTimeImmutable::createFromFormat('!d-m-Y H:i:s', $dateValue);
        if ($date === false || $date->format('d-m-Y H:i:s') !== $dateValue || (int)$date->format('Y') < 1000) {
            throw new RuntimeException("Journalzeile $line: ungültiger DATE_TIME-Zeitstempel.");
        }
        $positions = cashPositions($track, (string)$line);
        $price = cashPaymentTotal($track, $line);
        $identity = hash('sha256', json_encode([(string)$track['FinalizeS_UID'], (string)$track['FinalizeUUID']], JSON_THROW_ON_ERROR));
        $events[] = [
            'line' => $line, 'type' => $type, 'sale' => $identity,
            'key' => hash('sha256', $type . ':' . $identity),
            'fingerprint' => hash('sha256', json_encode([$positions, $type === '4' ? $track['ErasedRootInfo']['FinalizeUUID'] : null], JSON_THROW_ON_ERROR)),
            'positions' => $positions, 'price' => $price, 'date_time' => $date->format('Y-m-d H:i:s'),
        ];
    }
    return $events;
}

function cashReport(string $message, bool $warning, ?callable $report): void
{
    if ($report !== null) {
        $report($message, $warning);
    } elseif ($warning) {
        fwrite(STDERR, $message . "\n");
    } else {
        echo $message . "\n";
    }
}

function cashImport(PDO $db, array $events, bool $dryRun, ?callable $report = null): void
{
    $db->beginTransaction();
    try {
        $duplicates = $db->query('SELECT plu FROM items WHERE plu IS NOT NULL GROUP BY plu HAVING COUNT(*) > 1')->fetchColumn();
        if ($duplicates !== false) {
            throw new RuntimeException("PLU $duplicates ist in der Produktdatenbank mehrfach vergeben.");
        }
        $read = $db->prepare('SELECT fingerprint, positions, applied, price, line, date_time, event_type FROM kasse_journal_events WHERE event_key = ?');
        $insert = $db->prepare('INSERT INTO kasse_journal_events (event_key, fingerprint, positions, applied, price, line, date_time, event_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $fill = $db->prepare('UPDATE kasse_journal_events SET price = COALESCE(price, ?), line = COALESCE(line, ?), date_time = COALESCE(date_time, ?), event_type = COALESCE(event_type, ?) WHERE event_key = ?');
        $find = $db->prepare('SELECT id, stock FROM items WHERE plu = ? FOR UPDATE');
        $update = $db->prepare('UPDATE items SET stock = stock - ? WHERE id = ?');
        foreach ($events as $event) {
            $read->execute([$event['key']]);
            $previous = $read->fetch(PDO::FETCH_ASSOC);
            if ($previous) {
                if (!hash_equals($previous['fingerprint'], $event['fingerprint'])) {
                    throw new RuntimeException("Journalzeile {$event['line']}: bereits importierter Beleg wurde verändert.");
                }
                $event['event_type'] = $event['type'];
                foreach (['price', 'line', 'date_time', 'event_type'] as $field) {
                    if ($previous[$field] !== null && $event[$field] !== null && (string)$previous[$field] !== (string)$event[$field]) {
                        cashReport("Warnung: Zeile {$event['line']}: gespeichertes Feld $field weicht vom Journal ab; bisheriger Wert bleibt erhalten.", true, $report);
                    }
                }
                $fill->execute([$event['price'], $event['line'], $event['date_time'], $event['type'], $event['key']]);
                cashReport("Zeile {$event['line']}: bereits verarbeitet.", false, $report);
                continue;
            }
            $positionsJson = json_encode($event['positions'], JSON_THROW_ON_ERROR);
            $applied = [];
            if ($event['type'] === '4') {
                $read->execute([hash('sha256', '1:' . $event['sale'])]);
                $sale = $read->fetch(PDO::FETCH_ASSOC);
                if (!$sale || $sale['positions'] !== $positionsJson) {
                    throw new RuntimeException("Journalzeile {$event['line']}: ursprünglicher Verkauf fehlt oder Positionen stimmen nicht überein.");
                }
                $applied = json_decode($sale['applied'], true, 512, JSON_THROW_ON_ERROR);
                foreach ($applied as $id => $qty) {
                    $update->execute([-$qty, $id]);
                    if ($update->rowCount() !== 1) {
                        throw new RuntimeException("Storno: Produkt-ID $id existiert nicht mehr.");
                    }
                }
            } else {
                foreach ($event['positions'] as $plu => $qty) {
                    $find->execute([$plu]);
                    $item = $find->fetch(PDO::FETCH_ASSOC);
                    if (!$item) {
                        cashReport("Warnung: Zeile {$event['line']}: PLU $plu nicht in der Produktdatenbank; nicht gebucht.", true, $report);
                        continue;
                    }
                    if ((int)$item['stock'] < $qty) {
                        cashReport("Warnung: PLU $plu erhält einen negativen Bestand.", true, $report);
                    }
                    $update->execute([$qty, $item['id']]);
                    $applied[$item['id']] = $qty;
                    cashReport("Zeile {$event['line']}: PLU $plu, Bestand -$qty.", false, $report);
                }
            }
            $insert->execute([$event['key'], $event['fingerprint'], $positionsJson, json_encode($applied, JSON_THROW_ON_ERROR), $event['price'], $event['line'], $event['date_time'], $event['type']]);
            if ($event['type'] === '4') {
                cashReport("Zeile {$event['line']}: Rechnungsstorno gebucht.", false, $report);
            }
        }
        if ($dryRun) {
            $db->rollBack();
            cashReport("Testlauf: keine Änderungen gespeichert.", false, $report);
        } else {
            $db->commit();
            cashReport("Import gespeichert.", false, $report);
        }
    } finally {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
    }
}
