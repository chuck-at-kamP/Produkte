<?php
require_once __DIR__ . '/src/App.php';

$app = 'Produkte/preisschild.php';
include __DIR__ . '/../../MkCommon/Include.php';
$frame = $init->getConfigFromFile('config-frame-web');

$config_app = $init->getConfigFromFile('config-app');
$data = new App($db, $error, $config_app);
$selected = [];
$items = [];
$item = null;
$selectionError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	[$items, $selected] = $data->filter($post);
	if (isset($_POST['choose'])) {
		$id = filter_var($_POST['select_item'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		if ($id === false || $id === null) {
			$selectionError = 'Bitte ein Produkt auswählen.';
		} else {
			$result = $db->fetch('items_query', [$id]);
			if (($result['status'] ?? '') !== 'success') {
				$log->error('Preisschild: Produktabfrage fehlgeschlagen: ' . json_encode($result));
				$selectionError = 'Das Produkt konnte nicht geladen werden.';
			} elseif (empty($result['data']) || !is_array($result['data'])) {
				$selectionError = 'Das Produkt wurde nicht gefunden.';
			} else {
				$item = $result['data'];
			}
		}
	}
}

$selected = $data->init_selected($selected);
if (!$selected['stock_ja'] && !$selected['stock_no'] && !$selected['stock_all']) {
	$selected['stock_ja'] = true;
}
$enums = $data->getEnums($selected['category'], $config_app['subcategory']);
?>
<?php include __DIR__ . '/../../MkCommon/head.php' ?>
<table class="content">
	<tr><td class="title" colspan="2"><h1>Info- und Preisschild</h1></td></tr>
	<tr><td class="error" colspan="2"><?php echo $error->getMessages(); ?></td></tr>
	<tr><td class="error" colspan="2"><?php echo $error->getTable(); ?></td></tr>
	<?php if ($selectionError !== '') { ?>
	<tr><td class="error" colspan="2"><?php echo htmlspecialchars($selectionError, ENT_QUOTES, 'UTF-8'); ?></td></tr>
	<?php } ?>
	<tr><td><?php include __DIR__ . '/src/filter.php'; ?></td>
		<td><?php include __DIR__ . '/src/select.php'; ?></td></tr>
	<?php if ($item !== null) { ?>
	<tr><td colspan="2">
		<h2><?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?></h2>
		<p>PDF anzeigen:
			<a href="preisschild_pdf.php?id=<?php echo (int)$item['id']; ?>&amp;format=a4" target="_blank" rel="noopener">DIN A4</a>
			|
			<a href="preisschild_pdf.php?id=<?php echo (int)$item['id']; ?>&amp;format=tag" target="_blank" rel="noopener">Anhänger (80 × 160 mm)</a>
		</p>
	</td></tr>
	<?php } ?>
</table>
<?php include __DIR__ . '/../../MkCommon/foot.php' ?>
