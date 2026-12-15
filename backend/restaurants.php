<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    echo json_encode(['error' => 'Use GET or POST for restaurants.']);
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
        echo json_encode(['error' => 'Restaurant submissions are for restaurant owners.']);
        exit;
    }

    if ($method === 'GET') {
        $restaurant = $connection->execute_query(
            'SELECT id, countryId, name, city, address, mapsUrl, status FROM restaurants WHERE ownerId = ?',
            [$user['id']]
        )->fetch_assoc();
        echo json_encode(['restaurant' => $restaurant], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }

    $fields = [];
    foreach (['name' => 150, 'countryId' => 50, 'city' => 100, 'address' => 255, 'mapsUrl' => 2000] as $field => $limit) {
        if (!isset($_POST[$field]) || !is_string($_POST[$field]) || trim($_POST[$field]) === '' || mb_strlen(trim($_POST[$field])) > $limit) {
            http_response_code(400);
            echo json_encode(['error' => 'Enter a valid ' . $field . '.']);
            exit;
        }
        $fields[$field] = trim($_POST[$field]);
    }
    $url = parse_url($fields['mapsUrl']);
    $host = preg_replace('/^www\./', '', strtolower($url['host'] ?? ''));
    $path = $url['path'] ?? '';
    $googleMaps = $host === 'google.com' && ($path === '/maps' || str_starts_with($path, '/maps/'));
    $shortLink = $host === 'maps.app.goo.gl' && strlen($path) > 1;
    if (!filter_var($fields['mapsUrl'], FILTER_VALIDATE_URL) || ($url['scheme'] ?? '') !== 'https' || (!$googleMaps && !$shortLink)) {
        http_response_code(400);
        echo json_encode(['error' => 'Enter a Google Maps link from google.com/maps or maps.app.goo.gl.']);
        exit;
    }
    if (!$connection->execute_query('SELECT id FROM countries WHERE id = ?', [$fields['countryId']])->fetch_assoc()) {
        http_response_code(400);
        echo json_encode(['error' => 'Choose an existing country.']);
        exit;
    }
    // Owner and status come from the server, not from submitted form fields.
    $existing = $connection->execute_query('SELECT id, countryId FROM restaurants WHERE ownerId = ?', [$user['id']])->fetch_assoc();
    if ($existing) {
        if ($fields['countryId'] !== $existing['countryId']) {
            http_response_code(400);
            echo json_encode(['error' => 'The restaurant country cannot be changed after submission.']);
            exit;
        }
        $connection->execute_query(
            "UPDATE restaurants SET name = ?, city = ?, address = ?, mapsUrl = ?, status = 'pending' WHERE id = ? AND ownerId = ?",
            [$fields['name'], $fields['city'], $fields['address'], $fields['mapsUrl'], $existing['id'], $user['id']]
        );
        $restaurant = $connection->execute_query(
            'SELECT id, countryId, name, city, address, mapsUrl, status FROM restaurants WHERE ownerId = ?', [$user['id']]
        )->fetch_assoc();
        echo json_encode(['restaurant' => $restaurant], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }
    $connection->execute_query(
        "INSERT INTO restaurants (ownerId, countryId, name, city, address, mapsUrl, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')",
        [$user['id'], $fields['countryId'], $fields['name'], $fields['city'], $fields['address'], $fields['mapsUrl']]
    );
    http_response_code(201);
    echo json_encode(['restaurant' => [
        'id' => $connection->insert_id,
        'countryId' => $fields['countryId'],
        'name' => $fields['name'],
        'city' => $fields['city'],
        'address' => $fields['address'],
        'mapsUrl' => $fields['mapsUrl'],
        'status' => 'pending',
    ]], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    if ($error instanceof mysqli_sql_exception && $error->getCode() === 1062) {
        http_response_code(409);
        echo json_encode(['error' => 'You have already submitted a restaurant.']);
    } else {
        http_response_code(500);
        error_log($error->getMessage());
        echo json_encode(['error' => 'Could not load or save your restaurant. Please try again.']);
    }
}
