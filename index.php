<?php
/**
 * index.php - Item creation page.  Users can create a new item.
 */
require_once __DIR__ . "/src/App.php";
require_once __DIR__ . "/src/Upload.php";

$app = 'Produkte/index.php';
include __DIR__ . '/../../MkCommon/Include.php';

// ---- Submit wird im POST in index.php ausgewertet ----
// action "index.php"
// submit_category "changed"  - Category geaendert, Subcategory anpassen.
// submit_edit "save"         - Daten sichern.
// ------------------------------------------------------

// Init Vars
$item = [];		// New Item
$selected = []; // Selected from lists.
$barcodeError = '';

$log->info(__LINE__ . " $app ---------- Application -----------------");
$config_app = $init->getConfigFromFile('config-app');
$data = new App($db,$error,$config_app);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Handle new item creation

	if(isset($_POST['submit_edit']) && $_POST['submit_edit'] === 'save') {	// Save Item
		// $data->insertArtikel($post,$_FILES);
		try {
			$post['barcode_mode'] = 'generate';
			unset($post['barcode']);
			$data->insertArtikel($post,$file);
		} catch (InvalidArgumentException $e) {
			$barcodeError = $e->getMessage();
		} catch (Throwable $e) {
			$log->error('Artikeleingabe: ' . $e->getMessage());
			$barcodeError = $e instanceof RuntimeException && !($e instanceof PDOException) ? $e->getMessage() : 'Der Artikel konnte nicht gespeichert werden. Bitte die Anwendungsbetreuung informieren.';
		}
		if ($barcodeError !== '') {
			$item = $data->modifyChangedValues($post, $file);
			$selected['category'] = $item['category'] ?? '';
		}
	}
	if(isset($_POST['submit_category']) && $_POST['submit_category'] === 'changed') { // Change Category
		$selected['category'] = $_POST['category'];
		$item = $data->modifyChangedValues($_POST,$_FILES);
		$item['category'] = $_POST['category'];
	}
}

$log->info(__LINE__ . " $app ---------- Build Html -----------------");

// ---------- Get ENUMs from Database for select options. 
$enums = $data->getEnums($selected['category'],$config_app['subcategory']);
$log->debug(__LINE__ . " $app Enums: " . json_encode($enums));

$enum_cat = ['category','subcategory'];
$enum = ['gender','state'];
$item = $data->init_items($item);	// Errors "Undefined array key"

$button_name  = "Sichern";
$button_value = "save";
?>

<!-- ========================= HTML ========================= -->
<?php include __DIR__ . '/../../MkCommon/head.php' ?>
<table class="content">
    <tr><td class="title" colspan=2><h1>Einrichten</h1></td></tr>
<!-- ======================== Fehlerausgabe ======================================= -->
	<tr><td class="error" colspan=2 style="text-align:center;"><?php echo $error->getMessages(); ?></td></tr>
	<tr><td class="error" colspan=2 style="text-align:center;"><?php echo $error->getTable(); ?></td></tr>
	<?php if ($barcodeError !== '') { ?><tr><td class="error" colspan="2"><?php echo htmlspecialchars($barcodeError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td></tr><?php } ?>
<!-- ====================== Eingabe ========================= -->
	<tr><td colspan=2>
		<?php include 'src/edit.php' ?>
	</td></tr>
<!-- ======================================================== -->
</table>
<?php include __DIR__ . '/../../MkCommon/foot.php' ?>

