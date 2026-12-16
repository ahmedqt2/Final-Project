<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['error' => 'Use POST to add a dish.']);
    exit;
}
$imagePath = null;
$created = false;
try {
    require __DIR__ . '/session-start.php';
    require __DIR__ . '/db.php';
    if (!isset($_SESSION['userId'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Please log in.']);
        exit;
    }
    $user = $connection->execute_query('SELECT role FROM users WHERE id = ?', [$_SESSION['userId']])->fetch_assoc();
    if (!$user) {
        http_response_code(401);
        echo json_encode(['error' => 'Please log in again.']);
        exit;
    }
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Only administrators can add catalog dishes.']);
        exit;
    }
    $fields = [];
    foreach (['countryId' => 50, 'name' => 100, 'description' => 2000] as $field => $limit) {
        if (!isset($_POST[$field]) || !is_string($_POST[$field]) || trim($_POST[$field]) === '' || mb_strlen(trim($_POST[$field])) > $limit) {
            http_response_code(400);
            echo json_encode(['error' => 'Enter a valid ' . $field . '.']);
            exit;
        }
        $fields[$field] = trim($_POST[$field]);
    }
    if (!$connection->execute_query('SELECT id FROM countries WHERE id = ?', [$fields['countryId']])->fetch_assoc()) {
        http_response_code(400);
        echo json_encode(['error' => 'Choose an existing country.']);
        exit;
    }
    if ($connection->execute_query('SELECT id FROM dishes WHERE countryId = ? AND name = ?', [$fields['countryId'], $fields['name']])->fetch_assoc()) {
        http_response_code(409);
        echo json_encode(['error' => 'A dish with this name already exists in that country.']);
        exit;
    }
    $image = '';
    $photo = $_FILES['image'] ?? null;
    if ($photo !== null) {
        if (!isset($photo['error']) || !is_int($photo['error'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Choose one dish photo.']);
            exit;
        }
        if ($photo['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($photo['error'] !== UPLOAD_ERR_OK || $photo['size'] > 2 * 1024 * 1024) {
                http_response_code(400);
                echo json_encode(['error' => 'Choose a JPEG, PNG or WebP photo up to 2 MB.']);
                exit;
            }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($photo['tmp_name']);
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($extensions[$mime]) || !@getimagesize($photo['tmp_name'])) {
                http_response_code(400);
                echo json_encode(['error' => 'The photo must be a real JPEG, PNG or WebP image.']);
                exit;
            }
            $folder = __DIR__ . '/uploads/dishes';
            if (!is_dir($folder)) mkdir($folder, 0755, true);
            $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
            $imagePath = $folder . '/' . $filename;
            if (!move_uploaded_file($photo['tmp_name'], $imagePath)) throw new Exception('Could not store the photo.');
            $image = '/api/uploads/dishes/' . $filename;
        }
    }
    $id = 'dish-' . bin2hex(random_bytes(12));
    $connection->execute_query('INSERT INTO dishes (id, countryId, name, description, image) VALUES (?, ?, ?, ?, ?)',
        [$id, $fields['countryId'], $fields['name'], $fields['description'], $image]);
    $created = true;
    http_response_code(201);
    echo json_encode(['dish' => ['id' => $id, 'countryId' => $fields['countryId'], 'name' => $fields['name'], 'description' => $fields['description'], 'image' => $image]], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    if (!$created && $imagePath !== null && is_file($imagePath)) unlink($imagePath);
    http_response_code(500);
    error_log($error->getMessage());
    echo json_encode(['error' => 'Could not add the dish. Please try again.']);
}
