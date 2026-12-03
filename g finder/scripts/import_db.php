<?php
/**
 * Database Seed / Import Script
 * Imports database/grocery_finder.sql into MySQL
 */

// Importing replaces store data; this maintenance command must never run via HTTP.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$host = 'localhost';
$user = 'root';
$pass = '';

try {
    echo "Connecting to MySQL server...\n";
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    $sqlFile = __DIR__ . '/../database/grocery_finder.sql';
    if (!file_exists($sqlFile)) {
        fwrite(STDERR, "Error: SQL file not found at $sqlFile\n");
        exit(1);
    }

    echo "Reading grocery_finder.sql...\n";
    $sql = file_get_contents($sqlFile);

    echo "Executing SQL script (this may take a few seconds)...\n";
    $pdo->exec($sql);

    // Verify products count
    $pdo->exec("USE `grocery_finder`");
    $count = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $catCount = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();

    echo "SUCCESS! Successfully imported $count products across $catCount categories into database 'grocery_finder'.\n";

} catch (Exception $e) {
    fwrite(STDERR, "MySQL Import Failed: " . $e->getMessage() . "\n");
    exit(1);
}
