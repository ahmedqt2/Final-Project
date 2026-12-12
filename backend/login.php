<?php
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['error' => 'Use POST to log in.']);
    exit;
}
// React sends this header; cross-site HTML forms cannot add it.
if (($_SERVER['HTTP_X_TASTEJOURNEY'] ?? '') !== '1') {
    http_response_code(403);
    echo json_encode(['error' => 'Use the TasteJourney login form.']);
    exit;
}
foreach (['email', 'password'] as $field) {
    if (!isset($_POST[$field]) || !is_string($_POST[$field])) {
        http_response_code(400);
        echo json_encode(['error' => 'Email and password are required.']);
        exit;
    }
}
$email = strtolower(trim($_POST['email']));
$password = $_POST['password'];
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 || $password === '' || strlen($password) > 72) {
    http_response_code(400);
    echo json_encode(['error' => 'Enter a valid email and password.']);
    exit;
}

try {
    require __DIR__ . '/db.php';
    require __DIR__ . '/session-start.php';
    $user = $connection->execute_query('SELECT id, name, email, password, role FROM users WHERE email = ?', [$email])->fetch_assoc();
    if (!$user || !password_verify($password, $user['password'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Email or password is incorrect.']);
        exit;
    }
    session_regenerate_id(true);
    $_SESSION['userId'] = (int) $user['id'];
    unset($user['password']);
    echo json_encode(['user' => $user]);
} catch (Throwable $error) {
    http_response_code(500);
    error_log($error->getMessage());
    echo json_encode(['error' => 'Could not log in. Please try again.']);
}
