<?php
// Run once in the terminal after updating an existing starter installation.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/db.php';
if ($config['database'] !== 'tastejourney_starter') {
    fwrite(STDERR, "Use the starter database for this migration.\n");
    exit(1);
}
if (!$connection->query("SHOW COLUMNS FROM dishes LIKE 'image'")->fetch_assoc()) {
    $connection->query("ALTER TABLE dishes ADD COLUMN image VARCHAR(2000) NOT NULL DEFAULT ''");
}
echo "Dish photo column ready. Existing dishes preserved.\n";
