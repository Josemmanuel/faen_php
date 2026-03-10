<?php
require_once __DIR__ . '/../helpers.php';
cors();
$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id'] ?? null;

function saveBase64Image(string $base64): ?string {
    if (preg_match('/^data:image\/(\w+);base64,/', $base64, $m)) {
        $ext  = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
        $data = substr($base64, strpos($base64, ',') + 1);
    } else { $ext = 'jpg'; $data = $base64; }
    $decoded = base64_decode($data, true);
    if (!$decoded) return null;
    $dir = UPLOADS_DIR . 'autoridades/';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $filename = time() . '_' . uniqid() . '.' . $ext;
    file_put_contents($dir . $filename, $decoded);
    return 'uploads/autoridades/' . $filename;
}

if ($method === 'GET') {
    $items = dbAll('autoridades', "json_extract(data,'$.orden') ASC");
    if ($id) { $a = dbGet('autoridades',$id); if(!$a) respondError('Autoridad no encontrada',404); respond($a); }
    respond(array_values($items));
}
if ($method === 'POST') {
    requireAuth();
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'application/json') !== false) {
        $body = getBody();
        $nombre = sanitize($body['nombre'] ?? ''); $cargo = sanitize($body['cargo'] ?? '');
        if (!$nombre || !$cargo) respondError('nombre y cargo son requeridos');
        $foto = !empty($body['foto']) ? saveBase64Image($body['foto']) : null;
        $email = sanitize($body['email'] ?? ''); $telefono = sanitize($body['telefono'] ?? ''); $orden = (int)($body['orden'] ?? 0);
    } else {
        $nombre = sanitize($_POST['nombre'] ?? ''); $cargo = sanitize($_POST['cargo'] ?? '');
        if (!$nombre || !$cargo) respondError('nombre y cargo son requeridos');
        $foto = handleUpload('foto', 'autoridades');
        $email = sanitize($_POST['email'] ?? ''); $telefono = sanitize($_POST['telefono'] ?? ''); $orden = (int)($_POST['orden'] ?? 0);
    }
    $item = ['id'=>generateId(),'nombre'=>$nombre,'cargo'=>$cargo,'email'=>$email,'telefono'=>$telefono,'orden'=>$orden,'foto'=>$foto];
    dbInsert('autoridades', $item); respond($item, 201);
}
if ($method === 'PUT') {
    requireAuth(); if (!$id) respondError('ID requerido');
    $item = dbGet('autoridades', $id); if (!$item) respondError('Autoridad no encontrada', 404);
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'application/json') !== false) {
        $data = getBody();
        if (!empty($data['foto']) && strpos($data['foto'], 'uploads/') !== 0) {
            deleteFile($item['foto'] ?? ''); $data['foto'] = saveBase64Image($data['foto']);
        }
    } elseif (strpos($contentType, 'multipart') !== false) {
        $data = $_POST;
        $foto = handleUpload('foto', 'autoridades');
        if ($foto) { deleteFile($item['foto'] ?? ''); $data['foto'] = $foto; }
    } else { $data = getBody(); }
    foreach (['nombre','cargo','email','telefono','orden','foto'] as $f) {
        if (isset($data[$f])) $item[$f] = $f === 'foto' ? $data[$f] : sanitize((string)$data[$f]);
    }
    dbUpdate('autoridades', $item); respond($item);
}
if ($method === 'DELETE') {
    requireAuth(); if (!$id) respondError('ID requerido');
    $item = dbGet('autoridades', $id); if (!$item) respondError('Autoridad no encontrada', 404);
    deleteFile($item['foto'] ?? '');
    dbDelete('autoridades', $id); respond(['success' => true]);
}
respondError('Método no permitido', 405);
