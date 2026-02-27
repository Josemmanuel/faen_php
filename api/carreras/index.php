<?php
require_once __DIR__ . '/../helpers.php';
cors();

$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id'] ?? null;

function saveBase64File(string $base64, string $ext = null): ?string {
    if (preg_match('/^data:([^;]+);base64,/', $base64, $m)) {
        $mime = $m[1];
        $data = substr($base64, strpos($base64, ',') + 1);
        if (!$ext) {
            $mimeMap = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif',
                        'image/webp'=>'webp','application/pdf'=>'pdf'];
            $ext = $mimeMap[$mime] ?? 'bin';
        }
    } else {
        $data = $base64;
        $ext  = $ext ?? 'bin';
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
    $carreras = readJson('carreras.json');
    if ($id) {
        foreach ($carreras as $c) {
            if ($c['id'] === $id) respond($c);
        }
        respondError('Carrera no encontrada', 404);
    }
    respond(array_values($carreras));
}

if ($method === 'POST') {
    requireAuth();

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (strpos($contentType, 'application/json') !== false) {
        $body    = getBody();
        $title   = sanitize($body['title']       ?? '');
        $code    = sanitize($body['code']        ?? '');
        $description     = trim($body['description']     ?? '');
        $fullDescription = trim($body['fullDescription'] ?? $description);
        $duration        = (int)($body['duration']       ?? 1);
        $category        = sanitize($body['category']    ?? 'grado');

        if (!$title || !$code) respondError('title y code son requeridos');

        $foto      = null;
        $documento = null;

        if (!empty($body['foto'])) {
            $foto = saveBase64File($body['foto']);
        }
        if (!empty($body['documento'])) {
            $documento = saveBase64File($body['documento'], 'pdf');
        }
    } else {
        $title       = sanitize($_POST['title']       ?? '');
        $code        = sanitize($_POST['code']        ?? '');
        $description = trim($_POST['description']     ?? '');
        $fullDescription = trim($_POST['fullDescription'] ?? $description);
        $duration    = (int)($_POST['duration']       ?? 1);
        $category    = sanitize($_POST['category']    ?? 'grado');

        if (!$title || !$code) respondError('title y code son requeridos');

        $foto      = handleUpload('foto') ?? 'uploads/default-carrera.png';
        $documento = handleUpload('documento');
    }

    $carreras = readJson('carreras.json');
    $item = [
        'id'              => generateId(),
        'title'           => $title,
        'code'            => $code,
        'description'     => $description,
        'fullDescription' => $fullDescription,
        'duration'        => $duration,
        'category'        => $category,
        'foto'            => $foto ?? 'uploads/default-carrera.png',
        'documento'       => $documento,
        'created_at'      => date('c'),
    ];
    $carreras[] = $item;
    writeJson('carreras.json', $carreras);
    respond($item, 201);
}

if ($method === 'PUT') {
    requireAuth();
    if (!$id) respondError('ID requerido');

    $carreras = readJson('carreras.json');
    $index    = null;
    foreach ($carreras as $i => $c) {
        if ($c['id'] === $id) { $index = $i; break; }
    }
    if ($index === null) respondError('Carrera no encontrada', 404);

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (strpos($contentType, 'application/json') !== false) {
        $data = getBody();
        if (!empty($data['foto']) && strpos($data['foto'], 'uploads/') !== 0) {
            deleteFile($carreras[$index]['foto'] ?? '');
            $data['foto'] = saveBase64File($data['foto']);
        }
        if (!empty($data['documento']) && strpos($data['documento'], 'uploads/') !== 0) {
            deleteFile($carreras[$index]['documento'] ?? '');
            $data['documento'] = saveBase64File($data['documento'], 'pdf');
        }
    } elseif (strpos($contentType, 'multipart') !== false) {
        $data = $_POST;
        $foto = handleUpload('foto');
        $doc  = handleUpload('documento');
        if ($foto) { deleteFile($carreras[$index]['foto'] ?? ''); $data['foto'] = $foto; }
        if ($doc)  { deleteFile($carreras[$index]['documento'] ?? ''); $data['documento'] = $doc; }
    } else {
        $data = getBody();
    }

    $fields = ['title','code','description','fullDescription','duration','category','foto','documento'];
    foreach ($fields as $f) {
        if (isset($data[$f])) {
            $carreras[$index][$f] = in_array($f, ['foto','documento','description','fullDescription'])
                ? $data[$f]
                : sanitize((string)$data[$f]);
        }
    }
    $carreras[$index]['updated_at'] = date('c');
    writeJson('carreras.json', $carreras);
    respond($carreras[$index]);
}

if ($method === 'DELETE') {
    requireAuth();
    if (!$id) respondError('ID requerido');

    $carreras = readJson('carreras.json');
    foreach ($carreras as $i => $c) {
        if ($c['id'] === $id) {
            deleteFile($c['foto'] ?? '');
            deleteFile($c['documento'] ?? '');
            array_splice($carreras, $i, 1);
            writeJson('carreras.json', array_values($carreras));
            respond(['success' => true]);
        }
    }
    respondError('Carrera no encontrada', 404);
}

respondError('Método no permitido', 405);
