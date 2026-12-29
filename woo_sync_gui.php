<?php
/**
 * Synchronisiert die Tabelle produkte.items nach WooCommerce (REST API v3).
 *
 * Aufruf:  php woo_sync.php [--dry-run] [--id=123]
 *
 * Konfiguration per Umgebungsvariablen:
 *   DB_HOST, DB_NAME (produkte), DB_USER, DB_PASS
 *   WC_URL             z.B. https://shop.example.de
 *   WC_KEY, WC_SECRET  WooCommerce > Einstellungen > Erweitert > REST-API (Lesen/Schreiben)
 *   IMAGE_BASE_URL     öffentliche URL, unter der die Bilder aus items.image erreichbar sind,
 *                      z.B. https://produkte.example.de/uploads/
 *   IMAGE_DIR          (optional) lokaler Ordner der Bilder, Standard: ./uploads
 *   WP_USER, WP_APP_PASS  (optional) WordPress-Benutzer + Application Password. Wenn gesetzt,
 *                      werden Bilder per POST /wp/v2/media hochgeladen und per "id" am Produkt
 *                      verknüpft; sonst wird IMAGE_BASE_URL als "src" verwendet. Für das Löschen
 *                      von Produktbildern werden diese Zugangsdaten ebenfalls benötigt.
 *
 * Produkte werden über die SKU ("item-<id>") erkannt. Nur online=1 und Bestand > 0 werden synchronisiert;
 * andere vorhandene Produkte werden samt nicht anderweitig verwendeter Produktbilder gelöscht.
 */

/*
if (PHP_SAPI !== 'cli') {
    exit("Nur per Kommandozeile ausführen.\n");
}

$opts   = getopt('', ['dry-run', 'id::']);
$dryRun = isset($opts['dry-run']);
$onlyId = isset($opts['id']) ? (int)$opts['id'] : null;
*/

$app = 'Produkte/woo_sync_gui.php';
include __DIR__ . '/../../MkCommon/Include.php';
$frame = $init->getConfigFromFile('config-frame-web');

$dryRun = false;
# echo "<h1> Config </h1>";
$config = include "/var/www/config/produkte/woo.php";
# echo json_encode($config) . "<br><hr>";

function cfg(string $k, ?string $default=null): string {
	global $config;
	# echo "Key: " . $k . "<br>";
    $v = $config[$k];
	# echo "Val: " . $v . "<br>";
    if ($v === null || $v === false || $v === '') {
        if ($default === null) {
        	echo "Fehlende Umgebungsvariable: $k\n";
        	exit(1);
        }
        return $default;
    }
    return $v;
}

$wcUrl   = rtrim(cfg('WC_URL'), '/');
$wcKey   = cfg('WC_KEY');
$wcSec   = cfg('WC_SECRET');
$imgBase = rtrim(cfg('IMAGE_BASE_URL', ''), '/');
$imgDir  = rtrim(cfg('IMAGE_DIR', __DIR__ . '/uploads'), '/');
$wpUser  = cfg('WP_USER', '');
$wpPass  = cfg('WP_APP_PASS', '');

function wc(string $method, string $path, array $query = [], ?array $body = null): array
{
    global $wcUrl, $wcKey, $wcSec;
    $url = $wcUrl . '/wp-json/wc/v3/' . $path . ($query ? '?' . http_build_query($query) : '');
    $ch  = curl_init($url);
    $opt = [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD        => "$wcKey:$wcSec",
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 120,
		// Aktiviert die Ueberpruefung des Server-Zertifikats
		CURLOPT_CAINFO         => "cert.crt",
		// HIER WAR DER FEHLER: Nutzen Sie CURLOPT_CAINFO fuer die Server-Validierung
		// CURLOPT_CAINFO => '/var/www/html/Produkte/cert.crt',
		// CURLOPT_SSL_VERIFYHOST => 2,
		// CURLOPT_SSL_VERIFYPEER => true, 
		CURLOPT_SSL_VERIFYHOST => 0,
		CURLOPT_SSL_VERIFYPEER => false,
		// CURLOPT_SSLCERT        => __DIR__ . '/cert.crt', # Pfad sollte absolut sein, sonst PROBLEME.
		// CURLOPT_SSLCERT        => 'cert.crt',
    ];
    if ($body !== null) {
        $opt[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE);
    }
    curl_setopt_array($ch, $opt);
    $res  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($res === false) {
        throw new RuntimeException('cURL: ' . curl_error($ch));
    }
    curl_close($ch);
    $data = json_decode($res, true);
    if ($code >= 400 || !is_array($data)) {
        throw new RuntimeException("HTTP $code bei $method $path: " . substr($res, 0, 300));
    }
    return $data;
}

