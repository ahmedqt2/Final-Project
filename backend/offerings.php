<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    echo json_encode(['error' => 'Use GET or POST for restaurant dishes.']);
    exit;
}
try {
    require __DIR__ . '/session-start.php';
    if (!isset($_SESSION['userId'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Please log in.']);
        exit;
    }
    require __DIR__ . '/db.php';
    $user = $connection->execute_query('SELECT id, role FROM users WHERE id = ?', [$_SESSION['userId']])->fetch_assoc();
    if (!$user) {
        http_response_code(401);
        echo json_encode(['error' => 'Please log in again.']);
        exit;
    }
    if ($user['role'] !== 'owner') {
        http_response_code(403);
        echo json_encode(['error' => 'Only restaurant owners can manage dishes.']);
        exit;
    }
    $restaurant = $connection->execute_query('SELECT id, countryId FROM restaurants WHERE ownerId = ?', [$user['id']])->fetch_assoc();
    if (!$restaurant) {
        http_response_code(404);
        echo json_encode(['error' => 'Submit your restaurant first.']);
        exit;
    }
    if ($method === 'GET') {
        $offerings = $connection->execute_query('SELECT id, dishId, price, image FROM offerings WHERE restaurantId = ? ORDER BY id', [$restaurant['id']])->fetch_all(MYSQLI_ASSOC);
        foreach ($offerings as &$offering) $offering['price'] = (float) $offering['price'];
        echo json_encode(['offerings' => $offerings], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }
    $action = $_POST['action'] ?? 'save';
    if (!in_array($action, ['save', 'remove'], true)) {
        http_response_code(400);
        echo json_encode(['error' => 'Choose a save or remove action.']);
        exit;
    }
    if ($action === 'remove') {
        $offeringId = filter_var($_POST['offeringId'] ?? null, FILTER_VALIDATE_INT);
        if ($offeringId === false || $offeringId < 1) {
            http_response_code(400);
            echo json_encode(['error' => 'Choose a restaurant dish to remove.']);
            exit;
        }
        $connection->begin_transaction();
        $offering = $connection->execute_query(
            'SELECT id FROM offerings WHERE id = ? AND restaurantId = ? FOR UPDATE',
            [$offeringId, $restaurant['id']]
        )->fetch_assoc();
        if (!$offering) {
            $connection->rollback();
            http_response_code(404);
            echo json_encode(['error' => 'Restaurant dish not found.']);
            exit;
        }
        $connection->execute_query('DELETE FROM offering_ratings WHERE offeringId = ?', [$offeringId]);
        $connection->execute_query('DELETE FROM offerings WHERE id = ? AND restaurantId = ?', [$offeringId, $restaurant['id']]);
        $connection->commit();
        echo json_encode(['removedId' => $offeringId]);
        exit;
    }
    if (!isset($_POST['dishId'], $_POST['price']) || !is_string($_POST['dishId']) || !is_string($_POST['price']) || !is_string($_POST['image'] ?? '')) {
        http_response_code(400);
        echo json_encode(['error' => 'Choose a dish and enter its price.']);
        exit;
    }
    $dishId = trim($_POST['dishId']);
    $price = trim($_POST['price']);
    $image = trim($_POST['image'] ?? '');
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $price)) {
        http_response_code(400);
        echo json_encode(['error' => 'Enter a price from 0 to 99999999.99 with at most two decimal places.']);
        exit;
    }
    if ($image !== '' && (strlen($image) > 2000 || !filter_var($image, FILTER_VALIDATE_URL) || parse_url($image, PHP_URL_SCHEME) !== 'https')) {
        http_response_code(400);
        echo json_encode(['error' => 'Use an HTTPS photo URL, or leave it empty.']);
        exit;
    }
    $dish = $connection->execute_query('SELECT id FROM dishes WHERE id = ? AND countryId = ?', [$dishId, $restaurant['countryId']])->fetch_assoc();
    if (!$dish) {
        http_response_code(400);
        echo json_encode(['error' => 'Choose a dish from your restaurant country.']);
        exit;
    }
    // Derive the restaurant from the session; ignore any submitted restaurantId.
    $connection->execute_query(
        'INSERT INTO offerings (restaurantId, dishId, price, image) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE price = VALUES(price), image = VALUES(image)',
        [$restaurant['id'], $dishId, $price, $image]
    );
    $offering = $connection->execute_query('SELECT id, dishId, price, image FROM offerings WHERE restaurantId = ? AND dishId = ?', [$restaurant['id'], $dishId])->fetch_assoc();
    $offering['price'] = (float) $offering['price'];
    echo json_encode(['offering' => $offering], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    if (isset($connection)) $connection->rollback();
    http_response_code(500);
    error_log($error->getMessage());
    echo json_encode(['error' => 'Could not load or update your dishes. Please try again.']);
}
