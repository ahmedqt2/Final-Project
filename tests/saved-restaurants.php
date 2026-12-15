<?php
// CLI integration check. Temporary accounts, restaurants and saves are removed.
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../backend/db.php';
if ($config['database'] !== 'tastejourney_starter') throw new Exception('Use the starter database.');
function check($condition, $message) {
    if (!$condition) throw new Exception($message);
}
function requestSaved($path, $method = 'GET', $fields = [], &$cookie = '') {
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
$restaurantId = null;
$cookies = ['', '', ''];
$token = bin2hex(random_bytes(8));
$password = bin2hex(random_bytes(16));
try {
    foreach (['traveler', 'traveler', 'owner'] as $index => $role) {
        $email = "saved-restaurant-test-$token-$index@example.com";
        $connection->execute_query('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)',
            ['Saved restaurant test', $email, password_hash($password, PASSWORD_BCRYPT), $role]);
        $userIds[] = $connection->insert_id;
        [$status] = requestSaved('login.php', 'POST', ['email' => $email, 'password' => $password], $cookies[$index]);
        check($status === 200, 'Test login failed.');
    }
    $connection->execute_query('INSERT INTO restaurants (ownerId, countryId, name, city, address, mapsUrl, status) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$userIds[2], 'italy', "Saved test $token", 'Rome', 'Test address', 'https://www.google.com/maps/place/Rome', 'approved']);
    $restaurantId = $connection->insert_id;
    $fields = ['restaurantId' => $restaurantId, 'action' => 'save', 'userId' => $userIds[1]];
    [$status] = requestSaved('saved-restaurants.php');
    check($status === 401, 'Guest must not read saves.');
    [$status] = requestSaved('saved-restaurants.php', 'POST', $fields);
    check($status === 401, 'Guest must not save.');
    foreach (['GET', 'POST'] as $method) {
        [$status] = requestSaved('saved-restaurants.php', $method, $fields, $cookies[2]);
        check($status === 403, 'Owner must not use traveler saves.');
    }
    [$status, $data] = requestSaved('saved-restaurants.php', 'GET', [], $cookies[0]);
    check($status === 200 && $data['restaurants'] === [], 'New traveler has unexpected saves.');
    for ($repeat = 0; $repeat < 2; $repeat++) {
        [$status, $data] = requestSaved('saved-restaurants.php', 'POST', $fields, $cookies[0]);
        check($status === 200 && $data['saved'] === true, 'Save failed.');
    }
    [$status, $data] = requestSaved('saved-restaurants.php', 'GET', [], $cookies[0]);
    check($status === 200 && count($data['restaurants']) === 1 && $data['restaurants'][0]['id'] === $restaurantId, 'Save duplicated or did not persist.');
    check($data['restaurants'][0]['country'] === 'Italy' && isset($data['restaurants'][0]['mapsUrl'], $data['restaurants'][0]['address']), 'Saved card fields missing.');
    check(!array_intersect(['ownerId', 'email', 'password'], array_keys($data['restaurants'][0])), 'Private fields exposed.');
    [$status, $data] = requestSaved('saved-restaurants.php', 'GET', ['userId' => $userIds[0]], $cookies[1]);
    check($data['restaurants'] === [], 'Saves leaked to another traveler.');
    requestSaved('saved-restaurants.php', 'POST', ['restaurantId' => $restaurantId, 'action' => 'remove', 'userId' => $userIds[0]], $cookies[1]);
    [$status, $data] = requestSaved('saved-restaurants.php', 'GET', [], $cookies[0]);
    check(count($data['restaurants']) === 1, 'Another traveler removed a save.');
    foreach (['pending', 'rejected'] as $statusValue) {
        $connection->execute_query('UPDATE restaurants SET status = ? WHERE id = ?', [$statusValue, $restaurantId]);
        [$status, $data] = requestSaved('saved-restaurants.php', 'GET', [], $cookies[0]);
        check($data['restaurants'] === [], 'Unapproved restaurant exposed.');
        [$status] = requestSaved('saved-restaurants.php', 'POST', $fields, $cookies[0]);
        check($status === 404, 'Unapproved restaurant saved.');
    }
    [$status, $data] = requestSaved('saved-restaurants.php', 'POST', ['restaurantId' => $restaurantId, 'action' => 'remove'], $cookies[0]);
    check($status === 200 && $data['saved'] === false, 'Hidden save cannot be removed.');
    $connection->execute_query("UPDATE restaurants SET status = 'approved' WHERE id = ?", [$restaurantId]);
    requestSaved('saved-restaurants.php', 'POST', $fields, $cookies[0]);
    for ($repeat = 0; $repeat < 2; $repeat++) {
        [$status, $data] = requestSaved('saved-restaurants.php', 'POST', ['restaurantId' => $restaurantId, 'action' => 'remove'], $cookies[0]);
        check($status === 200 && $data['saved'] === false, 'Repeated removal failed.');
    }
    [$status, $data] = requestSaved('saved-restaurants.php', 'GET', [], $cookies[0]);
    check($data['restaurants'] === [], 'Removed restaurant still saved.');
    foreach ([[], ['restaurantId' => ['1'], 'action' => 'save'], ['restaurantId' => '1.5', 'action' => 'save'], ['restaurantId' => $restaurantId, 'action' => ['save']]] as $invalid) {
        [$status] = requestSaved('saved-restaurants.php', 'POST', $invalid, $cookies[0]);
        check($status === 400, 'Invalid input accepted.');
    }
    [$status] = requestSaved('saved-restaurants.php', 'POST', ['restaurantId' => 4294967295, 'action' => 'save'], $cookies[0]);
    check($status === 404, 'Unknown restaurant accepted.');
    [$status] = requestSaved('saved-restaurants.php', 'DELETE', [], $cookies[0]);
    check($status === 405, 'Unexpected method accepted.');
    echo "Passed: persistence, duplicate prevention, removal, account isolation, approved-only visibility and validation.\n";
} finally {
    try {
        foreach ($cookies as &$cookie) {
            if ($cookie !== '') requestSaved('logout.php', 'POST', [], $cookie);
        }
    } finally {
        foreach ($userIds as $id) $connection->execute_query('DELETE FROM saved_restaurants WHERE userId = ?', [$id]);
        if ($restaurantId !== null) $connection->execute_query('DELETE FROM restaurants WHERE id = ?', [$restaurantId]);
        foreach ($userIds as $id) $connection->execute_query('DELETE FROM users WHERE id = ?', [$id]);
        echo "Temporary test accounts, restaurant and saves removed.\n";
    }
}
