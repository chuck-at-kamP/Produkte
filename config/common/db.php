<?php
return array(
	'db' => array(
		'dbhost' => 'localhost',
		'dbname' => 'produkte',
		'dbuser' => 'mk_produkte',
		'dbpass' => 'mk_produkte'
	),
	'sql' => array(
		'items_list'  => 'SELECT id, name, description, updated_at FROM items ORDER BY id DESC',
	),
	'fetchAll' => array(
		'items_list' => true,
	),
);
