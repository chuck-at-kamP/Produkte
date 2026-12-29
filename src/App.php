<?php
require_once '/var/www/MkCommon/src/autoload.php';
require_once __DIR__ . "/Upload.php";
require_once __DIR__ . "/BarcodeValue.php";
use MkCommon\Logger;
use MkCommon\Barcode;
use MkCommon\DBT;
use MkCommon\Error;

class App {

	private $db;
	private $err;
	private $config;

	public function __construct($db,$err,$config) {
		$this->db     = $db;
		$this->err    = $err;
		$this->config = $config;
	}

	public function init_items($item) {
		$item['id']          = $item['id']??null;
		$item['state']       = $item['state']??null;
		$item['gender']      = $item['gender']??null;
		$item['category']    = $item['category']??null;
		$item['subcategory'] = $item['subcategory']??null;
		$item['name']        = $item['name']??null;
		$item['short']       = $item['short']??null;
		$item['description'] = $item['description']??null;
		$item['image']       = $item['image']??null;
		$item['barcode']     = $item['barcode']??null;
		$item['price']       = $item['price']??null;
		$item['cost']        = $item['cost']??null;
		$item['stock']       = $item['stock']??null;
		$item['sold']        = $item['sold']??null;
		$item['user_id']     = $item['user_id']??null;
		$item['created_at']  = $item['created_at']??null;
		$item['updated_at']  = $item['updated_at']??null;
		return $item;
	}
	public function init_selected($selected) {
		$selected['stock_no']    = $selected['stock_no']??null;
		$selected['stock_ja']    = $selected['stock_ja']??null;
		$selected['stock_all']   = $selected['stock_all']??null;
		$selected['category']    = $selected['category']??null;
		$selected['subcategory'] = $selected['subcategory']??null;
		$selected['select_item'] = $selected['select_item']??null;
		return $selected;
	}

	public function filter($post) {
		$db = $this->db;
		$error = $this->err;
		$items = [];
		$selected = $this->init_selected([]);
		if(isset($post['category'])) { $selected['category'] = $post['category']; }
		if(isset($post['subcategory'])) { $selected['subcategory'] = $post['subcategory']; }
		if(isset($post['select_item'])) { $selected['select_item'] = $post['select_item']; }
		if(isset($post['in_stock'])) {	// i.e. "stock_ja"
			$val = $post['in_stock'];	// $val = "stock_ja"
			$selected[$val] = true;		// $selected['stock_ja'] = true;
		} else {
			$selected['stock_ja'] = true;	// Default "stock_ja"
		}
		if(isset($post['filter']) && $post['filter'] === "search") {
			$message = "Suchen: Filter '" . $selected['category'] . "' und '" . $selected['subcategory'] . "'";
			$ret = [];
			if($selected['stock_all']) {
				$ret = $db->fetch('items_filter_all', [$selected['category'],$selected['subcategory']]); // Get all items
				$ret['message'] = $message . "!";
			}
			else if($selected['stock_ja']) {
				$ret = $db->fetch('items_filter_stock', [$selected['category'],$selected['subcategory']]); // Get all items
				$ret['message'] = $message . " mit Bestand!";
			}
			else if($selected['stock_no']) {
				$ret = $db->fetch('items_filter_no_stock', [$selected['category'],$selected['subcategory']]); // Get all items
				$ret['message'] = $message . " ohne Bestand!";
			}
			$items = $ret['data'];
			if(gettype($items) == 'array') {
				$len = count($items);
				$ret['message'] .= " Gefunden $len Artikel gefunden.";
			} else {
				Logger::error(__LINE__ . " App::filter() - Items are not array " . json_encode($items));
			}
			$error->set(__LINE__, $ret);
		}
		return [$items,$selected];
	}

