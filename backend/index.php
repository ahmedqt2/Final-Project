<?php

header('Content-Type: text/plain; charset=utf-8');
try {
    require __DIR__ . '/db.php';
    echo 'TasteJourney PHP backend: database connected.';
} catch (Throwable $error) {
    http_response_code(500);
    error_log($error->getMessage());
    echo 'Database connection failed. Check config.php, import the SQL file and start MySQL.';
}
