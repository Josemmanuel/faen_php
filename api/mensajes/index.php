<?php
require_once __DIR__ . '/../helpers.php';
cors();
$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id'] ?? null;

if ($method === 'GET') {
    requireAuth();
    $mensajes = dbAll('mensajes', "json_extract(data,'$.fecha') DESC");
    if ($id) {
        $m = dbGet('mensajes', $id); if (!$m) respondError('Mensaje no encontrado', 404); respond($m);
    }
    respond(array_values($mensajes));
}
if ($method === 'POST') {
    $body   = getBody();
    $nombre = sanitize($body['nombre']  ?? '');
    $email  = sanitize($body['email']   ?? '');
    $asunto = sanitize($body['asunto']  ?? '');
    $texto  = sanitize($body['mensaje'] ?? $body['texto'] ?? $body['message'] ?? '');
    if (!$nombre || !$email || !$texto) respondError('nombre, email y mensaje son requeridos');
    $item = ['id'=>generateId(),'nombre'=>$nombre,'email'=>$email,'asunto'=>$asunto,
             'texto'=>$texto,'mensaje'=>$texto,'fecha'=>date('c'),'leido'=>false];
    dbInsert('mensajes', $item); respond(['success'=>true,'message'=>'Mensaje enviado correctamente'], 201);
}
if ($method === 'PUT') {
    requireAuth(); if (!$id) respondError('ID requerido');
    $m = dbGet('mensajes', $id); if (!$m) respondError('Mensaje no encontrado', 404);
    $m['leido'] = true; $m['mensaje'] = $m['mensaje'] ?? $m['texto'] ?? '';
    dbUpdate('mensajes', $m); respond($m);
}
if ($method === 'DELETE') {
    requireAuth(); if (!$id) respondError('ID requerido');
    dbDelete('mensajes', $id); respond(['success' => true]);
}
respondError('Método no permitido', 405);