	public function insertArtikel($post,$file) {
		$config = $this->config;
		Logger::debug(__LINE__ . " App::insertArtikel() - Item ändern, ==============================================");
		Logger::debug(__LINE__ . " App::insertArtikel() - Item ändern, POST=" . json_encode($post) . ", FILES=" . json_encode($file));
		$mode = $post['barcode_mode'] ?? 'generate';
		if (!in_array($mode, ['generate', 'scan'], true)) {
			throw new InvalidArgumentException('Bitte eine gültige Barcode-Auswahl treffen.');
		}
		$barcode = null;
		if ($mode === 'scan') {
			if (!isset($post['barcode']) || !is_string($post['barcode'])) {
				throw new InvalidArgumentException('Bitte einen 13-stelligen EAN-13-Barcode eingeben.');
			}
			$barcode = BarcodeValue::validate(trim($post['barcode']));
		}
		$changed_values = $this->modifyChangedValues($post,$file);
		unset($changed_values['barcode'], $changed_values['barcode_mode']);
		if($changed_values) {
			$pdo = $this->db->getPdo();
			if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
				$engine = $pdo->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'items'")->fetchColumn();
				if (strcasecmp((string)$engine, 'InnoDB') !== 0) {
					throw new RuntimeException('Die Artikeltabelle fehlt oder verwendet nicht InnoDB.');
				}
			}
			$folder = $config['bar'] ?? '';
			if (!is_string($folder) || !is_dir($folder) || !is_writable($folder)) {
				throw new RuntimeException('Das Barcode-Verzeichnis ist nicht verfügbar oder nicht beschreibbar.');
			}
			$tempDir = $folder . '/.barcode-' . bin2hex(random_bytes(16));
			if (!mkdir($tempDir, 0700)) {
				throw new RuntimeException('Temporäres Barcode-Verzeichnis konnte nicht erstellt werden.');
			}
			$tempFile = null;
			$publishedFile = null;
			try {
				$pdo->beginTransaction();
				$id = $this->insertValues($changed_values);
				if ($barcode === null) {
					$barcode = BarcodeValue::generate((int)$id, (string)($changed_values['category'] ?? ''), (string)($changed_values['subcategory'] ?? ''), $config);
				}
				$find = $pdo->prepare('SELECT id FROM items WHERE barcode = ? AND id <> ?');
				$find->execute([$barcode, $id]);
				if ($find->fetchColumn() !== false) {
					throw new InvalidArgumentException('Dieser Barcode wird bereits für einen anderen Artikel verwendet.');
				}
				$update = $pdo->prepare('UPDATE items SET barcode = ? WHERE id = ?');
				$update->execute([$barcode, $id]);
				$bc = new Barcode($barcode);
				$tempFile = $tempDir . '/' . $barcode . '.png';
				$result = $bc->createPng($tempDir);
				if (($result['status'] ?? '') !== 'success') {
					throw new RuntimeException('Die Barcodegrafik konnte nicht erstellt werden.');
				}
				$target = $folder . '/' . $barcode . '.png';
				if (file_exists($target) || !link($tempFile, $target)) {
					throw new RuntimeException('Die Barcodegrafik existiert bereits oder konnte nicht gespeichert werden.');
				}
				$publishedFile = $target;
				$pdo->commit();
				$publishedFile = null;
				$this->err->setValues(__LINE__, [true, 'success', 'App::insertArtikel', "Artikel $id wurde gespeichert.", '', null]);
			} finally {
				if ($pdo->inTransaction()) $pdo->rollBack();
				if ($publishedFile !== null && is_file($publishedFile) && !unlink($publishedFile)) {
					Logger::error('Barcodegrafik konnte nach Abbruch nicht entfernt werden: ' . $publishedFile);
				}
				if ($tempFile !== null && is_file($tempFile) && !unlink($tempFile)) {
					Logger::error('Temporäre Barcodegrafik konnte nicht entfernt werden: ' . $tempFile);
				}
				if (!rmdir($tempDir)) Logger::error('Temporäres Barcode-Verzeichnis konnte nicht entfernt werden: ' . $tempDir);
			}
		} else {
			$this->err->setValues(__LINE__, [false,"warning","change.php::Update","Kein Feld zum Ändern vorhanden!","",null]);
			return;
		}
		// Logger::debug(__LINE__ . " App::insertArtikel() - Upload " . json_encode($_FILES['image']));
		Logger::debug(__LINE__ . " App::insertArtikel() - Upload " . json_encode($file['image']));
		$this->uploadImage($file);

