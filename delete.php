<?php

$config = require __DIR__ . '/config.php';

$USER      = $config['auth']['user'];
$PASS      = $config['auth']['pass'];
$WIKI_PATH = $config['wiki_path'];

if (
    !isset($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']) ||
    $_SERVER['PHP_AUTH_USER'] !== $USER ||
    $_SERVER['PHP_AUTH_PW'] !== $PASS
) {
    http_response_code(401);
    echo json_encode(['error' => 'unauthorized']);
    exit;
}

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$page = $data['page'] ?? '';

if (!preg_match('/^[a-zA-Z0-9\-\/]+$/', $page) || strpos($page, '..') !== false) {
    echo json_encode(['error' => 'página inválida']);
    exit;
}

// No permitir borrar index
if ($page === 'index') {
    echo json_encode(['error' => 'no se puede borrar el índice']);
    exit;
}

$file = $WIKI_PATH . '/' . $page . '.md';

if (!file_exists($file)) {
    echo json_encode(['error' => 'no existe']);
    exit;
}

// Leer el markdown para encontrar imágenes referenciadas
$md = file_get_contents($file);

// Busca img.php?path=... en cualquier contexto del markdown
preg_match_all('/img\.php\?path=([^\s\)\]"\']+)/', $md, $matches);

$deleted_imgs = [];
$errors_imgs  = [];

foreach ($matches[1] as $encoded) {
    $imgRelPath = rawurldecode($encoded);

    // Validar de nuevo antes de borrar
    if (strpos($imgRelPath, '..') !== false) continue;
    if (!preg_match('/^[a-zA-Z0-9\-\/_.]+$/', $imgRelPath)) continue;

    $imgFile = $WIKI_PATH . '/' . $imgRelPath;

    if (file_exists($imgFile) && is_file($imgFile)) {
        if (unlink($imgFile)) {
            $deleted_imgs[] = $imgRelPath;

            // Limpiar directorio de imágenes si quedó vacío
            $dir = dirname($imgFile);
            if (is_dir($dir) && count(glob($dir . '/*')) === 0) {
                rmdir($dir);
            }
        } else {
            $errors_imgs[] = $imgRelPath;
        }
    }
}

// Borrar el .md
if (!unlink($file)) {
    echo json_encode(['error' => 'no se pudo borrar el archivo']);
    exit;
}

// Limpiar carpeta si quedó vacía (sin .md ni subcarpetas)
$docDir = dirname($file);
if ($docDir !== $WIKI_PATH && is_dir($docDir)) {
    $remaining = glob($docDir . '/*');
    if (count($remaining) === 0) {
        rmdir($docDir);
    }
}

echo json_encode([
    'ok'           => true,
    'deleted_imgs' => $deleted_imgs,
    'errors_imgs'  => $errors_imgs,
]);
