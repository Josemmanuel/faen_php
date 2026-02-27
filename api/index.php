<?php
// api/index.php — Router central
// Intercepta todas las llamadas a /api/... y las redirige al archivo correcto

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Quitar el prefijo /api del URI
$uri = preg_replace('#^/api#', '', $uri);
$uri = '/' . ltrim($uri, '/');

// Rutas de autenticación
if (preg_match('#^/auth/(.+)$#', $uri, $m)) {
    $_GET['action'] = $m[1];
    require __DIR__ . '/auth/index.php';
    exit();
}

// Config: preinscripcion
if (preg_match('#^/config/preinscripcion/?$#', $uri)) {
    $_GET['action'] = 'preinscripcion';
    require __DIR__ . '/config/index.php';
    exit();
}

// Config: claustros con link
if (preg_match('#^/config/claustros/([^/]+)/links/([^/]+)/?$#', $uri, $m)) {
    $_GET['action'] = 'claustros';
    $_GET['subid']  = $m[1];
    $_GET['linkid'] = $m[2];
    require __DIR__ . '/config/index.php';
    exit();
}

// Config: claustros links
if (preg_match('#^/config/claustros/([^/]+)/links/?$#', $uri, $m)) {
    $_GET['action'] = 'claustros';
    $_GET['subid']  = $m[1];
    require __DIR__ . '/config/index.php';
    exit();
}

// Config: claustro específico
if (preg_match('#^/config/claustros/([^/]+)/?$#', $uri, $m)) {
    $_GET['action'] = 'claustros';
    $_GET['subid']  = $m[1];
    require __DIR__ . '/config/index.php';
    exit();
}

// Config: claustros lista
if (preg_match('#^/config/claustros/?$#', $uri)) {
    $_GET['action'] = 'claustros';
    require __DIR__ . '/config/index.php';
    exit();
}

// Users: roles con ID
if (preg_match('#^/users/roles/([^/]+)/?$#', $uri, $m)) {
    $_GET['action'] = 'roles';
    $_GET['id']     = $m[1];
    require __DIR__ . '/users/index.php';
    exit();
}

// Users: roles lista
if (preg_match('#^/users/roles/?$#', $uri)) {
    $_GET['action'] = 'roles';
    require __DIR__ . '/users/index.php';
    exit();
}

// Users: permisos
if (preg_match('#^/users/([^/]+)/permissions/?$#', $uri, $m)) {
    $_GET['id']     = $m[1];
    $_GET['action'] = 'permissions';
    require __DIR__ . '/users/index.php';
    exit();
}

// Users con ID
if (preg_match('#^/users/([^/]+)/?$#', $uri, $m)) {
    $_GET['id'] = $m[1];
    require __DIR__ . '/users/index.php';
    exit();
}

// Users lista
if (preg_match('#^/users/?$#', $uri)) {
    require __DIR__ . '/users/index.php';
    exit();
}

// Mensajes: marcar como leído
if (preg_match('#^/mensajes/([^/]+)/leido/?$#', $uri, $m)) {
    $_GET['id']     = $m[1];
    $_GET['action'] = 'leido';
    require __DIR__ . '/mensajes/index.php';
    exit();
}

// Alias: documents → documentos
if (preg_match('#^/documents/([^/]+)/?$#', $uri, $m)) {
    $_GET['id'] = $m[1];
    require __DIR__ . '/documentos/index.php';
    exit();
}
if (preg_match('#^/documents/?$#', $uri)) {
    require __DIR__ . '/documentos/index.php';
    exit();
}

// Recursos genéricos con ID
if (preg_match('#^/(news|carreras|autoridades|galeria|documentos|mensajes)/([^/]+)/?$#', $uri, $m)) {
    $_GET['id'] = $m[2];
    require __DIR__ . '/' . $m[1] . '/index.php';
    exit();
}

// Recursos genéricos sin ID
if (preg_match('#^/(news|carreras|autoridades|galeria|documentos|mensajes)/?$#', $uri, $m)) {
    require __DIR__ . '/' . $m[1] . '/index.php';
    exit();
}

http_response_code(404);
header('Content-Type: application/json');
echo json_encode(['error' => 'Ruta no encontrada']);
