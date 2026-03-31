<?php

// =======================
// 🔐 AUTH CONFIG
// =======================
$config = require __DIR__ . '/config.php';

$USER = $config['auth']['user'];
$PASS = $config['auth']['pass'];
$WIKI_PATH = $config['wiki_path'];

if (
    !isset($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']) ||
    $_SERVER['PHP_AUTH_USER'] !== $USER ||
    $_SERVER['PHP_AUTH_PW'] !== $PASS
) {
    header('WWW-Authenticate: Basic realm="Mi Wiki Privada"');
    header('HTTP/1.0 401 Unauthorized');
    echo 'Acceso requerido';
    exit;
}

// =======================
// 📄 PAGE ROUTER
// =======================
$page = $_GET['page'] ?? 'index';

// Permite letras, números, guiones y slash, pero bloquea path traversal
if (!preg_match('/^[a-zA-Z0-9\-\/]+$/', $page) || strpos($page, '..') !== false) {
    die('Página inválida');
}

$file = __DIR__ . "/wiki/$page.md";

if (!file_exists($file)) {
    $file = __DIR__ . "/wiki/index.md";
    $page = 'index';
}

$content = file_get_contents($file);

// Carpeta activa (para auto-expand del acordeón)
$pageParts = explode('/', $page);
$activeFolder = count($pageParts) > 1 ? $pageParts[0] : null;
$title = ucfirst(end($pageParts));

// =======================
// 📂 SIDEBAR FILES - agrupados por carpeta
// =======================
$files = glob(__DIR__ . "/wiki/**/*.md");
$rootFiles = glob(__DIR__ . "/wiki/*.md");

// Combinar y deduplicar
$allFiles = array_merge($rootFiles ?: [], $files ?: []);
$allFiles = array_unique($allFiles);

// Agrupar: _root = archivos en la raíz, resto = carpeta => archivos
$groups = ['_root' => []];
foreach ($allFiles as $f) {
    $rel = str_replace(__DIR__ . '/wiki/', '', str_replace('\\', '/', $f));
    $parts = explode('/', $rel);
    if (count($parts) === 1) {
        $groups['_root'][] = $f;
    } else {
        $folder = $parts[0];
        if (!isset($groups[$folder])) {
            $groups[$folder] = [];
        }
        $groups[$folder][] = $f;
    }
}

// Ordenar carpetas y archivos dentro de cada grupo
ksort($groups);
foreach ($groups as $k => &$g) {
    usort($g, fn($a, $b) => strcmp(basename($a), basename($b)));
}
unset($g);

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title) ?> - Mi Wiki</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div id="sidebar">
    <input type="text" id="search" placeholder="Buscar...">
    <button onclick="openEditor()">+ Crear doc</button>

    <?php
    // Archivos en raíz primero
    foreach ($groups['_root'] as $f):
        $name = basename($f, '.md');
        $active = ($name === $page) ? 'active' : '';
    ?>
        <a href="?page=<?= $name ?>" class="sidebar-link <?= $active ?>"><?= ucfirst($name) ?></a>
    <?php endforeach; ?>

    <?php
    // Carpetas con acordeón
    foreach ($groups as $folder => $folderFiles):
        if ($folder === '_root') continue;
        $isOpen = ($folder === $activeFolder) ? 'open' : '';
    ?>
        <div class="folder-group <?= $isOpen ?>" data-folder="<?= htmlspecialchars($folder) ?>">
            <div class="folder-header" onclick="toggleFolder(this)">
                <span class="folder-arrow">▶</span>
                <span>📁 <?= htmlspecialchars($folder) ?></span>
            </div>
            <div class="folder-files">
                <?php foreach ($folderFiles as $f):
                    $rel = str_replace(__DIR__ . '/wiki/', '', str_replace('\\', '/', $f));
                    $pageName = preg_replace('/\.md$/', '', $rel);
                    $label = ucfirst(basename($f, '.md'));
                    $active = ($pageName === $page) ? 'active' : '';
                ?>
                    <a href="?page=<?= htmlspecialchars($pageName) ?>" class="sidebar-link <?= $active ?>"><?= htmlspecialchars($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div id="main">
    <div id="breadcrumbs">
        <a href="?page=index">Inicio</a>
        <?php foreach ($pageParts as $i => $part): ?>
            <?php if ($i < count($pageParts) - 1): ?>
                / <?= htmlspecialchars($part) ?>
            <?php else: ?>
                / <?= htmlspecialchars($part) ?>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <button onclick="editDoc('<?= htmlspecialchars($page) ?>')">✏️ Editar</button>
    <?php if ($page !== 'index'): ?>
    <button class="btn-delete" onclick="deleteDoc('<?= htmlspecialchars($page) ?>')">🗑 Borrar</button>
    <?php endif; ?>

    <div id="content" style="display:none;"><?= htmlspecialchars($content) ?></div>
</div>

<div id="editorModal" style="display:none;">
    <div id="editorContainer">
        <input id="docName" placeholder="nombre-del-doc  o  carpeta/nombre">
        <div id="editor"></div>
        <div id="editorButtons">
            <button onclick="saveDoc()">💾 Guardar</button>
            <button onclick="closeEditor()">✖ Cerrar</button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
<link rel="stylesheet" href="https://uicdn.toast.com/editor/latest/toastui-editor.min.css">
<script src="https://uicdn.toast.com/editor/latest/toastui-editor-all.min.js"></script>
<script>
    const currentPage = <?= json_encode($page) ?>;
    const activeFolder = <?= json_encode($activeFolder) ?>;
</script>
<script src="app.js"></script>

</body>
</html>
