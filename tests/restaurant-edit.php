<?php
// CLI integration check. Temporary accounts and restaurant data are removed.
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../backend/db.php';
if ($config['database'] !== 'tastejourney_starter') throw new Exception('Use the starter database.');
function check($condition, $message) {
    if (!$condition) throw new Exception($message);
}
function requestEdit($path, $method = 'GET', $fields = [], &$cookie = '') {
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
$offeringId = null;
$cookies = ['', '', ''];
$token = bin2hex(random_bytes(8));
$password = bin2hex(random_bytes(16));
$fields = ['countryId' => 'italy', 'name' => "Edit test $token", 'city' => 'Rome', 'address' => 'Test address', 'mapsUrl' => 'https://www.google.com/maps/place/Rome'];
try {
    foreach (['owner', 'owner', 'traveler'] as $index => $role) {
        $email = "edit-test-$token-$index@example.com";
        $connection->execute_query('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)',
            ['Restaurant edit test', $email, password_hash($password, PASSWORD_BCRYPT), $role]);
        $userIds[] = $connection->insert_id;
        [$status] = requestEdit('login.php', 'POST', ['email' => $email, 'password' => $password], $cookies[$index]);
        check($status === 200, 'Test login failed.');
    }
    [$status] = requestEdit('restaurants.php', 'POST', $fields);
    check($status === 401, 'Guests must not edit.');
    [$status] = requestEdit('restaurants.php', 'POST', $fields, $cookies[2]);
    check($status === 403, 'Travelers must not edit.');
    foreach ([0, 1] as $index) {
        [$status, $data] = requestEdit('restaurants.php', 'POST', $fields, $cookies[$index]);
        check($status === 201 && $data['restaurant']['status'] === 'pending', 'New restaurant submission changed.');
        $restaurantIds[] = $data['restaurant']['id'];
    }
    $connection->execute_query("UPDATE restaurants SET status = 'approved' WHERE id = ?", [$restaurantIds[0]]);
    $connection->execute_query('INSERT INTO offerings (restaurantId, dishId, price) VALUES (?, ?, ?)', [$restaurantIds[0], 'italy-1', 12]);
    $offeringId = $connection->insert_id;
    $connection->execute_query('INSERT INTO offering_ratings (userId, offeringId, stars) VALUES (?, ?, ?)', [$userIds[2], $offeringId, 5]);
    $connection->execute_query('INSERT INTO saved_restaurants (userId, restaurantId) VALUES (?, ?)', [$userIds[2], $restaurantIds[0]]);
    $changed = array_merge($fields, ['id' => $restaurantIds[1], 'ownerId' => $userIds[1], 'status' => 'approved', 'name' => "Updated $token", 'city' => 'Naples', 'address' => 'Updated address', 'mapsUrl' => 'https://maps.app.goo.gl/test-link']);
    [$status, $data] = requestEdit('restaurants.php', 'POST', $changed, $cookies[0]);
    check($status === 200 && $data['restaurant']['id'] === $restaurantIds[0], 'Edit inserted or changed another restaurant.');
    check($data['restaurant']['status'] === 'pending' && $data['restaurant']['city'] === 'Naples' && $data['restaurant']['name'] === "Updated $token" && $data['restaurant']['address'] === 'Updated address' && $data['restaurant']['mapsUrl'] === $changed['mapsUrl'], 'Edited details or reapproval incorrect.');
    [$status, $data] = requestEdit('restaurants.php', 'GET', [], $cookies[0]);
    check($status === 200 && $data['restaurant']['name'] === "Updated $token", 'Edit did not persist.');
    [$status, $data] = requestEdit('restaurants.php', 'GET', [], $cookies[1]);
    check($data['restaurant']['name'] === $fields['name'], 'Another owner restaurant was changed.');
    check($connection->execute_query('SELECT id FROM offerings WHERE id = ?', [$offeringId])->num_rows === 1, 'Offering lost.');
    check($connection->execute_query('SELECT stars FROM offering_ratings WHERE offeringId = ?', [$offeringId])->fetch_assoc()['stars'] === 5, 'Rating lost.');
    check($connection->execute_query('SELECT restaurantId FROM saved_restaurants WHERE userId = ?', [$userIds[2]])->num_rows === 1, 'Saved restaurant lost.');
    [$status, $data] = requestEdit('dish-restaurants.php?dishId=italy-1');
    check(!in_array($restaurantIds[0], array_column($data['listings'], 'restaurantId'), true), 'Edited pending restaurant still public.');
    foreach ([['countryId' => 'japan'], ['mapsUrl' => 'https://example.com/maps'], ['name' => ''], ['city' => ['Rome']]] as $invalid) {
        [$status] = requestEdit('restaurants.php', 'POST', array_merge($changed, $invalid), $cookies[0]);
        check($status === 400, 'Invalid edit accepted.');
    }
    $connection->execute_query("UPDATE restaurants SET status = 'rejected' WHERE id = ?", [$restaurantIds[0]]);
    [$status, $data] = requestEdit('restaurants.php', 'POST', $changed, $cookies[0]);
    check($status === 200 && $data['restaurant']['status'] === 'pending', 'Rejected restaurant cannot be resubmitted.');
    echo "Passed: create/edit, persistence, owner isolation, reapproval, validation and preservation of dishes, ratings and saves.\n";
} finally {
    try {
        foreach ($cookies as &$cookie) {
            if ($cookie !== '') requestEdit('logout.php', 'POST', [], $cookie);
        }
    } finally {
        if ($offeringId !== null) {
            $connection->execute_query('DELETE FROM offering_ratings WHERE offeringId = ?', [$offeringId]);
            $connection->execute_query('DELETE FROM offerings WHERE id = ?', [$offeringId]);
        }
        foreach ($restaurantIds as $id) $connection->execute_query('DELETE FROM saved_restaurants WHERE restaurantId = ?', [$id]);
        foreach ($restaurantIds as $id) $connection->execute_query('DELETE FROM restaurants WHERE id = ?', [$id]);
        foreach ($userIds as $id) $connection->execute_query('DELETE FROM users WHERE id = ?', [$id]);
        echo "Temporary test records removed.\n";
    }
}
