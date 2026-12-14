<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    echo json_encode(['error' => 'Use GET or POST for restaurant dish ratings.']);
    exit;
}
$offeringId = $_GET['offeringId'] ?? null;
if ($method === 'POST') {
    $offeringId = $_POST['offeringId'] ?? null;
}
$offeringId = filter_var($offeringId, FILTER_VALIDATE_INT);
if ($offeringId === false || $offeringId < 1) {
    http_response_code(400);
    echo json_encode(['error' => 'Choose a restaurant dish.']);
    exit;
}
try {
    require __DIR__ . '/session-start.php';
    require __DIR__ . '/db.php';
    $offering = $connection->execute_query(
        "SELECT o.id FROM offerings o JOIN restaurants r ON r.id = o.restaurantId
         WHERE o.id = ? AND r.status = 'approved'", [$offeringId]
    )->fetch_assoc();
    if (!$offering) {
        http_response_code(404);
        echo json_encode(['error' => 'Restaurant dish not found.']);
        exit;
    }
    if ($method === 'POST') {
        if (!isset($_SESSION['userId'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Please log in as a traveler.']);
            exit;
        }
        $user = $connection->execute_query('SELECT id, role FROM users WHERE id = ?', [$_SESSION['userId']])->fetch_assoc();
        if (!$user) {
            http_response_code(401);
            echo json_encode(['error' => 'Please log in again.']);
            exit;
        }
        if ($user['role'] !== 'traveler') {
            http_response_code(403);
            echo json_encode(['error' => 'Only travelers can rate restaurant dishes.']);
            exit;
        }
        $stars = filter_var($_POST['stars'] ?? null, FILTER_VALIDATE_INT);
        if ($stars === false || $stars < 1 || $stars > 5) {
            http_response_code(400);
            echo json_encode(['error' => 'Choose a whole number from 1 to 5 stars.']);
            exit;
        }
        $connection->execute_query(
            'INSERT INTO offering_ratings (userId, offeringId, stars) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE stars = VALUES(stars)',
            [$user['id'], $offeringId, $stars]
        );
    }
    $summary = $connection->execute_query('SELECT AVG(stars) AS averageStars, COUNT(*) AS ratingCount FROM offering_ratings WHERE offeringId = ?', [$offeringId])->fetch_assoc();
    $average = null;
    if ($summary['averageStars'] !== null) {
        $average = (float) $summary['averageStars'];
    }
    $myRating = 0;
    if (isset($_SESSION['userId'])) {
        $saved = $connection->execute_query('SELECT stars FROM offering_ratings WHERE userId = ? AND offeringId = ?', [$_SESSION['userId'], $offeringId])->fetch_assoc();
        if ($saved) {
            $myRating = (int) $saved['stars'];
        }
    }
    echo json_encode(['average' => $average, 'count' => (int) $summary['ratingCount'], 'myRating' => $myRating]);
} catch (Throwable $error) {
    http_response_code(500);
    error_log($error->getMessage());
    echo json_encode(['error' => 'Could not load or save the restaurant dish rating. Please try again.']);
}
