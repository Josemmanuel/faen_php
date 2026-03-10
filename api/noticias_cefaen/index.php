<?php
require_once __DIR__ . '/../helpers.php';
cors();
$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id'] ?? null;

if ($method === 'GET') {
    $noticias = dbAll('noticias_cefaen', "json_extract(data,'$.created_at') DESC");
    if ($id) { $n = dbGet('noticias_cefaen',$id); if(!$n) respondError('Noticia no encontrada',404); respond($n); }
    if ($_GET['publicadas'] ?? null) $noticias = array_filter($noticias, fn($n) => $n['publicado'] ?? true);
    respond(array_values($noticias));
}
if ($method === 'POST' && !isset($_POST['_method'])) {
    requireAuth();
    $titulo    = sanitize($_POST['titulo']    ?? '');
    $contenido = sanitize($_POST['contenido'] ?? '');
    $categoria = sanitize($_POST['categoria'] ?? 'novedad');
    $autor     = sanitize($_POST['autor']     ?? '');
    $publicado = filter_var($_POST['publicado'] ?? true, FILTER_VALIDATE_BOOLEAN);
    if (!$titulo || !$contenido) respondError('titulo y contenido son requeridos');
    $categoriasValidas = ['evento','comunicado','novedad','urgente'];
    if (!in_array($categoria, $categoriasValidas)) $categoria = 'novedad';
    $imagen = handleUpload('imagen', 'cefaen');
    $item = ['id'=>generateId(),'titulo'=>$titulo,'contenido'=>$contenido,'imagen'=>$imagen,
             'categoria'=>$categoria,'autor'=>$autor,'publicado'=>$publicado,
             'created_at'=>date('c'),'updated_at'=>date('c')];
    dbInsert('noticias_cefaen', $item); respond($item, 201);
}
if ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'PUT') {
    requireAuth(); if (!$id) respondError('ID requerido');
    $n = dbGet('noticias_cefaen', $id); if (!$n) respondError('Noticia no encontrada', 404);
    if (!empty($_POST['titulo']))    $n['titulo']    = sanitize($_POST['titulo']);
    if (!empty($_POST['contenido'])) $n['contenido'] = sanitize($_POST['contenido']);
    if (!empty($_POST['categoria'])) $n['categoria'] = sanitize($_POST['categoria']);
    if (!empty($_POST['autor']))     $n['autor']     = sanitize($_POST['autor']);
    if (isset($_POST['publicado']))  $n['publicado'] = filter_var($_POST['publicado'], FILTER_VALIDATE_BOOLEAN);
    $nuevaImagen = handleUpload('imagen', 'cefaen');
    if ($nuevaImagen) { if ($n['imagen']) deleteFile($n['imagen']); $n['imagen'] = $nuevaImagen; }
    $n['updated_at'] = date('c');
    dbUpdate('noticias_cefaen', $n); respond($n);
}
if ($method === 'PUT') {
    requireAuth(); if (!$id) respondError('ID requerido');
    $n = dbGet('noticias_cefaen', $id); if (!$n) respondError('Noticia no encontrada', 404);
    $body = getBody();
    foreach (['titulo','contenido','categoria','autor'] as $f) {
        if (isset($body[$f])) $n[$f] = sanitize((string)$body[$f]);
    }
    if (isset($body['publicado'])) $n['publicado'] = (bool)$body['publicado'];
    $n['updated_at'] = date('c');
    dbUpdate('noticias_cefaen', $n); respond($n);
}
if ($method === 'DELETE') {
    requireAuth(); if (!$id) respondError('ID requerido');
    $n = dbGet('noticias_cefaen', $id); if (!$n) respondError('Noticia no encontrada', 404);
    if ($n['imagen']) deleteFile($n['imagen']);
    dbDelete('noticias_cefaen', $id); respond(['success' => true]);
}
respondError('Método no permitido', 405);
