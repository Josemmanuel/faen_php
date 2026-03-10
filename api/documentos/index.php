<?php
require_once __DIR__ . '/../helpers.php';
cors();
$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id'] ?? null;

if ($method === 'GET') {
    $docs = dbAll('documentos', "json_extract(data,'$.date') DESC");
    if ($id) { $d = dbGet('documentos',$id); if (!$d) respondError('Documento no encontrado',404); respond($d); }
    respond(array_values($docs));
}
if ($method === 'POST') {
    requireAuth();
    $title    = sanitize($_POST['title']       ?? '');
    $desc     = sanitize($_POST['description'] ?? '');
    $category = sanitize($_POST['category']    ?? 'general');
    $claustro = sanitize($_POST['claustro']    ?? '');
    if (!$title) respondError('title es requerido');
    $filePath = handleUpload('file', 'docs');
    if (!$filePath) respondError('archivo requerido');
    $item = ['id'=>generateId(),'title'=>$title,'description'=>$desc,'category'=>$category,
             'claustro'=>$claustro,'filePath'=>$filePath,'date'=>date('c')];
    dbInsert('documentos', $item); respond($item, 201);
}
if ($method === 'PUT') {
    requireAuth(); if (!$id) respondError('ID requerido');
    $doc = dbGet('documentos', $id); if (!$doc) respondError('Documento no encontrado', 404);
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'multipart') !== false) {
        $data = $_POST;
        $newFile = handleUpload('file', 'docs');
        if ($newFile) { deleteFile($doc['filePath'] ?? ''); $data['filePath'] = $newFile; }
    } else { $data = getBody(); }
    foreach (['title','description','category','claustro','filePath'] as $f) {
        if (isset($data[$f])) $doc[$f] = sanitize((string)$data[$f]);
    }
    dbUpdate('documentos', $doc); respond($doc);
}
if ($method === 'DELETE') {
    requireAuth(); if (!$id) respondError('ID requerido');
    $doc = dbGet('documentos', $id); if (!$doc) respondError('Documento no encontrado', 404);
    deleteFile($doc['filePath'] ?? '');
    dbDelete('documentos', $id); respond(['success' => true]);
}
respondError('Método no permitido', 405);
