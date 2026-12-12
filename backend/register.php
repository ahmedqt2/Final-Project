<?php
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['error' => 'Use POST to register.']);
    exit;
}

// FormData from React is available in PHP's built-in $_POST array.
foreach (['name', 'email', 'password', 'role'] as $field) {
    if (!isset($_POST[$field]) || !is_string($_POST[$field])) {
        http_response_code(400);
        echo json_encode(['error' => 'Name, email, password and account type are required.']);
        exit;
    }
}
$name = trim($_POST['name']);
$email = strtolower(trim($_POST['email']));
$password = $_POST['password'];
$role = $_POST['role'];

if ($name === '' || mb_strlen($name) > 100) {
    $error = 'Enter a name of 1 to 100 characters.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    $error = 'Enter a valid email address.';
} elseif (mb_strlen($password) < 8 || strlen($password) > 72) {
    $error = 'Use at least 8 characters and no more than 72 bytes for your password.';
} elseif (!in_array($role, ['traveler', 'owner'], true)) {
    $error = 'Choose traveler or restaurant owner.';
}
if (isset($error)) {
    http_response_code(400);
    echo json_encode(['error' => $error]);
    exit;
}

try {
    require __DIR__ . '/db.php';
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $connection->execute_query(
        'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)',
        [$name, $email, $hash, $role]
    );
    http_response_code(201);
    echo json_encode(['message' => 'Account created. Login will be available in the next stage.']);
} catch (Throwable $error) {
    if ($error instanceof mysqli_sql_exception && $error->getCode() === 1062) {
        http_response_code(409);
        echo json_encode(['error' => 'An account with this email already exists.']);
    } else {
        http_response_code(500);
        error_log($error->getMessage());
        echo json_encode(['error' => 'Could not create the account. Please try again.']);
    }
}