// Lädt eine lokale Datei in die WordPress-Mediathek und liefert die Media-ID.
// Gibt null zurück, wenn die Datei fehlt (dann greift der Fallback über "src").
function uploadImage(string $file, bool $dry): ?int
{
    global $wcUrl, $wpUser, $wpPass;
    static $cache = [];
    if (isset($cache[$file])) {
        return $cache[$file];
    }
    if (!is_file($file)) {
        echo "Bilddatei nicht gefunden: $file\n";
        return null;
    }
    if ($dry) {
        return null;
    }
    $mime = mime_content_type($file) ?: 'application/octet-stream';
    $ch   = curl_init($wcUrl . '/wp-json/wp/v2/media');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD        => "$wpUser:$wpPass",
		CURLOPT_CAINFO => '/var/www/html/Produkte/cert.crt',
        CURLOPT_HTTPHEADER     => [
            'Content-Type: ' . $mime,
            'Content-Disposition: attachment; filename="' . basename($file) . '"',
        ],
        CURLOPT_POSTFIELDS     => file_get_contents($file),
        CURLOPT_TIMEOUT        => 120,
		CURLOPT_SSL_VERIFYHOST => 0,
		CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $res  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($res === false) {
        throw new RuntimeException('cURL: ' . curl_error($ch));
    }
    curl_close($ch);
    $data = json_decode($res, true);
    if ($code >= 400 || empty($data['id'])) {
        throw new RuntimeException("HTTP $code beim Bild-Upload: " . substr($res, 0, 300));
    }
    return $cache[$file] = (int)$data['id'];
}

// Löscht ein WordPress-Medium endgültig.
function deleteMedia(int $id): void
{
    global $wcUrl, $wpUser, $wpPass;
    $ch = curl_init($wcUrl . '/wp-json/wp/v2/media/' . $id . '?force=true');
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => 'DELETE',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD        => "$wpUser:$wpPass",
        CURLOPT_TIMEOUT        => 120,
        CURLOPT_CAINFO         => __DIR__ . '/cert.crt',
        // CURLOPT_SSL_VERIFYHOST => 2,
        // CURLOPT_SSL_VERIFYPEER => true,
		CURLOPT_SSL_VERIFYHOST => 0,
		CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $res  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($res === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('cURL beim Löschen des Bildes: ' . $error);
    }
    curl_close($ch);
    if ($code >= 400) {
        throw new RuntimeException("HTTP $code beim Löschen des Bildes $id: " . substr($res, 0, 300));
    }
}

// Prüft, ob ein anderes WooCommerce-Produkt dasselbe WordPress-Medium verwendet.
function imageUsedByAnotherProduct(int $mediaId, int $excludedProductId): bool
{
    for ($page = 1; ; $page++) {
        $products = wc('GET', 'products', ['per_page' => 100, 'page' => $page, 'status' => 'any']);
        foreach ($products as $product) {
            if ((int)($product['id'] ?? 0) === $excludedProductId) {
                continue;
            }
            foreach ($product['images'] ?? [] as $image) {
                if ((int)($image['id'] ?? 0) === $mediaId) {
                    return true;
                }
            }
        }
        if (count($products) < 100) {
            return false;
        }
    }
}

// Kategorie (ggf. mit Elternkategorie) suchen oder anlegen, Ergebnis wird gecacht.
function categoryId(string $name, int $parent = 0): int
{
    global $dryRun;
    static $cache = [];
    $key = "$parent|$name";
    if (isset($cache[$key])) {
        return $cache[$key];
    }
    $found = wc('GET', 'products/categories', ['search' => $name, 'per_page' => 100, 'parent' => $parent]);
    foreach ($found as $c) {
        if (mb_strtolower(html_entity_decode($c['name'])) === mb_strtolower($name)) {
            return $cache[$key] = (int)$c['id'];
        }
    }
    if ($dryRun) {
        return $cache[$key] = 0;
    }
    $new = wc('POST', 'products/categories', [], ['name' => $name, 'parent' => $parent]);
    return $cache[$key] = (int)$new['id'];
}

