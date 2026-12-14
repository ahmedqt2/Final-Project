<?php
// CLI integration check. Temporary accounts, restaurants and ratings are removed.
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../backend/db.php';
if ($config['database'] !== 'tastejourney_starter') throw new Exception('Use the starter database.');

function check($condition, $message) {
    if (!$condition) throw new Exception($message);
}
function requestRating($path, $method = 'GET', $fields = [], &$cookie = '') {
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
    foreach (['traveler', 'traveler', 'owner'] as $index => $role) {
        $email = "rating-$token-$index@example.com";
        $connection->execute_query('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)',
            ['Rating test', $email, password_hash($password, PASSWORD_BCRYPT), $role]);
        $userIds[] = $connection->insert_id;
        [$status] = requestRating('login.php', 'POST', ['email' => $email, 'password' => $password], $cookies[$index]);
        check($status === 200, 'Test login failed.');
    }
    // Each owner has one restaurant. Two additional owners need no login sessions.
    foreach (['approved', 'approved', 'pending'] as $index => $status) {
        if ($index === 0) {
            $ownerId = $userIds[2];
        } else {
            $connection->execute_query('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)',
                ['Rating test owner', "rating-$token-owner-$index@example.com", password_hash($password, PASSWORD_BCRYPT), 'owner']);
            $ownerId = $connection->insert_id;
            $userIds[] = $ownerId;
        }
        $connection->execute_query('INSERT INTO restaurants (ownerId, countryId, name, city, address, mapsUrl, status) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$ownerId, 'italy', "Rating test $token $index", 'Rome', 'Test address', 'https://www.google.com/maps/place/Rome', $status]);
        $restaurantIds[] = $connection->insert_id;
        $connection->execute_query('INSERT INTO offerings (restaurantId, dishId, price) VALUES (?, ?, ?)', [end($restaurantIds), 'italy-1', 12]);
        $offeringIds[] = $connection->insert_id;
    }
    $path = 'offering-ratings.php?offeringId=' . $offeringIds[0];
    [$status, $data] = requestRating($path);
    check($status === 200 && $data === ['average' => null, 'count' => 0, 'myRating' => 0], 'Empty summary incorrect.');
    [$status] = requestRating('offering-ratings.php', 'POST', ['offeringId' => $offeringIds[0], 'stars' => 5]);
    check($status === 401, 'Guests must not vote.');
    [$status] = requestRating('offering-ratings.php', 'POST', ['offeringId' => $offeringIds[0], 'stars' => 5], $cookies[2]);
    check($status === 403, 'Owners must not vote.');
    foreach ([0, 6, '2.5', 'hello', ['5']] as $stars) {
        [$status] = requestRating('offering-ratings.php', 'POST', ['offeringId' => $offeringIds[0], 'stars' => $stars], $cookies[0]);
        check($status === 400, 'Invalid stars accepted.');
    }
    [$status, $data] = requestRating('offering-ratings.php', 'POST', ['offeringId' => $offeringIds[0], 'stars' => 5, 'userId' => $userIds[1]], $cookies[0]);
    check($status === 200 && $data['myRating'] === 5 && $data['count'] === 1, 'Vote failed.');
    [$status, $data] = requestRating('offering-ratings.php', 'POST', ['offeringId' => $offeringIds[0], 'stars' => 3], $cookies[0]);
    check($status === 200 && $data['average'] == 3 && $data['count'] === 1, 'Update duplicated vote.');
    [$status, $data] = requestRating('offering-ratings.php', 'POST', ['offeringId' => $offeringIds[0], 'stars' => 4], $cookies[1]);
    check($status === 200 && $data['average'] === 3.5 && $data['count'] === 2, 'Average incorrect.');
    [$status, $data] = requestRating('dish-restaurants.php?dishId=italy-1');
    check($status === 200, 'Restaurant listings failed.');
    $ids = array_column($data['listings'], 'id');
    $rated = $data['listings'][array_search($offeringIds[0], $ids, true)];
    $unrated = $data['listings'][array_search($offeringIds[1], $ids, true)];
    check($rated['average'] === 3.5 && $rated['ratingCount'] === 2, 'Listing summary incorrect or vote join duplicated rows.');
    check($unrated['average'] === null && $unrated['ratingCount'] === 0, 'Unrated listing missing or incorrect.');
    check(count(array_keys($ids, $offeringIds[0], true)) === 1, 'Rated offering duplicated in listings.');
    check(!in_array($offeringIds[2], $ids, true), 'Pending offering leaked through rating join.');
    check(!array_key_exists('myRating', $rated) && !array_key_exists('userId', $rated), 'Public summaries exposed personal data.');
    [$status, $data] = requestRating($path, 'GET', [], $cookies[0]);
    check($status === 200 && $data['myRating'] === 3, 'Personal vote did not persist or client userId was trusted.');
    [$status, $data] = requestRating($path);
    check($status === 200 && $data['myRating'] === 0 && $data['count'] === 2, 'Personal vote exposed.');
    [$status, $data] = requestRating('offering-ratings.php?offeringId=' . $offeringIds[1]);
    check($status === 200 && $data['count'] === 0, 'Votes leaked to another restaurant serving the same dish.');
    foreach (['GET', 'POST'] as $method) {
        [$status] = requestRating('offering-ratings.php?offeringId=' . $offeringIds[2], $method, ['offeringId' => $offeringIds[2], 'stars' => 5], $cookies[0]);
        check($status === 404, 'Pending restaurant offering exposed.');
    }
    $connection->execute_query("UPDATE restaurants SET status = 'rejected' WHERE id = ?", [$restaurantIds[2]]);
    [$status] = requestRating('offering-ratings.php?offeringId=' . $offeringIds[2]);
    check($status === 404, 'Rejected restaurant offering exposed.');
    foreach (['', '?offeringId[]=1', '?offeringId=hello'] as $query) {
        [$status] = requestRating('offering-ratings.php' . $query);
        check($status === 400, 'Invalid offering ID accepted.');
    }
    [$status] = requestRating($path, 'DELETE');
    check($status === 405, 'Unexpected method accepted.');
    echo "Passed: updates, averages, public listing summaries, restaurant isolation, persistence, authorization and input validation.\n";
} finally {
    foreach ($cookies as &$cookie) {
        if ($cookie !== '') requestRating('logout.php', 'POST', [], $cookie);
    }
    foreach ($offeringIds as $id) $connection->execute_query('DELETE FROM offering_ratings WHERE offeringId = ?', [$id]);
    foreach ($offeringIds as $id) $connection->execute_query('DELETE FROM offerings WHERE id = ?', [$id]);
    foreach ($restaurantIds as $id) $connection->execute_query('DELETE FROM restaurants WHERE id = ?', [$id]);
    foreach ($userIds as $id) $connection->execute_query('DELETE FROM users WHERE id = ?', [$id]);
    echo "Temporary test records removed.\n";
}
