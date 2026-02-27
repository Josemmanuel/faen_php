<?php
require_once __DIR__ . '/../helpers.php';
cors();

$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id'] ?? null;

if ($method === 'GET') {
    $docs = readJson('documents.json');
    if ($id) {
        foreach ($docs as $d) {
            if ($d['id'] === $id) respond($d);
        }
        respondError('Documento no encontrado', 404);
    }
    respond(array_values($docs));
}

if ($method === 'POST') {
    requireAuth();
    $title       = sanitize($_POST['title']       ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $category    = sanitize($_POST['category']    ?? 'general');
    $claustro    = sanitize($_POST['claustro']    ?? '');

    if (!$title) respondError('title es requerido');

    $filePath = handleUpload('file', 'docs');
    if (!$filePath) respondError('archivo requerido');

    $docs = readJson('documents.json');
    $item = [
        'id'          => generateId(),
        'title'       => $title,
        'description' => $description,
        'category'    => $category,
        'claustro'    => $claustro,
        'filePath'    => $filePath,
        'date'        => date('c'),
    ];
    $docs[] = $item;
    writeJson('documents.json', $docs);
    respond($item, 201);
}

if ($method === 'PUT') {
    requireAuth();
    if (!$id) respondError('ID requerido');

    $docs  = readJson('documents.json');
    $index = null;
    foreach ($docs as $i => $d) {
        if ($d['id'] === $id) { $index = $i; break; }
    }
    if ($index === null) respondError('Documento no encontrado', 404);

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'multipart') !== false) {
        $data = $_POST; error_log("POST data: " . json_encode($_POST));
        $newFile = handleUpload('file', 'docs');
        if ($newFile) { deleteFile($docs[$index]['filePath'] ?? ''); $data['filePath'] = $newFile; }
    } else {
        $data = getBody();
    }

    $fields = ['title','description','category','claustro','filePath'];
    foreach ($fields as $f) {
        if (isset($data[$f])) $docs[$index][$f] = sanitize((string)$data[$f]);
    }
    writeJson('documents.json', $docs);
    respond($docs[$index]);
}

if ($method === 'DELETE') {
    requireAuth();
    if (!$id) respondError('ID requerido');

    $docs = readJson('documents.json');
    foreach ($docs as $i => $d) {
        if ($d['id'] === $id) {
            deleteFile($d['filePath'] ?? '');
            array_splice($docs, $i, 1);
            writeJson('documents.json', array_values($docs));
            respond(['success' => true]);
        }
    }
    respondError('Documento no encontrado', 404);
}

respondError('Método no permitido', 405);