$pdo = new PDO(
    sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', cfg('DB_HOST', 'localhost'), cfg('DB_NAME', 'produkte')),
    cfg('DB_USER'),
    cfg('DB_PASS'),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$sql  = 'SELECT * FROM items' . ($onlyId ? ' WHERE id = ?' : '') . ' ORDER BY id';
$stmt = $pdo->prepare($sql);
$stmt->execute($onlyId ? [$onlyId] : []);

$stats = ['created' => 0, 'updated' => 0, 'deleted' => 0, 'failed' => 0];
?>

<?php include __DIR__ . '/../../MkCommon/head.php' ?>
<main class="content">
    <h1 style="padding-left:100px; padding-right:100px;"> WooCommerce Synchronisation </h1>
<center>
<pre style="width:80%; border:2px solid orange; background-color:lightgrey; padding:10px; text-align:left;">
<?php
foreach ($stmt as $it) {
    $sku = 'item-' . $it['id'];
    try {
        $existing = wc('GET', 'products', ['sku' => $sku]);
        $id = $existing[0]['id'] ?? null;

        if ((int)($it['online'] ?? 0) !== 1 || (int)$it['stock'] <= 0) {
            if (!$id) {
                echo "Übersprungen (offline/Bestand 0, nicht im Shop): $sku\n";
                continue;
            }
            if ($dryRun) {
                $imageCount = count($existing[0]['images'] ?? []);
                echo "DELETE $sku: {$it['name']} (Produktbilder: $imageCount)\n";
                continue;
            }

            $mediaIds = [];
            foreach ($existing[0]['images'] ?? [] as $image) {
                $mediaId = (int)($image['id'] ?? 0);
                if ($mediaId > 0 && !imageUsedByAnotherProduct($mediaId, (int)$id)) {
                    $mediaIds[] = $mediaId;
                }
            }
            if ($mediaIds && ($wpUser === '' || $wpPass === '')) {
                throw new RuntimeException('WP_USER und WP_APP_PASS werden zum Löschen der Produktbilder benötigt.');
            }

            wc('DELETE', "products/$id", ['force' => 'true']);
            foreach ($mediaIds as $mediaId) {
                deleteMedia($mediaId);
            }
            $stats['deleted']++;
            echo "Gelöscht: $sku {$it['name']} (Produktbilder: " . count($mediaIds) . ")\n";
            continue;
        }

        $cats = [];
        if (!empty($it['category'])) {
            $parent = categoryId($it['category']);
            $cats[] = ['id' => $parent];
            if (!empty($it['subcategory'])) {
                $cats[] = ['id' => categoryId($it['subcategory'], $parent)];
            }
        }
        if ((int)($it['offer'] ?? 0) === 1) {
            $cats[] = ['id' => categoryId('Angebote')];
        }

        $meta = [];
        foreach (['barcode', 'state', 'gender', 'cost', 'location_id'] as $f) {
            if ($it[$f] !== null && $it[$f] !== '') {
                $meta[] = ['key' => '_produkte_' . $f, 'value' => (string)$it[$f]];
            }
        }

        $product = [
            'name'              => $it['name'],
            'type'              => 'simple',
            'status'            => 'publish',
            'sku'               => $sku,
            'regular_price'     => number_format((float)$it['price'], 2, '.', ''),
            'short_description' => $it['short'],
            'description'       => $it['description'],
            'manage_stock'      => true,
            'stock_quantity'    => (int)$it['stock'],
            'categories'        => array_values(array_filter($cats, fn($c) => $c['id'] > 0)),
            'meta_data'         => $meta,
        ];

        // Bild nur beim Neuanlegen oder wenn noch keines gesetzt ist hochladen.
        if (($imgBase !== '' || $wpUser !== '') && $it['image'] !== '' && ($id === null || empty($existing[0]['images']))) {
            $mediaId = $wpUser !== '' ? uploadImage($imgDir . '/' . $it['image'], $dryRun) : null;
            if ($mediaId) {
                $product['images'] = [['id' => $mediaId]];
            } elseif ($imgBase !== '') {
                $product['images'] = [['src' => $imgBase . '/' . rawurlencode($it['image'])]];
            }
        }

        if ($dryRun) {
            echo ($id ? 'UPDATE' : 'CREATE') . " $sku: {$it['name']}\n";
            continue;
        }

        if ($id) {
            wc('PUT', "products/$id", [], $product);
            $stats['updated']++;
        } else {
            wc('POST', 'products', [], $product);
            $stats['created']++;
        }
        echo ($id ? 'Aktualisiert' : 'Angelegt') . ": $sku {$it['name']}\n";
    } catch (Throwable $e) {
        $stats['failed']++;
        echo "FEHLER $sku: " . $e->getMessage() . "\n";
    }
}
# exit($stats['failed'] ? 2 : 0);
?>

</pre>
</div>
<hr>
<?php
printf(
    "Fertig: %d angelegt, %d aktualisiert, %d gelöscht, %d fehlgeschlagen\n",
    $stats['created'],
    $stats['updated'],
    $stats['deleted'],
    $stats['failed']
);
?>
</main>
<?php include __DIR__ . '/../../MkCommon/foot.php' ?>

