<?php
// Run locally in the terminal; this script cannot promote accounts over HTTP.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$email = strtolower(trim($argv[1] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php backend/make-admin.php your-email@example.com\nRegister that account on the website first.\n");
    exit(1);
}
require __DIR__ . '/db.php';
if (!$connection->execute_query('SELECT id FROM users WHERE email = ?', [$email])->fetch_assoc()) {
    fwrite(STDERR, "Account not found. Register it on the website first.\n");
    exit(1);
}
$connection->execute_query("UPDATE users SET role = 'admin' WHERE email = ?", [$email]);
echo "Administrator role assigned. Log in or refresh the website to update your account.\n";
