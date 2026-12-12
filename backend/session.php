<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['error' => 'Use GET to check the session.']);
    exit;
}
try {
    require __DIR__ . '/session-start.php';
    $user = null;
    if (isset($_SESSION['userId'])) {
        require __DIR__ . '/db.php';
        $user = $connection->execute_query(
            'SELECT id, name, email, role FROM users WHERE id = ?',
            [$_SESSION['userId']]
        )->fetch_assoc();
        if (!$user) unset($_SESSION['userId']);
    }
    echo json_encode(['user' => $user]);
} catch (Throwable $error) {
    http_response_code(500);
    error_log($error->getMessage());
    echo json_encode(['error' => 'Could not check your login session.']);
}
