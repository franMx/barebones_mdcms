<?php

$config = require __DIR__ . '/config.php';

$USER = $config['auth']['user'];
$PASS = $config['auth']['pass'];
$WIKI_PATH = $config['wiki_path'];

if (
    !isset($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']) ||
    $_SERVER['PHP_AUTH_USER'] !== $USER ||
    $_SERVER['PHP_AUTH_PW'] !== $PASS
) {
    http_response_code(401);
    exit;
}

$path = $_GET['path'] ?? '';

// Bloquear path traversal
if (!preg_match('/^[a-zA-Z0-9\-\/_.]+$/', $path) || strpos($path, '..') !== false) {
    http_response_code(400);
    exit;
}

$file = $WIKI_PATH . '/' . $path;

if (!file_exists($file) || !is_file($file)) {
    http_response_code(404);
    exit;
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file);

$allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml'];
if (!in_array($mime, $allowed, true)) {
    http_response_code(403);
    exit;
}

header('Content-Type: ' . $mime);
header('Cache-Control: max-age=86400');
readfile($file);
