<?php
/**
 * items.php - Item selection. Users can select existing items.
 */
require_once __DIR__ . "/src/App.php";

$app = 'Produkte/items.php';
include __DIR__ . '/../../MkCommon/Include.php';

$selected = [];
$items    = [];
$item     = [];

$config_app = $init->getConfigFromFile('config-app');
$data = new App($db,$error,$config_app);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

	[$items,$selected] = $data->filter($post);
	$log->info(__LINE__ . " $app Items: " . json_encode($items));

	$item = $data->getArtikel($post);
}
$log->info(__LINE__ . " $app ---------- Build Html -----------------");
// ---------- Get ENUMs from Database for select options. 
if(!isset($selected['category'])) { $selected['category'] = ''; }
$enums = $data->getEnums($selected['category'],$config_app['subcategory']);
$log->debug(__LINE__ . " $app Enums: " . json_encode($enums));

$enum = ['category','gender','subcategory','state'];
$item = $data->init_items($item);				// Errors "Undefined array key"
$selected = $data->init_selected($selected);
if(!isset($selected['stock_ja']) and !isset($selected['stock_no']) and !isset($selected['stock_all'])) $selected['stock_ja'] = true;

$enums = $data->getEnums($selected['category'],$config_app['subcategory']);
$log->debug(__LINE__ . " $app Enums: " . json_encode($enums));

?>

<!-- ========================= HTML ========================= -->
<?php include __DIR__ . '/../../MkCommon/head.php' ?>
<table class="content">
    <tr><td class="title" colspan=2><h1>Anzeigen</h1></td></tr>
	<!-- <tr><td colspan=2><a href="preisschild.php">Info- und Preisschild erstellen</a></td></tr> -->
<!-- ======================== Fehlerausgabe ======================================= -->
	<tr><td class="error" colspan=2 style="text-align:center;"><?php echo $error->getMessages(); ?></td></tr>
	<tr><td class="error" colspan=2 style="text-align:center;"><?php echo $error->getTable(); ?></td></tr>
<!-- ======================= Show ENUMs in Select-Option ============================ -->
	<tr><td class="filter">
		<?php include 'src/filter.php' ?>
	</td><td>
<!-- ====================== Bestehende Items auswählen ======================= -->
		<?php include 'src/select.php' ?>
	</td></tr>
<!-- ====================== Anzeige ========================= -->
	<tr><td class="anzeige" colspan=2>
		<?php include 'src/list.php' ?>
	</td></tr>
<!-- ====================== Anzeige Html ========================= -->
	<tr><td class="anzeige_html" colspan=2>
		<?php include 'src/present.php' ?>
	</td></tr>
<!-- ======================================================== -->
</table>
<?php include __DIR__ . '/../../MkCommon/foot.php' ?>

