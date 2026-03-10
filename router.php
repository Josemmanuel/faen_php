<?php
// router.php — Solo para desarrollo local con "php -S"
// Simula el comportamiento del .htaccess

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Servir archivos estáticos si existen
if ($uri !== '/' && file_exists(__DIR__ . $uri)) {
    return false; // PHP lo sirve directamente
}

// Rutas de autenticación
if (preg_match('#^/api/auth/(.+)$#', $uri, $m)) {
    $_GET['action'] = $m[1];
    require __DIR__ . '/api/auth/index.php';
    exit();
}

// Config: preinscripcion
if (preg_match('#^/api/config/preinscripcion/?$#', $uri)) {
    $_GET['action'] = 'preinscripcion';
    require __DIR__ . '/api/config/index.php';
    exit();
}

// Config: claustros con link
if (preg_match('#^/api/config/claustros/([^/]+)/links/([^/]+)/?$#', $uri, $m)) {
    $_GET['action'] = 'claustros';
    $_GET['subid']  = $m[1];
    $_GET['linkid'] = $m[2];
    require __DIR__ . '/api/config/index.php';
    exit();
}

// Config: claustros con links (sin linkid)
if (preg_match('#^/api/config/claustros/([^/]+)/links/?$#', $uri, $m)) {
    $_GET['action'] = 'claustros';
    $_GET['subid']  = $m[1];
    require __DIR__ . '/api/config/index.php';
    exit();
}

// Config: claustro específico
if (preg_match('#^/api/config/claustros/([^/]+)/?$#', $uri, $m)) {
    $_GET['action'] = 'claustros';
    $_GET['subid']  = $m[1];
    require __DIR__ . '/api/config/index.php';
    exit();
}

// Config: claustros lista
if (preg_match('#^/api/config/claustros/?$#', $uri)) {
    $_GET['action'] = 'claustros';
    require __DIR__ . '/api/config/index.php';
    exit();
}

// Users: roles con ID
if (preg_match('#^/api/users/roles/([^/]+)/?$#', $uri, $m)) {
    $_GET['action'] = 'roles';
    $_GET['id']     = $m[1];
    require __DIR__ . '/api/users/index.php';
    exit();
}

// Users: roles lista
if (preg_match('#^/api/users/roles/?$#', $uri)) {
    $_GET['action'] = 'roles';
    require __DIR__ . '/api/users/index.php';
    exit();
}

// Users: permisos
if (preg_match('#^/api/users/([^/]+)/permissions/?$#', $uri, $m)) {
    $_GET['id']     = $m[1];
    $_GET['action'] = 'permissions';
    require __DIR__ . '/api/users/index.php';
    exit();
}

// Users con ID
if (preg_match('#^/api/users/([^/]+)/?$#', $uri, $m)) {
    $_GET['id'] = $m[1];
    require __DIR__ . '/api/users/index.php';
    exit();
}

// Users lista
if (preg_match('#^/api/users/?$#', $uri)) {
    require __DIR__ . '/api/users/index.php';
    exit();
}

// Marcar mensaje como leído
if (preg_match('#^/api/mensajes/([^/]+)/leido/?$#', $uri, $m)) {
    $_GET['id']     = $m[1];
    $_GET['action'] = 'leido';
    require __DIR__ . '/api/mensajes/index.php';
    exit();
}

// Alias: /api/documents → /api/documentos
if (preg_match('#^/api/documents/([^/]+)/?$#', $uri, $m)) {
    $_GET['id'] = $m[1];
    require __DIR__ . '/api/documentos/index.php';
    exit();
}
if (preg_match('#^/api/documents/?$#', $uri)) {
    require __DIR__ . '/api/documentos/index.php';
    exit();
}

// Recursos genéricos con ID: /api/news/xxx, /api/carreras/xxx, etc.
if (preg_match('#^/api/(news|carreras|autoridades|galeria|documentos|mensajes)/([^/]+)/?$#', $uri, $m)) {
    $_GET['id'] = $m[2];
    require __DIR__ . '/api/' . $m[1] . '/index.php';
    exit();
}

// Recursos genéricos sin ID
if (preg_match('#^/api/(news|carreras|autoridades|galeria|documentos|mensajes)/?$#', $uri, $m)) {
    require __DIR__ . '/api/' . $m[1] . '/index.php';
    exit();
}


// ─── Noticias CEFAEN ─────────────────────────────────────────────
if (preg_match('#^/api/noticias_cefaen/([^/]+)/?$#', $uri, $m)) {
    $_GET['id'] = $m[1];
    require __DIR__ . '/api/noticias_cefaen/index.php';
    exit();
}
if (preg_match('#^/api/noticias_cefaen/?$#', $uri)) {
    require __DIR__ . '/api/noticias_cefaen/index.php';
    exit();
}

// ─── Códigos de Acceso ──────────────────────────────────────────

if (preg_match('#^/api/codigos/validar/?$#', $uri)) {
    $_GET['action'] = 'validar';
    require __DIR__ . '/api/codigos/index.php';
    exit();
}
if (preg_match('#^/api/codigos/([^/]+)/?$#', $uri, $m)) {
    $_GET['id'] = $m[1];
    require __DIR__ . '/api/codigos/index.php';
    exit();
}
if (preg_match('#^/api/codigos/?$#', $uri)) {
    require __DIR__ . '/api/codigos/index.php';
    exit();
}

// ─── Biblioteca Virtual ──────────────────────────────────────────

if (preg_match('#^/api/biblioteca/?$#', $uri)) {
    require __DIR__ . '/api/biblioteca/index.php';
    exit();
}
if (preg_match('#^/api/biblioteca/([^/]+)/archivos/([^/]+)/?$#', $uri, $m)) {
    $_GET['id'] = $m[1]; $_GET['action'] = 'archivos'; $_GET['subid'] = $m[2];
    require __DIR__ . '/api/biblioteca/index.php';
    exit();
}
if (preg_match('#^/api/biblioteca/([^/]+)/archivos/?$#', $uri, $m)) {
    $_GET['id'] = $m[1]; $_GET['action'] = 'archivos';
    require __DIR__ . '/api/biblioteca/index.php';
    exit();
}
if (preg_match('#^/api/biblioteca/([^/]+)/?$#', $uri, $m)) {
    $_GET['id'] = $m[1];
    require __DIR__ . '/api/biblioteca/index.php';
    exit();
}

// ─── Calendario Académico ────────────────────────────────────────

if (preg_match('#^/api/calendario/?$#', $uri)) {
    require __DIR__ . '/api/calendario/index.php';
    exit();
}
if (preg_match('#^/api/calendario/([^/]+)/?$#', $uri, $m)) {
    $_GET['id'] = $m[1];
    require __DIR__ . '/api/calendario/index.php';
    exit();
}

// Cualquier otro archivo HTML
if (file_exists(__DIR__ . $uri . '.html')) {
    return false;
}

// Fallback: index.html
require __DIR__ . '/index.html';
