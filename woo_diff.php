<?php
/**
 * Vergleicht Produkte aus der Tabelle items mit den WooCommerce-Produkten.
 * Aufruf im Browser; benötigt WC_URL, WC_KEY und WC_SECRET als Umgebungsvariablen.
 */

$app = 'Produkte/woo_diff.php';
include __DIR__ . '/../../MkCommon/Include.php';
$frame = $init->getConfigFromFile('config-frame-web');

function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function envValue(string $key): string
{
    $value = getenv($key);
    if ($value === false || $value === '') {
        throw new RuntimeException("Fehlende Umgebungsvariable: $key");
    }
    return $value;
}

function wcGet(string $url, string $key, string $secret, array $query): array
{
    $ch = curl_init($url . '?' . http_build_query($query));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD        => "$key:$secret",
        CURLOPT_HTTPAUTH       => CURLAUTH_BASIC,
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        CURLOPT_TIMEOUT        => 60,
		CURLOPT_CAINFO         => __DIR__ . "/cert.crt",
        // CURLOPT_SSL_VERIFYHOST => 2,
        // CURLOPT_SSL_VERIFYPEER => true,
		CURLOPT_SSL_VERIFYHOST => 0,
		CURLOPT_SSL_VERIFYPEER => false,
    ]);

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($response === false) {
        $message = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('WooCommerce-Verbindung fehlgeschlagen: ' . $message);
    }
    curl_close($ch);

    $data = json_decode($response, true);
    if ($status >= 400 || !is_array($data)) {
        throw new RuntimeException("WooCommerce-API antwortete mit HTTP $status.");
    }

    return $data;
}

function fetchWooProducts(string $baseUrl, string $key, string $secret): array
{
    $products = [];
    for ($page = 1; ; $page++) {
        $pageProducts = wcGet(
            $baseUrl . '/wp-json/wc/v3/products',
            $key,
            $secret,
            ['per_page' => 100, 'page' => $page, 'status' => 'any']
        );
        if (!array_is_list($pageProducts)) {
            throw new RuntimeException('Unerwartetes Antwortformat der WooCommerce-Produktliste.');
        }
        array_push($products, ...$pageProducts);
        if (count($pageProducts) < 100) {
            return $products;
        }
    }
}

function displayValue(mixed $value): string
{
    if (is_array($value)) {
        return $value ? implode(', ', array_map('strval', $value)) : '(leer)';
    }
    $value = (string)($value ?? '');
    return $value === '' ? '(leer)' : $value;
}

$differences = [];
$errorMessage = null;
$itemCount = 0;
$comparedCount = 0;
$config_app = $init->getConfigFromFile('config-app');
$config_db  = $init->getConfigFromFile('config-db');

