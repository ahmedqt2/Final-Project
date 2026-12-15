<?php
// CLI integration check. All temporary accounts and their saves are removed.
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
$cookies = ['', '', ''];
$token = bin2hex(random_bytes(8));
$password = bin2hex(random_bytes(16));
try {
    foreach (['traveler', 'traveler', 'owner'] as $index => $role) {
        $email = "saved-test-$token-$index@example.com";
        $connection->execute_query('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)',
            ['Saved dishes test', $email, password_hash($password, PASSWORD_BCRYPT), $role]);
        $userIds[] = $connection->insert_id;
        [$status] = requestSaved('login.php', 'POST', ['email' => $email, 'password' => $password], $cookies[$index]);
        check($status === 200, 'Test login failed.');
    }
    [$status] = requestSaved('saved-dishes.php');
    check($status === 401, 'Guest must not read saved dishes.');
    [$status] = requestSaved('saved-dishes.php', 'POST', ['dishId' => 'italy-1', 'action' => 'save']);
    check($status === 401, 'Guest must not save.');
    foreach (['GET', 'POST'] as $method) {
        [$status] = requestSaved('saved-dishes.php', $method, ['dishId' => 'italy-1', 'action' => 'save'], $cookies[2]);
        check($status === 403, 'Owners must not use traveler saves.');
    }
    [$status, $data] = requestSaved('saved-dishes.php', 'GET', [], $cookies[0]);
    check($status === 200 && $data['dishes'] === [], 'New traveler should have no saves.');
    for ($repeat = 0; $repeat < 2; $repeat++) {
        [$status, $data] = requestSaved('saved-dishes.php', 'POST', ['dishId' => 'italy-1', 'action' => 'save', 'userId' => $userIds[1]], $cookies[0]);
        check($status === 200 && $data['saved'] === true, 'Save failed.');
    }
    [$status, $data] = requestSaved('saved-dishes.php', 'GET', [], $cookies[0]);
    check($status === 200 && count($data['dishes']) === 1 && $data['dishes'][0]['id'] === 'italy-1', 'Save did not persist or was duplicated.');
    check($data['dishes'][0]['country'] === 'Italy' && isset($data['dishes'][0]['name'], $data['dishes'][0]['description']), 'Saved card fields missing.');
    [$status, $data] = requestSaved('saved-dishes.php', 'GET', ['userId' => $userIds[0]], $cookies[1]);
    check($status === 200 && $data['dishes'] === [], 'Another traveler accessed saves or posted userId was trusted.');
    requestSaved('saved-dishes.php', 'POST', ['dishId' => 'italy-1', 'action' => 'remove', 'userId' => $userIds[0]], $cookies[1]);
    [$status, $data] = requestSaved('saved-dishes.php', 'GET', [], $cookies[0]);
    check(count($data['dishes']) === 1, 'Another traveler removed a save.');
    foreach ([[], ['dishId' => ['italy-1'], 'action' => 'save'], ['dishId' => 'italy-1', 'action' => ['save']], ['dishId' => 'italy-1', 'action' => 'wrong']] as $fields) {
        [$status] = requestSaved('saved-dishes.php', 'POST', $fields, $cookies[0]);
        check($status === 400, 'Invalid input accepted.');
    }
    [$status] = requestSaved('saved-dishes.php', 'POST', ['dishId' => 'missing-' . $token, 'action' => 'save'], $cookies[0]);
    check($status === 404, 'Unknown dish accepted.');
    for ($repeat = 0; $repeat < 2; $repeat++) {
        [$status, $data] = requestSaved('saved-dishes.php', 'POST', ['dishId' => 'italy-1', 'action' => 'remove'], $cookies[0]);
        check($status === 200 && $data['saved'] === false, 'Remove failed.');
    }
    [$status, $data] = requestSaved('saved-dishes.php', 'GET', [], $cookies[0]);
    check($status === 200 && $data['dishes'] === [], 'Removed dish persisted.');
    [$status] = requestSaved('saved-dishes.php', 'DELETE', [], $cookies[0]);
    check($status === 405, 'Unexpected method accepted.');
    echo "Passed: saves, persistence, duplicate prevention, removal, account isolation and validation.\n";
} finally {
    try {
        foreach ($cookies as &$cookie) {
            if ($cookie !== '') requestSaved('logout.php', 'POST', [], $cookie);
        }
    } finally {
        foreach ($userIds as $id) $connection->execute_query('DELETE FROM saved_dishes WHERE userId = ?', [$id]);
        foreach ($userIds as $id) $connection->execute_query('DELETE FROM users WHERE id = ?', [$id]);
        echo "Temporary test accounts and saves removed.\n";
    }
}
