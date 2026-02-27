<?php
require_once __DIR__ . '/../helpers.php';
cors();

$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id'] ?? null;

// Guarda una imagen base64 en disco y devuelve la ruta relativa
function saveBase64Image(string $base64): ?string {
    // Acepta "data:image/jpeg;base64,..." o solo el string base64
    if (preg_match('/^data:image\/(\w+);base64,/', $base64, $m)) {
        $ext  = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
        $data = substr($base64, strpos($base64, ',') + 1);
    } else {
        $ext  = 'jpg';
        $data = $base64;
    }

    $decoded = base64_decode($data, true);
    if (!$decoded) return null;

    $dir = UPLOADS_DIR;
    if (!is_dir($dir)) mkdir($dir, 0775, true);

    $filename = time() . '_' . uniqid() . '.' . $ext;
    file_put_contents($dir . $filename, $decoded);
    return 'uploads/' . $filename;
}

if ($method === 'GET') {
    $items = readJson('autoridades.json');
    if ($id) {
        foreach ($items as $a) {
            if ($a['id'] === $id) respond($a);
        }
        respondError('Autoridad no encontrada', 404);
    }
    respond(array_values($items));
}

if ($method === 'POST') {
    requireAuth();

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (strpos($contentType, 'application/json') !== false) {
        // Petición JSON con foto en base64
        $body     = getBody();
        $nombre   = sanitize($body['nombre']   ?? '');
        $cargo    = sanitize($body['cargo']    ?? '');
        $email    = sanitize($body['email']    ?? '');
        $telefono = sanitize($body['telefono'] ?? '');
        $orden    = (int)($body['orden']       ?? 0);

        if (!$nombre || !$cargo) respondError('nombre y cargo son requeridos');

        $foto = null;
        if (!empty($body['foto'])) {
            $foto = saveBase64Image($body['foto']);
        }
    } else {
        // Multipart
        $nombre   = sanitize($_POST['nombre']   ?? '');
        $cargo    = sanitize($_POST['cargo']    ?? '');
        $email    = sanitize($_POST['email']    ?? '');
        $telefono = sanitize($_POST['telefono'] ?? '');
        $orden    = (int)($_POST['orden']       ?? 0);

        if (!$nombre || !$cargo) respondError('nombre y cargo son requeridos');

        $foto = handleUpload('foto');
    }

    $items = readJson('autoridades.json');
    $item  = [
        'id'       => generateId(),
        'nombre'   => $nombre,
        'cargo'    => $cargo,
        'email'    => $email,
        'telefono' => $telefono,
        'orden'    => $orden,
        'foto'     => $foto,
    ];
    $items[] = $item;
    writeJson('autoridades.json', $items);
    respond($item, 201);
}

if ($method === 'PUT') {
    requireAuth();
    if (!$id) respondError('ID requerido');

    $items = readJson('autoridades.json');
    $index = null;
    foreach ($items as $i => $a) {
        if ($a['id'] === $id) { $index = $i; break; }
    }
    if ($index === null) respondError('Autoridad no encontrada', 404);

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (strpos($contentType, 'application/json') !== false) {
        $data = getBody();
        // Si viene foto en base64, guardarla
        if (!empty($data['foto']) && strpos($data['foto'], 'uploads/') !== 0) {
            deleteFile($items[$index]['foto'] ?? '');
            $data['foto'] = saveBase64Image($data['foto']);
        }
    } elseif (strpos($contentType, 'multipart') !== false) {
        $data = $_POST;
        $foto = handleUpload('foto');
        if ($foto) {
            deleteFile($items[$index]['foto'] ?? '');
            $data['foto'] = $foto;
        }
    } else {
        $data = getBody();
    }

    $fields = ['nombre','cargo','email','telefono','orden','foto'];
    foreach ($fields as $f) {
        if (isset($data[$f])) {
            $items[$index][$f] = $f === 'foto' ? $data[$f] : sanitize((string)$data[$f]);
        }
    }
    writeJson('autoridades.json', $items);
    respond($items[$index]);
}

if ($method === 'DELETE') {
    requireAuth();
    if (!$id) respondError('ID requerido');

    $items = readJson('autoridades.json');
    foreach ($items as $i => $a) {
        if ($a['id'] === $id) {
            deleteFile($a['foto'] ?? '');
            array_splice($items, $i, 1);
            writeJson('autoridades.json', array_values($items));
            respond(['success' => true]);
        }
    }
    respondError('Autoridad no encontrada', 404);
}

respondError('Método no permitido', 405);
