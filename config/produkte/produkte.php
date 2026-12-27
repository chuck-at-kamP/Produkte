<?php

return array(
	'bar' => '/var/www/html/Produkte/barcodes',
	'wc' => array(
		'WC_URL'    => "https://192.168.188.103",
		'WC_KEY'    => "xxx",
		'WC_SECRET' => "xxx"
	),
	'test' => 'ö',
	'category' => array('Kleidung','Kinder','Wohnen','Schlafen','Haushalt','Kleinmöbel','Küche + Bad','Bücher'),
	'subcategory' => array(
		'Kleidung' => array('Damen','Herren','Kinder'),
		'Kinder'   => array('Spielwaren','Zubehör','Kindermöbel'),
		'Wohnen'   => array('Polstermöbel','Wohnmöbel','Sonstige'),
		'Schlafen' => array('Betten','Matratzen','Kleiderschränke','Sonstige'),
		'Haushalt' => array('Elektrokleingeräte','Drogerie','Dekoration','Haushaltsartikel','Heimtextilien','Schreibwaren'),
		'Küche + Bad' => array('Elektrogeräte','Möbel','Sonstige'),
		'Kleinmöbel' => array('Sonstige'),
		'Bücher'   => array('Sprachen','Sport')
	),
	'gender' => array('Herren','Damen','Kinder','Sonstige'),
	'state' => array('sehr gut','gut','mittel','schlecht','sehr schlecht'),
);

?>
