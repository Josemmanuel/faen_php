<?php
require_once __DIR__ . '/../helpers.php';
cors();

$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id'] ?? null;

// GET /api/news  o  GET /api/news?id=xxx
if ($method === 'GET') {
    $news = readJson('news.json');
    if ($id) {
        foreach ($news as $item) {
            if ($item['id'] === $id) respond($item);
        }
        respondError('Noticia no encontrada', 404);
    }
    respond(array_values($news));
}

// POST /api/news
if ($method === 'POST') {
    requireAuth();
    $title       = sanitize($_POST['title'] ?? '');
    $date        = sanitize($_POST['date']  ?? '');
    $description = trim($_POST['description'] ?? '');

    if (!$title || !$date || !$description) {
        respondError('title, date y description son requeridos');
    }

    $imagePath = handleUpload('image');

    $news = readJson('news.json');
    $item = [
        'id'          => generateId(),
        'title'       => $title,
        'date'        => $date,
        'description' => $description,
        'image'       => $imagePath,
        'created_at'  => date('c'),
    ];
    $news[] = $item;
    writeJson('news.json', $news);
    respond($item, 201);
}

// PUT /api/news?id=xxx
if ($method === 'PUT') {
    requireAuth();
    if (!$id) respondError('ID requerido');

    $news  = readJson('news.json');
    $index = null;
    foreach ($news as $i => $item) {
        if ($item['id'] === $id) { $index = $i; break; }
    }
    if ($index === null) respondError('Noticia no encontrada', 404);

    // Soporte multipart (con imagen) y JSON (sin imagen)
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'multipart') !== false) {
        $data = $_POST;
        $imagePath = handleUpload('image');
        if ($imagePath) {
            deleteFile($news[$index]['image'] ?? '');
            $data['image'] = $imagePath;
        }
    } else {
        $data = getBody();
    }

    $fields = ['title','date','description','image'];
    foreach ($fields as $f) {
        if (isset($data[$f])) {
            $news[$index][$f] = $f === 'description' ? $data[$f] : sanitize((string)$data[$f]);
        }
    }
    $news[$index]['updated_at'] = date('c');
    writeJson('news.json', $news);
    respond($news[$index]);
}

// DELETE /api/news?id=xxx
if ($method === 'DELETE') {
    requireAuth();
    if (!$id) respondError('ID requerido');

    $news  = readJson('news.json');
    foreach ($news as $i => $item) {
        if ($item['id'] === $id) {
            deleteFile($item['image'] ?? '');
            array_splice($news, $i, 1);
            writeJson('news.json', array_values($news));
            respond(['success' => true]);
        }
    }
    respondError('Noticia no encontrada', 404);
}

respondError('Método no permitido', 405);
