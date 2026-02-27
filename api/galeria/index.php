<?php
require_once __DIR__ . '/../helpers.php';
cors();

$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id'] ?? null;

if ($method === 'GET') {
    $fotos = readJson('galeria.json');
    respond(array_values($fotos));
}

if ($method === 'POST') {
    requireAuth();
    $titulo = sanitize($_POST['titulo'] ?? 'Sin título');
    $ruta   = handleUpload('imagen') ?? handleUpload('image');
    if (!$ruta) respondError('imagen requerida o error al subir');

    $fotos = readJson('galeria.json');
    $item  = [
        'id'     => generateId(),
        'titulo' => $titulo,
        'ruta'   => $ruta,
        'fecha'  => date('d/m/Y H:i'),
    ];
    $fotos[] = $item;
    writeJson('galeria.json', $fotos);
    respond($item, 201);
}

if ($method === 'DELETE') {
    requireAuth();
    if (!$id) respondError('ID requerido');

    $fotos = readJson('galeria.json');
    foreach ($fotos as $i => $f) {
        if ($f['id'] === $id) {
            deleteFile($f['ruta'] ?? '');
            array_splice($fotos, $i, 1);
            writeJson('galeria.json', array_values($fotos));
            respond(['success' => true]);
        }
    }
    respondError('Foto no encontrada', 404);
}

respondError('Método no permitido', 405);
