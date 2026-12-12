<?php
// Keep session files outside the publicly served backend directory.
$sessionFolder = __DIR__ . '/../storage/sessions';
if (!is_dir($sessionFolder)) mkdir($sessionFolder, 0700, true);
session_save_path($sessionFolder);
session_name('tastejourney_starter');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'path' => '/',
]);
session_start();
