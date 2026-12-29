<?php
/**
 * stock.php - Show and change fields "offer", "online" and "stock" in a list.
 */
require_once __DIR__ . "/src/App.php";

$app = 'Produkte/stock.php';
include __DIR__ . '/../../MkCommon/Include.php';
$frame = $init->getConfigFromFile('config-frame-web');

$selected = [];
$items    = [];
$item     = [];

$config_app = $init->getConfigFromFile('config-app');
$data = new App($db,$error,$config_app);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

	if(isset($_POST['submit_edit']) && $_POST['submit_edit'] === 'change') {
		$data->updateList($_POST,$_FILES);
	}

	[$items,$selected] = $data->filter($post);
	$log->debug(__LINE__ . " $app Items: " . json_encode($items));
}
$log->info(__LINE__ . " $app ---------- Build Html -----------------");
// ---------- Get ENUMs from Database for select options. 
$enum = ['category','gender','subcategory','state'];
$item = $data->init_items($item);				// Errors "Undefined array key"
$selected = $data->init_selected($selected);
if(!isset($selected['stock_ja']) and !isset($selected['stock_no']) and !isset($selected['stock_all'])) $selected['stock_ja'] = true;

$enums = $data->getEnums($selected['category'],$config_app['subcategory']);
$log->debug(__LINE__ . " $app Enums: " . json_encode($enums));

$button_value = "change";
$button_name = "Ändern";
$log->debug(__LINE__ . " $app User: $user");
?>

<!-- ========================= HTML ========================= -->
<?php include __DIR__ . '/../../MkCommon/head.php' ?>
<table class="content">
    <tr><td class="title" colspan=2><h1>Bestand</h1></td></tr>
<!-- ======================== Fehlerausgabe ======================================= -->
	<tr><td class="error" colspan=2 style="text-align:center;"><?php echo $error->getMessages(); ?></td></tr>
	<tr><td class="error" colspan=2 style="text-align:center;"><?php echo $error->getTable(); ?></td></tr>
<!-- ======================= Show ENUMs in Select-Option ============================ -->
	<tr><td class="filter">
		<?php include 'src/filter.php' ?>
	</td></tr>
<!-- ====================== Bestehende Items auswählen ======================= -->
	<tr><td colspan=2>
	<form method="post" id="edit-form" action="<?php echo $action;?>" onSubmit="beforeSubmit()" enctype="multipart/form-data">
   		<input type="hidden" name="action" id="action" value="<?php echo $action; ?>">
	<table class=data style="text-align:right;">
	<tr style="text-align:center;"><th>Id</th><th>Name</th><th>Bestand</th><th>Verkauft</th><th>Angebot</th><th>Online</th></tr>
	<?php
	foreach($items as $item) {
		echo "<tr style='text-align:right;'>";
		echo "<td>" . $item['id'];
   		echo "<input type=\"hidden\" name=\"id_" . $item['id'] . "\" value=\"" . $item['id'] . "\">";
		echo "</td>";
		echo "<td>" . $item['name'] . "</td>";
		echo "<td><input type=\"number\" name=\"stock_" . $item['id'] . "\" size=\"7\" value=\"" . $item['stock'] . "\" onChange=\"add('stock_" . $item['id'] . "')\"></td>";
		echo "<td><input type=\"number\" name=\"sold_" . $item['id'] . "\" size=\"7\" value=\"" . $item['sold'] . "\" onChange=\"add('sold_" . $item['id'] . "')\"></td>";

		$check = 'checked="checked"';

	/*
		$idjo="offer_ja_" . $item['id'];
		$idno="offer_no_" . $item['id'];
		$idname="offer_" . $item['id'];

		echo "<td>";
		echo "<input type=\"radio\" id=\"".$idname."\" name=\"".$idname."\" value=\"1\" onChange=\"add('".$idname."')\""; 
		if($item['offer']) echo $check; echo ">";
		echo "<label for=\"".$idjo."\">Ja</label>";

		echo "<input type=\"radio\" id=\"".$idname."\" name=\"".$idname."\" value=\"0\" onChange=\"add('".$idname."')\""; 
		if(!$item['offer']) echo $check; echo ">";
		echo "<label for=\"".$idno."\">Nein</label></td>";

		$idjo="online_ja_" . $item['id'];
		$idno="online_no_" . $item['id'];
		$idname="online_" . $item['id'];

		echo "<td><input type=\"radio\" id=\"".$idname."\" name=\"".$idname."\" value=\"1\" onChange=\"add('".$idname."')\""; 
		if($item['online']) echo $check; echo ">";
		echo "<label for=\"".$idjo."\">Ja</label>";

		echo "<input type=\"radio\" id=\"".$idname."\" name=\"".$idname."\" value=\"0\" onChange=\"add('".$idname."')\""; 
		if(!$item['online']) echo $check; echo ">";
		echo "<label for=\"".$idno."\">Nein</label></td>";

		echo "</tr>";
		echo "<tr>";
		echo "<td></td><td></td><td></td><td></td>";
	*/

		$check = 'checked';
		$log->debug(__LINE__ . " $app Id=" . $item['id'] . ", Offer=" . $item['offer'] . ", Online=" . $item['online']);
		$id="offer_" . $item['id'];
		echo "<td><input type=\"checkbox\" id=\"".$id."\" name=\"".$id."\" onClick=\"add('".$id."');check('".$id."');\" ";
		if(isset($item['offer']) AND $item['offer'] === 1) {
 			echo "value=\"1\" " . $check;
		} else {
 			echo "value=\"0\"";
		}
		echo "></td>";
		$id="online_" . $item['id'];
		echo "<td><input type=\"checkbox\" id=\"".$id."\" name=\"".$id."\" onClick=\"add('".$id."');check('".$id."');\" ";
		if(isset($item['online']) AND $item['online'] === 1) {
 			echo "value=\"1\" " . $check;
		} else {
 			echo "value=\"0\"";
		}
		echo "></td>";
		echo "</tr>";
	}
	?>
	</table>
	</td></tr>
	<tr><td class="button" colspan=4>
		<button type="submit" name="submit_edit" value="<?php echo $button_value;?>"><?php echo $button_name;?></button>
	</form>
	</td></tr>
<!-- ======================================================== -->
</table>
<?php include __DIR__ . '/../../MkCommon/foot.php' ?>

