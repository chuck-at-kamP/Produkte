<?php
return array(
	'title'       => 'Produktkatalog',
	'title_image' => '/Common/html/Keep_Moving.png',
	'favicon'     => '/Produkte/html/favicon.svg',
	'css'         => '/Produkte/html/app.css',
	'menue'  => [
		'Neu'           => '/Produkte/web_input.php',
		'Anzeigen'      => '/Produkte/web_items.php',
		'&Auml;ndern'   => '/Produkte/web_change.php',
		'L&ouml;schen'  => '/Produkte/web_delete.php',
		'hr1' => 'hr',
		'Statistik'     => '/Produkte/web_stats.php',
		'Preisschild'   => '/Produkte/preisschild.php',
		'hr1' => 'hr',
		'Online' => 'sub',
		'Bestand'       => '/Produkte/stock.php',
		'Differenz'     => '/Produkte/woo_diff.php',
		'Kasse' => 'sub',
		'Export Artikel' => '/Produkte/kasse_export_gui.php',
		'Import Journal' => '/Produkte/kasse_import_gui.php',
		'Tagesabschluss' => '/Produkte/kasse_tagesabschluss.php',
		'hr2' => 'hr',
		'Login'         => '/Common/login.php',
		'Logout'        => '/Common/logout.php',
	],
	'footer' => '&#x00a9; &nbsp; <img src="/Common/html/Keep_Moving.png" width="30px"> Keep Moving (2026)',
);
?>