try {
    $dbConfig = $config_db['db'];
    $wcConfig = $config_app['wc'];
    $pdo = new PDO(
        sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8mb4',
            $dbConfig['dbhost'],
            $dbConfig['dbname']
        ),
        $dbConfig['dbuser'],
        $dbConfig['dbpass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $items = $pdo->query('SELECT * FROM items ORDER BY id')->fetchAll();
    $itemCount = count($items);

    $baseUrl = rtrim($wcConfig['WC_URL'], '/');
    $wcKey = $wcConfig['WC_KEY'];
    $wcSecret = $wcConfig['WC_SECRET'];
    $wooProducts = fetchWooProducts($baseUrl, $wcKey, $wcSecret);

    $wooBySku = [];
    foreach ($wooProducts as $product) {
        $sku = (string)($product['sku'] ?? '');
		// $log->debug(__LINE__ . " $app Product item=" . $sku . "\ndata=" . json_encode($product) . "\n");
		$log->debug(__LINE__ . " $app Product item=" . $sku . ", name=" . $product['name'] );

		// chuck, die nur in WooCommerce vorhandenen Produkte wurden nicht angezeigt.
        //if (preg_match('/^item-\d+$/', $sku)) {
        //    $wooBySku[$sku] = $product;
        //}
        if (!empty($sku)) {
        	$wooBySku[$sku] = $product;
		}
    }

    $dbIds = [];
    foreach ($items as $item) {
        $dbIds[(string)$item['id']] = true;
        $sku = 'item-' . $item['id'];
        $product = $wooBySku[$sku] ?? null;
        $shouldExist = (int)($item['online'] ?? 0) === 1 && (int)$item['stock'] > 0;

        if (!$shouldExist) {
            if ($product !== null) {
                $differences[] = [
                    'id' => $item['id'],
                    'sku' => $sku,
                    'field' => 'WooCommerce-Produkt',
                    'database' => 'nicht vorhanden (offline oder Bestand 0)',
                    'woocommerce' => 'vorhanden (ID ' . ($product['id'] ?? '?') . ')',
                ];
            }
            continue;
        }

        if ($product === null) {
            $differences[] = [
                'id' => $item['id'],
                'sku' => $sku,
                'field' => 'WooCommerce-Produkt',
                'database' => 'vorhanden: ' . $item['name'],
                'woocommerce' => 'fehlt',
            ];
            continue;
        }
        $comparedCount++;

		// chuck, In WooCommerce sind die Beschreibungen in "<p>...</p>" eingebettet.
		//        ich entferne alle Html-Tags aus Kurzbeschreibung und Beschreibung.
		$item_short = rtrim(preg_replace('#\<(.*?)\>#', '', $item['short']));
		$prod_short = rtrim(preg_replace('#\<(.*?)\>#', '', $product['short_description']));
		$item_descr = rtrim(preg_replace('#\<(.*?)\>#', '', $item['description']));
		$prod_descr = rtrim(preg_replace('#\<(.*?)\>#', '', $product['description']));
		// $item_short = preg_replace('#\n#', '--', $item_short);
		// $prod_short = preg_replace('#\n#', '--', $prod_short);
		// $item_descr = preg_replace('#\n#', '--', $item_descr);
		// $prod_descr = preg_replace('#\n#', '--', $prod_descr);

		// chuck, replace one+ white spaces with one white space:
		$item_descr = preg_replace('#\s+#', ' ', $item_descr);
		$prod_descr = preg_replace('#\s+#', ' ', $prod_descr);
        $expectedFields = [
            'Name' => [(string)$item['name'], (string)($product['name'] ?? '')],
            'Preis' => [
                number_format((float)$item['price'], 2, '.', ''),
                ($product['regular_price'] ?? '') === ''
                    ? ''
                    : number_format((float)$product['regular_price'], 2, '.', ''),
            ],
			// chuck, In WooCommerce sind die Beschreibungen in "<p>...</p>" eingebettet.
            'Kurzbeschreibung' => [(string)$item_short, (string)($prod_short ?? '')],
            'Beschreibung' => [(string)$item_descr, (string)($prod_descr ?? '')],
            // 'Kurzbeschreibung' => [(string)$item['short'], (string)($product['short_description'] ?? '')],
            // 'Beschreibung' => [(string)$item['description'], (string)($product['description'] ?? '')],
            'Lagerverwaltung' => ['true', !empty($product['manage_stock']) ? 'true' : 'false'],
            'Bestand' => [(string)$item['stock'], (string)($product['stock_quantity'] ?? '')],
            'Status' => ['publish', (string)($product['status'] ?? '')],
        ];

        $expectedCategories = [];
        if (!empty($item['category'])) {
            $expectedCategories[] = (string)$item['category'];
            if (!empty($item['subcategory'])) {
                $expectedCategories[] = (string)$item['subcategory'];
            }
        }
        if ((int)($item['offer'] ?? 0) === 1) {
            $expectedCategories[] = 'Angebote';
        }
        $actualCategories = array_values(array_map(
            static fn(array $category): string => (string)($category['name'] ?? ''),
            $product['categories'] ?? []
        ));
        sort($expectedCategories, SORT_STRING);
        sort($actualCategories, SORT_STRING);
        $expectedFields['Kategorien'] = [$expectedCategories, $actualCategories];

        $expectedImage = basename((string)($item['image'] ?? ''));
        $wooImageUrl = (string)($product['images'][0]['src'] ?? '');
        $actualImage = $wooImageUrl !== '' ? rawurldecode(basename((string)parse_url($wooImageUrl, PHP_URL_PATH))) : '';
		// chuck, WooCommerce hat im Bildnamen "scaled", z.B. bild.jpg - bild-scaled.jpg
		$actualImage = str_replace("-scaled","",$actualImage);
        $expectedFields['Bild'] = [$expectedImage, $actualImage];

        $metaData = [];
        foreach ($product['meta_data'] ?? [] as $meta) {
            if (isset($meta['key'])) {
                $metaData[(string)$meta['key']] = (string)($meta['value'] ?? '');
            }
        }
        foreach (['barcode', 'state', 'gender', 'cost', 'location_id'] as $field) {
            $expected = $item[$field] ?? null;
            if ($expected !== null && $expected !== '') {
                $expectedFields['Meta: ' . $field] = [
                    (string)$expected,
                    $metaData['_produkte_' . $field] ?? '',
                ];
            }
        }

        foreach ($expectedFields as $field => [$expected, $actual]) {
			$log->debug(__LINE__ . " $app Compare expected=" . $expected . ", actual=" . $actual . "!");
            if ($expected !== $actual) {
				$log->debug(__LINE__ . " $app Not equal!");
                $differences[] = [
                    'id' => $item['id'],
                    'sku' => $sku,
                    'field' => $field,
                    'database' => displayValue($expected),
                    'woocommerce' => displayValue($actual),
                ];
            }
        }
    }

    foreach ($wooBySku as $sku => $product) {
        $dbId = substr($sku, strlen('item-'));
        if (!isset($dbIds[$dbId])) {
            $differences[] = [
                'id' => '—',
                'sku' => $sku,
                'field' => 'Datenbankprodukt',
                'database' => 'fehlt',
                'woocommerce' => ($product['name'] ?? '') . ' (ID ' . ($product['id'] ?? '?') . ')',
            ];
        }
    }
} catch (Throwable $exception) {
    $errorMessage = $exception->getMessage();
}
?>
<?php include __DIR__ . '/../../MkCommon/head.php' ?>
<main class="content">
    <h1>WooCommerce-Abgleich</h1>
    <?php if ($errorMessage !== null): ?>
        <p class="error"><?= h($errorMessage) ?></p>
    <?php else: ?>
        <p><?= h($itemCount) ?> Datenbankprodukte, <?= h($comparedCount) ?> aktive Produkte verglichen,
            <?= h(count($differences)) ?> Unterschiede.</p>
        <?php if ($differences === []): ?>
            <p>Keine Unterschiede gefunden.</p>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table class="data">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>SKU</th>
                            <th>Feld</th>
                            <th>Datenbank</th>
                            <th>WooCommerce</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($differences as $difference): ?>
                            <tr>
                                <td><?= h($difference['id']) ?></td>
                                <td><?= h($difference['sku']) ?></td>
                                <td><?= h($difference['field']) ?></td>
                                <td><?= h($difference['database']) ?></td>
                                <td><?= h($difference['woocommerce']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/../../MkCommon/foot.php' ?>

