<?php
return array(
	'db' => array(
		'dbhost' => 'localhost',
		'dbname' => 'users',
		'dbuser' => 'mk_user',
		'dbpass' => 'mk_user'
	),
	'sql' => array(
		'users_query' => 'SELECT id, password, fullname FROM user WHERE username = ?'
		# 'users_query' => 'SELECT 0, hash as password, CONCAT(vorname, " ", name) as fullname FROM mk_admin WHERE username = ?'
	),
	'fetchAll' => array(),
);
