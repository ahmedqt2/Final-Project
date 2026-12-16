<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    echo json_encode(['error' => 'Use GET or POST for saved dishes.']);
    exit;
}
try {
    require __DIR__ . '/session-start.php';
    require __DIR__ . '/db.php';
    if (!isset($_SESSION['userId'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Please log in as a traveler.']);
        exit;
    }
    $user = $connection->execute_query('SELECT id, role FROM users WHERE id = ?', [$_SESSION['userId']])->fetch_assoc();
    if (!$user) {
        http_response_code(401);
        echo json_encode(['error' => 'Please log in again.']);
        exit;
    }
    if ($user['role'] !== 'traveler') {
        http_response_code(403);
        echo json_encode(['error' => 'Saved dishes are for travelers.']);
        exit;
    }
    if ($method === 'GET') {
        $dishes = $connection->execute_query(
            'SELECT d.id, d.name, d.description, d.image, c.name AS country
             FROM saved_dishes s JOIN dishes d ON d.id = s.dishId
             JOIN countries c ON c.id = d.countryId
             WHERE s.userId = ? ORDER BY d.name, d.id', [$user['id']]
        )->fetch_all(MYSQLI_ASSOC);
        echo json_encode(['dishes' => $dishes]);
        exit;
    }
    $dishId = $_POST['dishId'] ?? '';
    $action = $_POST['action'] ?? '';
    if (!is_string($dishId) || trim($dishId) === '' || strlen($dishId) > 50 || !in_array($action, ['save', 'remove'], true)) {
        http_response_code(400);
        echo json_encode(['error' => 'Choose a dish and a save or remove action.']);
        exit;
    }
    $dishId = trim($dishId);
    if (!$connection->execute_query('SELECT id FROM dishes WHERE id = ?', [$dishId])->fetch_assoc()) {
        http_response_code(404);
        echo json_encode(['error' => 'Dish not found.']);
        exit;
    }
    $saved = false;
    if ($action === 'save') {
        $connection->execute_query(
            'INSERT INTO saved_dishes (userId, dishId) VALUES (?, ?) ON DUPLICATE KEY UPDATE dishId = VALUES(dishId)',
            [$user['id'], $dishId]
        );
        $saved = true;
    } else {
        $connection->execute_query('DELETE FROM saved_dishes WHERE userId = ? AND dishId = ?', [$user['id'], $dishId]);
    }
    echo json_encode(['saved' => $saved]);
} catch (Throwable $error) {
    http_response_code(500);
    error_log($error->getMessage());
    echo json_encode(['error' => 'Could not load or update saved dishes.']);
}
