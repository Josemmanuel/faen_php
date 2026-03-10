<?php
require_once __DIR__ . '/../helpers.php';
cors();
$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id'] ?? null;

if ($method === 'GET') {
    $news = dbAll('news', "json_extract(data,'$.created_at') DESC");
    if ($id) {
        $item = dbGet('news', $id);
        if (!$item) respondError('Noticia no encontrada', 404);
        respond($item);
    }
    respond(array_values($news));
}
if ($method === 'POST') {
    requireAuth();
    $title       = sanitize($_POST['title'] ?? '');
    $date        = sanitize($_POST['date']  ?? '');
    $description = trim($_POST['description'] ?? '');
    if (!$title || !$date || !$description) respondError('title, date y description son requeridos');
    $imagePath = handleUpload('image', 'noticias');
    $item = ['id'=>generateId(),'title'=>$title,'date'=>$date,'description'=>$description,
             'image'=>$imagePath,'created_at'=>date('c')];
    dbInsert('news', $item); respond($item, 201);
}
if ($method === 'PUT') {
    requireAuth(); if (!$id) respondError('ID requerido');
    $item = dbGet('news', $id); if (!$item) respondError('Noticia no encontrada', 404);
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'multipart') !== false) {
        $data = $_POST;
        $imagePath = handleUpload('image', 'noticias');
        if ($imagePath) { deleteFile($item['image'] ?? ''); $data['image'] = $imagePath; }
    } else { $data = getBody(); }
    foreach (['title','date','description','image'] as $f) {
        if (isset($data[$f])) $item[$f] = $f === 'description' ? $data[$f] : sanitize((string)$data[$f]);
    }
    $item['updated_at'] = date('c');
    dbUpdate('news', $item); respond($item);
}
if ($method === 'DELETE') {
    requireAuth(); if (!$id) respondError('ID requerido');
    $item = dbGet('news', $id); if (!$item) respondError('Noticia no encontrada', 404);
    deleteFile($item['image'] ?? '');
    dbDelete('news', $id); respond(['success' => true]);
}
respondError('Método no permitido', 405);
