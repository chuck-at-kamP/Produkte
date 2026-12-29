<?php

$file = __DIR__ . "/produkte.php";
echo "Read config " . $file . "\n";
$config = include "$file";
echo "Config=" . json_encode($config) . "\n";
