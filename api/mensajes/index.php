<?php
require_once __DIR__ . '/../helpers.php';
cors();

$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id']     ?? null;
$action = $_GET['action'] ?? '';

// GET — solo admins
if ($method === 'GET') {
    requireAuth();
    $mensajes = readJson('mensajes.json');
    if ($id) {
        foreach ($mensajes as $m) {
            if ($m['id'] === $id) respond($m);
        }
        respondError('Mensaje no encontrado', 404);
    }
    respond(array_values(array_reverse($mensajes)));
}

// POST — público (formulario de contacto)
if ($method === 'POST') {
    $body   = getBody();
    $nombre = sanitize($body['nombre']  ?? '');
    $email  = sanitize($body['email']   ?? '');
    $asunto = sanitize($body['asunto']  ?? '');
    // Acepta 'mensaje', 'texto' o 'message'
    $texto  = sanitize($body['mensaje'] ?? $body['texto'] ?? $body['message'] ?? '');

    if (!$nombre || !$email || !$texto) {
        respondError('nombre, email y mensaje son requeridos');
    }

    $mensajes = readJson('mensajes.json');
    $item = [
        'id'      => generateId(),
        'nombre'  => $nombre,
        'email'   => $email,
        'asunto'  => $asunto,
        'texto'   => $texto,
        'mensaje' => $texto, // alias para compatibilidad con el frontend
        'fecha'   => date('c'),
        'leido'   => false,
    ];
    $mensajes[] = $item;
    writeJson('mensajes.json', $mensajes);
    respond(['success' => true, 'message' => 'Mensaje enviado correctamente'], 201);
}

// PUT — marcar como leído: /api/mensajes?id=xxx&action=leido
//                      o: /api/mensajes?id=xxx (con body)
if ($method === 'PUT') {
    requireAuth();
    if (!$id) respondError('ID requerido');

    $mensajes = readJson('mensajes.json');
    foreach ($mensajes as &$m) {
        if ($m['id'] === $id) {
            $m['leido']   = true;
            $m['mensaje'] = $m['mensaje'] ?? $m['texto'] ?? '';
            writeJson('mensajes.json', $mensajes);
            respond($m);
        }
    }
    respondError('Mensaje no encontrado', 404);
}

// DELETE
if ($method === 'DELETE') {
    requireAuth();
    if (!$id) respondError('ID requerido');

    $mensajes = readJson('mensajes.json');
    foreach ($mensajes as $i => $m) {
        if ($m['id'] === $id) {
            array_splice($mensajes, $i, 1);
            writeJson('mensajes.json', array_values($mensajes));
            respond(['success' => true]);
        }
    }
    respondError('Mensaje no encontrado', 404);
}

respondError('Método no permitido', 405);
