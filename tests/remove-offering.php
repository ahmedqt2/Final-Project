<?php
// CLI integration check. Temporary accounts and restaurant data are removed.
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../backend/db.php';
if ($config['database'] !== 'tastejourney_starter') throw new Exception('Use the starter database.');
function check($condition, $message) {
    if (!$condition) throw new Exception($message);
}
function requestOffering($path, $method = 'GET', $fields = [], &$cookie = '') {
    $headers = "Content-Type: application/x-www-form-urlencoded\r\n";
    if ($cookie !== '') $headers .= "Cookie: $cookie\r\n";
    $context = stream_context_create(['http' => [
        'method' => $method, 'header' => $headers, 'content' => http_build_query($fields),
        'ignore_errors' => true, 'timeout' => 15
    ]]);
    $body = file_get_contents('http://127.0.0.1:8001/' . $path, false, $context);
    check($body !== false, 'Start the starter PHP server on port 8001.');
    foreach ($http_response_header as $header) {
        if (stripos($header, 'Set-Cookie:') === 0) $cookie = explode(';', trim(substr($header, 11)))[0];
    }
    return [(int) explode(' ', $http_response_header[0])[1], json_decode($body, true, 512, JSON_THROW_ON_ERROR)];
}
$userIds = [];
$restaurantIds = [];
$offeringIds = [];
$cookies = ['', '', ''];
$token = bin2hex(random_bytes(8));
$password = bin2hex(random_bytes(16));
try {
    foreach (['owner', 'owner', 'traveler'] as $index => $role) {
        $email = "remove-test-$token-$index@example.com";
        $connection->execute_query('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)',
            ['Remove offering test', $email, password_hash($password, PASSWORD_BCRYPT), $role]);
        $userIds[] = $connection->insert_id;
        [$status] = requestOffering('login.php', 'POST', ['email' => $email, 'password' => $password], $cookies[$index]);
        check($status === 200, 'Test login failed.');
    }
    foreach ([0, 1] as $index) {
        [$status, $data] = requestOffering('restaurants.php', 'POST', ['countryId' => 'italy', 'name' => "Remove test $token $index", 'city' => 'Rome', 'address' => 'Test address', 'mapsUrl' => 'https://www.google.com/maps/place/Rome'], $cookies[$index]);
        check($status === 201, 'Restaurant fixture failed.');
        $restaurantIds[] = $data['restaurant']['id'];
        $connection->execute_query("UPDATE restaurants SET status = 'approved' WHERE id = ?", [end($restaurantIds)]);
        [$status, $data] = requestOffering('offerings.php', 'POST', ['dishId' => 'italy-1', 'price' => '12.50'], $cookies[$index]);
        check($status === 200, 'Original save failed.');
        $offeringIds[] = $data['offering']['id'];
        $connection->execute_query('INSERT INTO offering_ratings (userId, offeringId, stars) VALUES (?, ?, ?)', [$userIds[2], end($offeringIds), 5]);
    }
    $connection->execute_query('INSERT INTO dish_ratings (userId, dishId, stars) VALUES (?, ?, ?)', [$userIds[2], 'italy-1', 4]);
    $connection->execute_query('INSERT INTO saved_dishes (userId, dishId) VALUES (?, ?)', [$userIds[2], 'italy-1']);
    $connection->execute_query('INSERT INTO saved_restaurants (userId, restaurantId) VALUES (?, ?)', [$userIds[2], $restaurantIds[0]]);
    $fields = ['action' => 'remove', 'offeringId' => $offeringIds[0], 'restaurantId' => $restaurantIds[0]];
    [$status] = requestOffering('offerings.php', 'POST', $fields);
    check($status === 401, 'Guests must not remove.');
    [$status] = requestOffering('offerings.php', 'POST', $fields, $cookies[2]);
    check($status === 403, 'Travelers must not remove.');
    [$status] = requestOffering('offerings.php', 'POST', $fields, $cookies[1]);
    check($status === 404, 'Another owner removed the offering.');
    check($connection->execute_query('SELECT stars FROM offering_ratings WHERE offeringId = ?', [$offeringIds[0]])->num_rows === 1, 'Unauthorized request removed ratings.');
    foreach ([[], ['offeringId' => ['1']], ['offeringId' => '1.5'], ['offeringId' => 0]] as $invalid) {
        [$status] = requestOffering('offerings.php', 'POST', array_merge(['action' => 'remove'], $invalid), $cookies[0]);
        check($status === 400, 'Invalid offering ID accepted.');
    }
    [$status] = requestOffering('offerings.php', 'POST', ['action' => ['remove']], $cookies[0]);
    check($status === 400, 'Invalid action accepted.');
    [$status, $data] = requestOffering('offerings.php', 'POST', $fields, $cookies[0]);
    check($status === 200 && $data['removedId'] === $offeringIds[0], 'Removal failed.');
    check($connection->execute_query('SELECT id FROM offerings WHERE id = ?', [$offeringIds[0]])->num_rows === 0, 'Offering not removed.');
    check($connection->execute_query('SELECT stars FROM offering_ratings WHERE offeringId = ?', [$offeringIds[0]])->num_rows === 0, 'Related ratings not removed.');
    check($connection->execute_query('SELECT id FROM offerings WHERE id = ?', [$offeringIds[1]])->num_rows === 1, 'Other restaurant offering lost.');
    check($connection->execute_query('SELECT stars FROM offering_ratings WHERE offeringId = ?', [$offeringIds[1]])->num_rows === 1, 'Other restaurant ratings lost.');
    check($connection->execute_query('SELECT id FROM dishes WHERE id = ?', ['italy-1'])->num_rows === 1, 'Catalog dish lost.');
    check($connection->execute_query('SELECT stars FROM dish_ratings WHERE userId = ?', [$userIds[2]])->num_rows === 1, 'General dish rating lost.');
    check($connection->execute_query('SELECT dishId FROM saved_dishes WHERE userId = ?', [$userIds[2]])->num_rows === 1, 'Saved dish lost.');
    check($connection->execute_query('SELECT restaurantId FROM saved_restaurants WHERE userId = ?', [$userIds[2]])->num_rows === 1, 'Saved restaurant lost.');
    [$status, $data] = requestOffering('offerings.php', 'GET', [], $cookies[0]);
    check($status === 200 && $data['offerings'] === [], 'Removed offering still in owner list.');
    [$status, $data] = requestOffering('dish-restaurants.php?dishId=italy-1');
    check(!in_array($offeringIds[0], array_column($data['listings'], 'id'), true), 'Removed offering still public.');
    [$status] = requestOffering('offerings.php', 'POST', $fields, $cookies[0]);
    check($status === 404, 'Repeated removal should return not found.');
    [$status, $data] = requestOffering('offerings.php', 'POST', ['dishId' => 'italy-1', 'price' => '15.00'], $cookies[0]);
    check($status === 200 && $data['offering']['price'] === 15, 'Dish cannot be added again.');
    $offeringIds[] = $data['offering']['id'];
    check(end($offeringIds) !== $offeringIds[0], 'Readded offering reused removed ID.');
    [$status, $data] = requestOffering('offering-ratings.php?offeringId=' . end($offeringIds));
    check($status === 200 && $data['count'] === 0, 'Readded offering inherited old ratings.');
    echo "Passed: owner-only removal, related ratings cleanup, catalog/other restaurants preserved, public visibility and readding.\n";
} finally {
    try {
        foreach ($cookies as &$cookie) {
            if ($cookie !== '') requestOffering('logout.php', 'POST', [], $cookie);
        }
    } finally {
        foreach ($offeringIds as $id) $connection->execute_query('DELETE FROM offering_ratings WHERE offeringId = ?', [$id]);
        foreach ($offeringIds as $id) $connection->execute_query('DELETE FROM offerings WHERE id = ?', [$id]);
        foreach ($userIds as $id) {
            $connection->execute_query('DELETE FROM dish_ratings WHERE userId = ?', [$id]);
            $connection->execute_query('DELETE FROM saved_dishes WHERE userId = ?', [$id]);
            $connection->execute_query('DELETE FROM saved_restaurants WHERE userId = ?', [$id]);
        }
        foreach ($restaurantIds as $id) $connection->execute_query('DELETE FROM restaurants WHERE id = ?', [$id]);
        foreach ($userIds as $id) $connection->execute_query('DELETE FROM users WHERE id = ?', [$id]);
        echo "Temporary test records removed.\n";
    }
}
