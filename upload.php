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
    echo json_encode(['error' => 'unauthorized']);
    exit;
}

header('Content-Type: application/json');

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['error' => 'no image received']);
    exit;
}

// Validar que sea imagen real por MIME, no solo extensión
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($_FILES['image']['tmp_name']);

$allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml'];
if (!in_array($mime, $allowed, true)) {
    echo json_encode(['error' => 'tipo de archivo no permitido']);
    exit;
}

// docPath: e.g. "doc/python" → carpeta "doc", o "" para raíz
$docPath = $_POST['docPath'] ?? '';

// Sanitizar docPath: solo letras, números, guiones y slash
if (!preg_match('/^[a-zA-Z0-9\-\/]*$/', $docPath) || strpos($docPath, '..') !== false) {
    $docPath = '';
}

// Determinar carpeta destino: wiki/{folder}/images/ o wiki/images/
$parts = explode('/', trim($docPath, '/'));
$folder = (count($parts) > 1 || ($parts[0] !== '' && count($parts) === 1 && strpos($docPath, '/') !== false))
    ? $parts[0]
    : '';

// Si el docPath tiene carpeta (ej: "doc/python"), imágenes van a wiki/doc/images/
// Si es raíz (ej: "python"), van a wiki/images/
if (count($parts) >= 2 && $parts[0] !== '') {
    $imgDir = $WIKI_PATH . '/' . $parts[0] . '/images';
} else {
    $imgDir = $WIKI_PATH . '/images';
}

if (!is_dir($imgDir)) {
    mkdir($imgDir, 0755, true);
}

// Nombre único: timestamp + random + extensión original
$ext = match($mime) {
    'image/jpeg'   => 'jpg',
    'image/png'    => 'png',
    'image/gif'    => 'gif',
    'image/webp'   => 'webp',
    'image/svg+xml' => 'svg',
    default        => 'bin'
};

$filename = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$dest = $imgDir . '/' . $filename;

if (!move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
    echo json_encode(['error' => 'error al guardar']);
    exit;
}

// Construir path relativo dentro de wiki/ para pasarlo a img.php
$wikiBase = str_replace('\\', '/', $WIKI_PATH);
$destNorm = str_replace('\\', '/', $dest);
$imgRelPath = ltrim(str_replace($wikiBase, '', $destNorm), '/');

// URL servida por img.php (no requiere acceso estático a wiki/)
$url = 'img.php?path=' . rawurlencode($imgRelPath);

echo json_encode(['url' => $url]);
