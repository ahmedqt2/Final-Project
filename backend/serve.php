<?php
// Local development server with a project-owned temporary upload folder.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$temporary = __DIR__ . '/../storage/upload-tmp';
if (!is_dir($temporary)) mkdir($temporary, 0700, true);
$command = escapeshellarg(PHP_BINARY)
    . ' -d upload_tmp_dir=' . escapeshellarg(realpath($temporary))
    . ' -d upload_max_filesize=2M -d post_max_size=3M'
    . ' -S 127.0.0.1:8001 -t ' . escapeshellarg(__DIR__);
passthru($command, $status);
exit($status);
