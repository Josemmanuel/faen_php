<?php
require_once __DIR__ . '/../helpers.php';
cors();
$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id'] ?? null;

function saveBase64File(string $base64, string $ext = null): ?string {
    if (preg_match('/^data:([^;]+);base64,/', $base64, $m)) {
        $mime = $m[1]; $data = substr($base64, strpos($base64, ',') + 1);
        if (!$ext) { $mimeMap = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp','application/pdf'=>'pdf']; $ext = $mimeMap[$mime] ?? 'bin'; }
    } else { $data = $base64; $ext = $ext ?? 'bin'; }
    $decoded = base64_decode($data, true); if (!$decoded) return null;
    $dir = UPLOADS_DIR . 'carreras/'; if (!is_dir($dir)) mkdir($dir, 0775, true);
    $filename = time() . '_' . uniqid() . '.' . $ext;
    file_put_contents($dir . $filename, $decoded);
    return 'uploads/carreras/' . $filename;
}

if ($method === 'GET') {
    $carreras = dbAll('carreras', "json_extract(data,'$.title') ASC");
    if ($id) { $c = dbGet('carreras',$id); if(!$c) respondError('Carrera no encontrada',404); respond($c); }
    respond(array_values($carreras));
}
if ($method === 'POST') {
    requireAuth();
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'application/json') !== false) {
        $body = getBody();
        $title = sanitize($body['title'] ?? ''); $code = sanitize($body['code'] ?? '');
        if (!$title || !$code) respondError('title y code son requeridos');
        $description = trim($body['description'] ?? ''); $fullDescription = trim($body['fullDescription'] ?? $description);
        $duration = (int)($body['duration'] ?? 1); $category = sanitize($body['category'] ?? 'grado');
        $foto = !empty($body['foto']) ? saveBase64File($body['foto']) : null;
        $documento = !empty($body['documento']) ? saveBase64File($body['documento'], 'pdf') : null;
    } else {
        $title = sanitize($_POST['title'] ?? ''); $code = sanitize($_POST['code'] ?? '');
        if (!$title || !$code) respondError('title y code son requeridos');
        $description = trim($_POST['description'] ?? ''); $fullDescription = trim($_POST['fullDescription'] ?? $description);
        $duration = (int)($_POST['duration'] ?? 1); $category = sanitize($_POST['category'] ?? 'grado');
        $foto = handleUpload('foto', 'carreras') ?? 'uploads/carreras/default-carrera.png';
        $documento = handleUpload('documento', 'carreras');
    }
    $item = ['id'=>generateId(),'title'=>$title,'code'=>$code,'description'=>$description,
             'fullDescription'=>$fullDescription,'duration'=>$duration,'category'=>$category,
             'foto'=>$foto??'uploads/default-carrera.png','documento'=>$documento,'created_at'=>date('c')];
    dbInsert('carreras', $item); respond($item, 201);
}
if ($method === 'PUT') {
    requireAuth(); if (!$id) respondError('ID requerido');
    $item = dbGet('carreras', $id); if (!$item) respondError('Carrera no encontrada', 404);
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'application/json') !== false) {
        $data = getBody();
        if (!empty($data['foto']) && strpos($data['foto'], 'uploads/') !== 0) { deleteFile($item['foto']??''); $data['foto'] = saveBase64File($data['foto']); }
        if (!empty($data['documento']) && strpos($data['documento'], 'uploads/') !== 0) { deleteFile($item['documento']??''); $data['documento'] = saveBase64File($data['documento'], 'pdf'); }
    } elseif (strpos($contentType, 'multipart') !== false) {
        $data = $_POST;
        $foto = handleUpload('foto', 'carreras'); $doc = handleUpload('documento', 'carreras');
        if ($foto) { deleteFile($item['foto']??''); $data['foto'] = $foto; }
        if ($doc)  { deleteFile($item['documento']??''); $data['documento'] = $doc; }
    } else { $data = getBody(); }
    foreach (['title','code','description','fullDescription','duration','category','foto','documento'] as $f) {
        if (isset($data[$f])) $item[$f] = in_array($f, ['foto','documento','description','fullDescription']) ? $data[$f] : sanitize((string)$data[$f]);
    }
    $item['updated_at'] = date('c');
    dbUpdate('carreras', $item); respond($item);
}
if ($method === 'DELETE') {
    requireAuth(); if (!$id) respondError('ID requerido');
    $item = dbGet('carreras', $id); if (!$item) respondError('Carrera no encontrada', 404);
    deleteFile($item['foto']??''); deleteFile($item['documento']??'');
    dbDelete('carreras', $id); respond(['success' => true]);
}
respondError('Método no permitido', 405);
