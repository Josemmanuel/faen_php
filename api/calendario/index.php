<?php
require_once __DIR__ . '/../helpers.php';
cors();
$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id']     ?? null;
$action = $_GET['action'] ?? '';

if ($method === 'GET') {
    $eventos = dbAll('calendario', "json_extract(data,'$.fecha_inicio') ASC");
    if ($id) {
        $e = dbGet('calendario', $id); if (!$e) respondError('Evento no encontrado', 404); respond($e);
    }
    if ($action === 'tipos') {
        respond(array_values(array_unique(array_column($eventos, 'tipo'))));
    }
    if ($action === 'proximos') {
        $dias   = (int)($_GET['dias'] ?? 30);
        $hoy    = date('Y-m-d');
        $limite = date('Y-m-d', strtotime("+{$dias} days"));
        $result = array_filter($eventos, fn($e) => $e['fecha_inicio'] >= $hoy && $e['fecha_inicio'] <= $limite);
        respond(array_values($result));
    }
    $mes = $_GET['mes'] ?? null;
    if ($mes) {
        $result = array_filter($eventos, fn($e) => str_starts_with($e['fecha_inicio'], $mes));
        respond(array_values($result));
    }
    respond(array_values($eventos));
}

if ($method === 'POST') {
    requireAuth();
    $body        = getBody();
    $titulo      = sanitize($body['titulo']       ?? '');
    $tipo        = sanitize($body['tipo']         ?? 'otro');
    $fechaInicio = sanitize($body['fecha_inicio'] ?? '');
    if (!$titulo || !$fechaInicio) respondError('titulo y fecha_inicio son requeridos');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio)) respondError('fecha_inicio debe tener formato YYYY-MM-DD');
    $tiposValidos = ['clase','parcial','final','mesa','feriado','administrativo','pase','otro'];
    if (!in_array($tipo, $tiposValidos)) $tipo = 'otro';
    $fechaFin = sanitize($body['fecha_fin'] ?? '');
    $evento = ['id'=>generateId(),'titulo'=>$titulo,'descripcion'=>sanitize($body['descripcion']??''),
               'tipo'=>$tipo,'fecha_inicio'=>$fechaInicio,'fecha_fin'=>$fechaFin?:null,
               'todo_dia'=>(bool)($body['todo_dia']??true),'carrera'=>sanitize($body['carrera']??'')?:null,
               'created_at'=>date('c'),'updated_at'=>date('c')];
    dbInsert('calendario', $evento); respond($evento, 201);
}

if ($method === 'PUT') {
    requireAuth(); if (!$id) respondError('ID requerido');
    $evento = dbGet('calendario', $id); if (!$evento) respondError('Evento no encontrado', 404);
    $body   = getBody();
    $fields = ['titulo','descripcion','tipo','fecha_inicio','fecha_fin','todo_dia','carrera'];
    foreach ($fields as $f) {
        if (!array_key_exists($f, $body)) continue;
        if ($f === 'todo_dia')  $evento[$f] = (bool)$body[$f];
        elseif (in_array($f, ['fecha_fin','carrera'])) $evento[$f] = $body[$f] ? sanitize((string)$body[$f]) : null;
        else $evento[$f] = sanitize((string)$body[$f]);
    }
    $evento['updated_at'] = date('c');
    dbUpdate('calendario', $evento); respond($evento);
}

if ($method === 'DELETE') {
    requireAuth(); if (!$id) respondError('ID requerido');
    if (!dbGet('calendario', $id)) respondError('Evento no encontrado', 404);
    dbDelete('calendario', $id); respond(['success' => true]);
}
respondError('Método no permitido', 405);
