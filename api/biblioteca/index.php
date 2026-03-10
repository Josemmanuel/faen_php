<?php
require_once __DIR__ . '/../helpers.php';
cors();
$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id']     ?? null;
$action = $_GET['action'] ?? '';
$subId  = $_GET['subid']  ?? null;

if ($method === 'GET') {
    $biblioteca = dbAll('biblioteca', "json_extract(data,'$.carrera') ASC");
    if ($id) { $m = dbGet('biblioteca',$id); if(!$m) respondError('Materia no encontrada',404); respond($m); }
    if ($action === 'carreras') {
        $carreras = array_unique(array_column($biblioteca, 'carrera')); sort($carreras);
        respond(array_values($carreras));
    }
    if ($action === 'materias') {
        $carreraFiltro = $_GET['carrera'] ?? null; $anioFiltro = $_GET['anio'] ?? null;
        $result = $biblioteca;
        if ($carreraFiltro) $result = array_filter($result, fn($m) => $m['carrera'] === $carreraFiltro);
        if ($anioFiltro)    $result = array_filter($result, fn($m) => (int)$m['anio'] === (int)$anioFiltro);
        respond(array_values($result));
    }
    respond(array_values($biblioteca));
}
if ($method === 'POST' && !$id) {
    requireAuth();
    $body    = getBody();
    $carrera = sanitize($body['carrera'] ?? ''); $anio = (int)($body['anio'] ?? 0); $materia = sanitize($body['materia'] ?? '');
    if (!$carrera || !$anio || !$materia) respondError('carrera, anio y materia son requeridos');
    foreach (dbAll('biblioteca') as $m) {
        if ($m['carrera'] === $carrera && (int)$m['anio'] === $anio && $m['materia'] === $materia)
            respondError('Ya existe esa materia para esa carrera y año', 409);
    }
    $item = ['id'=>generateId(),'carrera'=>$carrera,'anio'=>$anio,'materia'=>$materia,
             'archivos'=>[],'created_at'=>date('c'),'updated_at'=>date('c')];
    dbInsert('biblioteca', $item); respond($item, 201);
}
if ($method === 'PUT' && $id && !$subId) {
    requireAuth();
    $m = dbGet('biblioteca', $id); if (!$m) respondError('Materia no encontrada', 404);
    $body = getBody();
    if (isset($body['carrera'])) $m['carrera'] = sanitize($body['carrera']);
    if (isset($body['anio']))    $m['anio']    = (int)$body['anio'];
    if (isset($body['materia'])) $m['materia'] = sanitize($body['materia']);
    $m['updated_at'] = date('c');
    dbUpdate('biblioteca', $m); respond($m);
}
if ($method === 'POST' && $id && $action === 'archivos') {
    requireAuth();
    $titulo = sanitize($_POST['titulo'] ?? '');
    if (!$titulo) respondError('titulo es requerido');
    $filePath = handleUpload('archivo', 'biblioteca');
    if (!$filePath) respondError('archivo requerido o formato no permitido');
    $ext  = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    $tipo = in_array($ext, ['pdf']) ? 'pdf' : (in_array($ext, ['doc','docx']) ? 'doc' : (in_array($ext, ['jpg','jpeg','png','gif','webp']) ? 'imagen' : 'otro'));
    $m = dbGet('biblioteca', $id); if (!$m) respondError('Materia no encontrada', 404);
    $archivo = ['id'=>generateId(),'titulo'=>$titulo,'tipo'=>$tipo,'url'=>$filePath,'fecha'=>date('c')];
    $m['archivos'][]  = $archivo;
    $m['updated_at']  = date('c');
    dbUpdate('biblioteca', $m); respond($archivo, 201);
}
if ($method === 'DELETE' && $id && $subId) {
    requireAuth();
    $m = dbGet('biblioteca', $id); if (!$m) respondError('Materia no encontrada', 404);
    foreach ($m['archivos'] as $i => $a) {
        if ($a['id'] === $subId) {
            deleteFile($a['url']); array_splice($m['archivos'], $i, 1);
            $m['updated_at'] = date('c'); dbUpdate('biblioteca', $m); respond(['success' => true]);
        }
    }
    respondError('Archivo no encontrado', 404);
}
if ($method === 'DELETE' && $id && !$subId) {
    requireAuth();
    $m = dbGet('biblioteca', $id); if (!$m) respondError('Materia no encontrada', 404);
    foreach ($m['archivos'] as $a) deleteFile($a['url']);
    dbDelete('biblioteca', $id); respond(['success' => true]);
}
respondError('Método no permitido', 405);
