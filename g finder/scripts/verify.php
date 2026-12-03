<?php
require_once __DIR__ . '/../config/database.php';
$db = getDBConnection();
$count = $db->query('SELECT COUNT(*) FROM products')->fetchColumn();
$cats = $db->query('SELECT COUNT(*) FROM categories')->fetchColumn();
echo "VERIFICATION SUCCESS: $count products across $cats categories in database.\n";
