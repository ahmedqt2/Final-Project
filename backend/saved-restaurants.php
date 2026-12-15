<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    echo json_encode(['error' => 'Use GET or POST for saved restaurants.']);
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
        echo json_encode(['error' => 'Saved restaurants are for travelers.']);
        exit;
    }
    if ($method === 'GET') {
        $restaurants = $connection->execute_query(
            "SELECT r.id, r.name, r.city, r.address, r.mapsUrl, c.name AS country
             FROM saved_restaurants s JOIN restaurants r ON r.id = s.restaurantId
             JOIN countries c ON c.id = r.countryId
             WHERE s.userId = ? AND r.status = 'approved' ORDER BY r.name, r.id", [$user['id']]
        )->fetch_all(MYSQLI_ASSOC);
        echo json_encode(['restaurants' => $restaurants]);
        exit;
    }
    $restaurantId = filter_var($_POST['restaurantId'] ?? null, FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? '';
    if ($restaurantId === false || $restaurantId < 1 || !in_array($action, ['save', 'remove'], true)) {
        http_response_code(400);
        echo json_encode(['error' => 'Choose a restaurant and a save or remove action.']);
        exit;
    }
    $saved = false;
    if ($action === 'save') {
        $restaurant = $connection->execute_query("SELECT id FROM restaurants WHERE id = ? AND status = 'approved'", [$restaurantId])->fetch_assoc();
        if (!$restaurant) {
            http_response_code(404);
            echo json_encode(['error' => 'Approved restaurant not found.']);
            exit;
        }
        $connection->execute_query(
            'INSERT INTO saved_restaurants (userId, restaurantId) VALUES (?, ?) ON DUPLICATE KEY UPDATE restaurantId = VALUES(restaurantId)',
            [$user['id'], $restaurantId]
        );
        $saved = true;
    } else {
        // Removing a save remains possible even if its restaurant is no longer approved.
        $connection->execute_query('DELETE FROM saved_restaurants WHERE userId = ? AND restaurantId = ?', [$user['id'], $restaurantId]);
    }
    echo json_encode(['saved' => $saved]);
} catch (Throwable $error) {
    http_response_code(500);
    error_log($error->getMessage());
    echo json_encode(['error' => 'Could not load or update saved restaurants.']);
}
