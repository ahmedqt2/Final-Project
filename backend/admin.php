<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    echo json_encode(['error' => 'Use GET or POST for restaurant review.']);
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
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Administrator access is required.']);
        exit;
    }
    if ($method === 'GET') {
        $restaurants = $connection->query("SELECT r.id, r.name, r.city, r.address, r.mapsUrl, r.status,
            c.name AS country, u.name AS ownerName, u.email AS ownerEmail
            FROM restaurants r JOIN countries c ON c.id = r.countryId JOIN users u ON u.id = r.ownerId
            ORDER BY (r.status = 'pending') DESC, r.id DESC")->fetch_all(MYSQLI_ASSOC);
        echo json_encode(['restaurants' => $restaurants], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $status = $_POST['status'] ?? '';
    if (!$id || !in_array($status, ['approved', 'rejected'], true)) {
        http_response_code(400);
        echo json_encode(['error' => 'Choose a restaurant and an approved or rejected status.']);
        exit;
    }
    if (!$connection->execute_query('SELECT id FROM restaurants WHERE id = ?', [$id])->fetch_assoc()) {
        http_response_code(404);
        echo json_encode(['error' => 'Restaurant not found.']);
        exit;
    }
    $connection->execute_query('UPDATE restaurants SET status = ? WHERE id = ?', [$status, $id]);
    echo json_encode(['id' => $id, 'status' => $status]);
} catch (Throwable $error) {
    http_response_code(500);
    error_log($error->getMessage());
    echo json_encode(['error' => 'Could not load or review restaurants. Please try again.']);
}
