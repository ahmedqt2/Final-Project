<?php
// Run with the starter PHP server on port 8001. All fixtures are removed afterward.
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../backend/db.php';
if ($config['database'] !== 'tastejourney_starter') throw new Exception('Use the starter database for this test.');

function check($condition, $message) {
    if (!$condition) throw new Exception($message);
}

function requestListings($path, $method = 'GET') {
    $context = stream_context_create(['http' => ['method' => $method, 'ignore_errors' => true, 'timeout' => 15]]);
    $body = file_get_contents('http://127.0.0.1:8001/' . $path, false, $context);
    check($body !== false, 'Start the starter PHP server on port 8001.');
    $status = (int) explode(' ', $http_response_header[0])[1];
    return [$status, json_decode($body, true, 512, JSON_THROW_ON_ERROR)];
}

$userIds = [];
$restaurantIds = [];
$offeringIds = [];
$token = bin2hex(random_bytes(8));
try {
    $connection->begin_transaction();
    foreach (['approved', 'pending', 'rejected', 'approved'] as $index => $status) {
        $countryId = $index === 3 ? 'japan' : 'italy';
        $dishId = $index === 3 ? 'japan-1' : 'italy-1';
        $connection->execute_query('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)',
            ['Listing test', "listing-test-$token-$index@example.com", password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT), 'owner']);
        $userIds[] = $connection->insert_id;
        $connection->execute_query('INSERT INTO restaurants (ownerId, countryId, name, city, address, mapsUrl, status) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [end($userIds), $countryId, "Listing test $token $index", $index === 3 ? 'Tokyo' : 'Rome', 'Test address', 'https://www.google.com/maps/place/Rome', $status]);
        $restaurantIds[] = $connection->insert_id;
        $connection->execute_query('INSERT INTO offerings (restaurantId, dishId, price, image) VALUES (?, ?, ?, ?)', [end($restaurantIds), $dishId, '12.50', '']);
        $offeringIds[] = $connection->insert_id;
    }
    $connection->commit();

    [$status, $data] = requestListings('dish-restaurants.php?dishId=italy-1');
    check($status === 200, 'Public listing request failed.');
    $ids = array_column($data['listings'], 'id');
    check(in_array($offeringIds[0], $ids, true), 'Approved listing missing.');
    foreach (array_slice($offeringIds, 1) as $id) check(!in_array($id, $ids, true), 'Hidden or unrelated listing was exposed.');
    $listing = $data['listings'][array_search($offeringIds[0], $ids, true)];
    check($listing['price'] === 12.5 && $listing['restaurantId'] === $restaurantIds[0], 'Listing fields or price incorrect.');
    check(!array_intersect(['ownerId', 'ownerEmail', 'password'], array_keys($listing)), 'Private fields exposed.');

    [$status, $data] = requestListings('dish-restaurants.php?dishId=japan-1');
    check($status === 200 && in_array($offeringIds[3], array_column($data['listings'], 'id'), true), 'Dish-specific filtering failed.');
    [$status] = requestListings('dish-restaurants.php');
    check($status === 400, 'Missing dish should return 400.');
    [$status] = requestListings('dish-restaurants.php?dishId[]=italy-1');
    check($status === 400, 'Array dish ID should return 400.');
    [$status] = requestListings('dish-restaurants.php?dishId=missing-' . $token);
    check($status === 404, 'Unknown dish should return 404.');
    [$status] = requestListings('dish-restaurants.php?dishId=italy-1', 'PUT');
    check($status === 405, 'Write methods should return 405.');
    echo "Passed: approved-only visibility, dish filtering, fields, numeric price and request validation.\n";
} finally {
    $connection->rollback();
    $connection->begin_transaction();
    foreach ($offeringIds as $id) $connection->execute_query('DELETE FROM offerings WHERE id = ?', [$id]);
    foreach ($restaurantIds as $id) $connection->execute_query('DELETE FROM restaurants WHERE id = ?', [$id]);
    foreach ($userIds as $id) $connection->execute_query('DELETE FROM users WHERE id = ?', [$id]);
    $connection->commit();
    echo "Temporary test records removed.\n";
}
