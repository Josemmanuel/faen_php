<?php
require_once __DIR__ . '/../helpers.php';
cors();
$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id'] ?? null;

if ($method === 'GET')    { respond(array_values(dbAll('galeria', "json_extract(data,'$.fecha') DESC"))); }
if ($method === 'POST') {
    requireAuth();
    $titulo = sanitize($_POST['titulo'] ?? 'Sin título');
    $ruta   = handleUpload('imagen', 'galeria') ?? handleUpload('image', 'galeria');
    if (!$ruta) respondError('imagen requerida o error al subir');
    $item = ['id'=>generateId(),'titulo'=>$titulo,'ruta'=>$ruta,'fecha'=>date('d/m/Y H:i')];
    dbInsert('galeria', $item); respond($item, 201);
}
if ($method === 'DELETE') {
    requireAuth(); if (!$id) respondError('ID requerido');
    $item = dbGet('galeria', $id); if (!$item) respondError('Foto no encontrada', 404);
    deleteFile($item['ruta'] ?? '');
    dbDelete('galeria', $id); respond(['success' => true]);
}
respondError('Método no permitido', 405);