		Logger::debug(__LINE__ . " App::insertArtikel() - Item ändern, ==============================================");
	}

	public function updateList($post,$file) {
		$config = $this->config;
		Logger::debug(__LINE__ . " App::updateList() - Item ändern, ==============================================");
		Logger::debug(__LINE__ . " App::updateList() - Item ändern, POST=" . json_encode($post) . ", FILES=" . json_encode($file));
		$changed_values = $this->modifyChangedValues($post,$file);
		if($changed_values) {
			$sorted = $this->sortList($changed_values);
			Logger::debug(__LINE__ . " App::updateList() - Changed=" . json_encode($changed_values) . ", Sorted=" . json_encode($sorted));
			foreach($sorted as $key => $val) {
				$this->updateValues($key, $val);
			}
		} else {
			$this->err->setValues(__LINE__, [false,"warning","change.php::Update","Kein Feld zum Ändern vorhanden!","",null]);
		}
		Logger::debug(__LINE__ . " App::updateList() - Item ändern, ==============================================");
	}

	private function sortList($changed_values) {
		$sorted = [];
		foreach($changed_values as $k => $v) {		// offer_4 = 1, stock_6 = 4
			[$field,$id] = explode('_', $k);
			$sorted[$id][$field] =  $v;				// $sorted[4][offer] = 1; $sorted[6][stock] = 4;
		}
		return $sorted;
	}

	public function updateArtikel($post,$file) {
		$config = $this->config;
		Logger::debug(__LINE__ . " App::updateArtikel() - Item ändern, ==============================================");
		Logger::debug(__LINE__ . " App::updateArtikel() - Item ändern, POST=" . json_encode($post) . ", FILES=" . json_encode($file));
	
		$id = $post['id'];
		$changed_values = $this->modifyChangedValues($post,$file);
		unset($changed_values['barcode']);
		if($changed_values) {
			$this->updateValues($id, $changed_values);
		} else {
			$this->err->setValues(__LINE__, [false,"warning","change.php::Update","Kein Feld zum Ändern vorhanden!","",null]);
		}
		Logger::debug(__LINE__ . " App::updateArtikel() - Upload Image " . json_encode($file['image']));
		// Logger::debug(__LINE__ . " App::updateArtikel() - Upload Image changed " . json_encode($changed_values['image']));
		$this->uploadImage($file);

		Logger::debug(__LINE__ . " App::updateArtikel() - Item ändern, ==============================================");
	}

	public function modifyChangedValues($post,$file) {
		$changed_values = $post;
		unset($changed_values['id']);
		unset($changed_values['action']);
		unset($changed_values['submit_edit']);
		unset($changed_values['submit_category']);
		unset($changed_values['barcode_mode']);
		unset($changed_values['username']);
		unset($changed_values['password']);
		unset($changed_values['filter']);
		unset($changed_values['in_stock']);
		unset($changed_values['select_item']);
		unset($changed_values['choose']);
		// unset($changed_values['testcb_6']);
		// Logger::debug(__LINE__ . " App::modifyChangedValues() sold=" . $post['sold']);
		// if(isset($post['sold'])) Logger::debug("isset() OK"); else Logger::debug("isset() NOK");
		// if(empty($post['sold'])) Logger::debug("empty() OK"); else Logger::debug("empty() NOK");
		// if(is_null($post['sold'])) Logger::debug("is_null() OK"); else Logger::debug("is_null() NOK");
		if(isset($post['sold']) && empty($post['sold'])) $changed_values['sold'] = "0";
		if (isset($file['image']) && $file['image']['error'] === UPLOAD_ERR_OK) {
			$changed_values['image'] = basename($file['image']['name']);
		}
		return $changed_values;
	}
	private function insertValues($changed_values) {
		$db = $this->db;
		$ret = $db->insert("items",$changed_values); // ------ Datenbankabfrage -------
		if (($ret['status'] ?? '') !== 'success' || !isset($ret['data']['id'])) {
			$this->err->set(__LINE__, $ret);
			throw new RuntimeException('Der Artikel konnte nicht gespeichert werden.');
		}
		$id = $ret['data']['id'];
		return $id;
	}
	private function updateValues($id,$changed_values) {
		$db = $this->db;
		$ret = $db->update($id,"items",$changed_values); // ------ Datenbankabfrage -------
		$ret['message'] = "Änderung Produkt mit Id '$id': " . implode("-",$changed_values);
		$this->err->set(__LINE__, $ret);
	}

	private function uploadImage($file) {
		if(isset($file['image']) && $file['image']['error'] === UPLOAD_ERR_OK) {
			Logger::info(__LINE__ . " App::uploadImage() - Upload file " . $file['image']['tmp_name']);
			try {
				Logger::debug(__LINE__ . " App::uploadImage() - Aufruf Upload() ");
				$up = new Upload(null,$file['image']);
				$up->upload();
			} catch(Exception $e) {
				$error = __LINE__ . " App::uploadImage() Exception " . $e->getMessage();
				Logger::error($error);
				$this->err->setValues(__LINE__, [false,"error","App::uploadImage","Upload Bild",$e->getMessage(),null]);
			}
		} else {
			Logger::debug(__LINE__ . " App::uploadImage() - No Image to upload!");
		}
	}

	public function getArtikel($post) {
		$db = $this->db;
		$error = $this->err;
		if(isset($post['choose']) && $post['choose'] === "anzeigen" && isset($post['select_item'])) {
			$selected['select_item'] = $post['select_item'];
			Logger::debug(__LINE__ . " App::getArtikel() Selected Item: " . $selected['select_item']);
			$ret = $db->fetch('items_query', [$post['select_item']]); // Get one item
			$item = $ret['data'];
			$ret['message'] = "Anzeigen: Artikel (id=" . $item['id'] . ") '" . $item['name'] . "'";
			$error->set(__LINE__,$ret);
			return $item;
		}
		else { return null; }
	}

	// ---------- Get ENUMs from Database for select options. 
	public function getEnums($category,$subcategory) {
		Logger::debug(__LINE__ . " Data::getEnums() - Fetch Enums for $category: " . json_encode($subcategory));
		$enums = [];
		$enum = ['category','gender','subcategory','state'];
		foreach($enum as $e) {
			// ---- Füllen der Unterkategorie aus Config entsprechend Category ----
			if($e === 'subcategory') {
				if($category) {
					$enums['subcategory'] = $subcategory[$category];
				} else {
					$enums['subcategory'] = $subcategory[$enums['category'][0]];
				}
				Logger::debug(__LINE__ . " Data::getEnums() - Fetch Enums for $e: " . json_encode($enums['subcategory']));
			} 
			// ---- Füllen Category,Gender,State aus Datenbank ----
			else {
				$ret = $this->db->fetch('items_enum', [$e]);
				$str = str_replace(['(',')','\''],'',$ret['data']['enums']);
				$arr = explode(',',$str);
				Logger::debug(__LINE__ . " Data::getEnums() - Fetch Enums for $e: " . json_encode($arr));
				$enums[$e] = $arr;
			}
		}
		Logger::debug(__LINE__ . " Data::getEnums() - Return Enums: " . json_encode($enums));
		return $enums;
	}

	public function getStats() {
		$result = [];
		$ret1 = $this->db->fetch('stats_sub', []);
		$res_sub = $ret1['data'];
		$ret2 = $this->db->fetch('stats_cat', []);
		$res_cat = $ret2['data'];
		$ret3 = $this->db->fetch('stats_all', []);
		$res_all = $ret3['data'];

		$i = 0;
		$old = $res_sub[0]['cat'];
		Logger::debug(__LINE__ . " App::getStats() OLD Category $old");
		foreach($res_sub as $rsub) {
			$cat = $rsub['cat']; 			// get Category;
			Logger::debug(__LINE__ . " App::getStats() Category $cat");
			if($cat !== $old) {
				Logger::debug(__LINE__ . " App::getStats() Cat " . $res_cat[$i]['cat']);
				array_push($result,$res_cat[$i]);
				Logger::debug(__LINE__ . " App::getStats() PUSH " . $res_cat[$i]['cat'] . "/" . $res_cat[$i]['sub']);
				$i++;
			}
			array_push($result,$rsub);
			Logger::debug(__LINE__ . " App::getStats() PUSH " . $rsub['cat'] . "/" . $rsub['sub']);
			$old = $cat;
		}
		array_push($result,$res_cat[$i]);
		array_push($result,$res_all);
		Logger::debug(__LINE__ . " App::getStats() PUSH " . $res_all['cat'] . "/" . $res_all['sub']);
		return $result;
	}
	public function getStatsWeb() {
		$result = [];
		$ret1 = $this->db->fetch('stats_sub_web', []);
		$res_sub = $ret1['data'];
		$ret2 = $this->db->fetch('stats_cat_web', []);
		$res_cat = $ret2['data'];
		$ret3 = $this->db->fetch('stats_all_web', []);
		$res_all = $ret3['data'];

		$i = 0;
		$old = $res_sub[0]['cat'];
		foreach($res_sub as $rsub) {
			$cat = $rsub['cat']; 			// get Category;
			if($cat !== $old) {
				array_push($result,$res_cat[$i]);
				$i++;
			}
			array_push($result,$rsub);
			$old = $cat;
		}
		array_push($result,$res_cat[$i]);
		array_push($result,$res_all);
		Logger::debug(__LINE__ . " App::getStatsWeb() PUSH " . $res_all['cat'] . "/" . $res_all['sub']);
		return $result;
	}
	// -------------------------------------------------
}
