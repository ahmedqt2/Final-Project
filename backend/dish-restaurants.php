<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['error' => 'Use GET to find restaurants.']);
    exit;
}
if (!isset($_GET['dishId']) || !is_string($_GET['dishId']) || trim($_GET['dishId']) === '' || strlen($_GET['dishId']) > 50) {
    http_response_code(400);
    echo json_encode(['error' => 'Choose a dish.']);
    exit;
}
try {
    require __DIR__ . '/db.php';
    $dishId = trim($_GET['dishId']);
    if (!$connection->execute_query('SELECT id FROM dishes WHERE id = ?', [$dishId])->fetch_assoc()) {
        http_response_code(404);
        echo json_encode(['error' => 'Dish not found.']);
        exit;
    }
    // This endpoint is public, so only return approved restaurant listings.
    $listings = $connection->execute_query(
        "SELECT o.id, o.price, o.image, r.id AS restaurantId, r.name AS restaurantName,
         r.city, r.address, r.mapsUrl FROM offerings o
         JOIN restaurants r ON r.id = o.restaurantId
         WHERE o.dishId = ? AND r.status = 'approved' ORDER BY r.name, o.id",
        [$dishId]
    )->fetch_all(MYSQLI_ASSOC);
    foreach ($listings as &$listing) $listing['price'] = (float) $listing['price'];
    echo json_encode(['listings' => $listings], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    http_response_code(500);
    error_log($error->getMessage());
    echo json_encode(['error' => 'Could not load restaurants. Please try again.']);
}
