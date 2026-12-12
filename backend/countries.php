<?php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['error' => 'Use GET to read countries.']);
    exit;
}

try {
    require __DIR__ . '/db.php';
    $result = $connection->query('SELECT id, name FROM countries ORDER BY name');
    $countries = $result->fetch_all(MYSQLI_ASSOC);
    echo json_encode($countries, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    http_response_code(500);
    error_log($error->getMessage());
    echo json_encode(['error' => 'Could not load countries.']);
}
