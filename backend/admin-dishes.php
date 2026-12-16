<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['error' => 'Use POST to add a dish.']);
    exit;
}
try {
    require __DIR__ . '/session-start.php';
    require __DIR__ . '/db.php';
    if (!isset($_SESSION['userId'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Please log in.']);
        exit;
    }
    $user = $connection->execute_query('SELECT role FROM users WHERE id = ?', [$_SESSION['userId']])->fetch_assoc();
    if (!$user) {
        http_response_code(401);
        echo json_encode(['error' => 'Please log in again.']);
        exit;
    }
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Only administrators can add catalog dishes.']);
        exit;
    }
    $fields = [];
    foreach (['countryId' => 50, 'name' => 100, 'description' => 2000] as $field => $limit) {
        if (!isset($_POST[$field]) || !is_string($_POST[$field]) || trim($_POST[$field]) === '' || mb_strlen(trim($_POST[$field])) > $limit) {
            http_response_code(400);
            echo json_encode(['error' => 'Enter a valid ' . $field . '.']);
            exit;
        }
        $fields[$field] = trim($_POST[$field]);
    }
    if (!$connection->execute_query('SELECT id FROM countries WHERE id = ?', [$fields['countryId']])->fetch_assoc()) {
        http_response_code(400);
        echo json_encode(['error' => 'Choose an existing country.']);
        exit;
    }
    if ($connection->execute_query('SELECT id FROM dishes WHERE countryId = ? AND name = ?', [$fields['countryId'], $fields['name']])->fetch_assoc()) {
        http_response_code(409);
        echo json_encode(['error' => 'A dish with this name already exists in that country.']);
        exit;
    }
    $id = 'dish-' . bin2hex(random_bytes(12));
    $connection->execute_query('INSERT INTO dishes (id, countryId, name, description) VALUES (?, ?, ?, ?)',
        [$id, $fields['countryId'], $fields['name'], $fields['description']]);
    http_response_code(201);
    echo json_encode(['dish' => ['id' => $id, 'countryId' => $fields['countryId'], 'name' => $fields['name'], 'description' => $fields['description']]], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    http_response_code(500);
    error_log($error->getMessage());
    echo json_encode(['error' => 'Could not add the dish. Please try again.']);
}
