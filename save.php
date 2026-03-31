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

$data = json_decode(file_get_contents("php://input"), true);

$name     = $data['name']      ?? '';
$content  = $data['content']   ?? '';
$overwrite = $data['overwrite'] ?? false;

// Permite letras, números, guiones y slash; bloquea path traversal
if (!preg_match('/^[a-zA-Z0-9\-\/]+$/', $name) || strpos($name, '..') !== false) {
    echo "nombre inválido";
    exit;
}

$file = $WIKI_PATH . "/$name.md";

if (file_exists($file) && !$overwrite) {
    echo "ya existe";
    exit;
}

// Crear subdirectorio si no existe
$dir = dirname($file);
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

file_put_contents($file, $content);

echo "ok";
