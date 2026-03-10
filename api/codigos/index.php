<?php
require_once __DIR__ . '/../helpers.php';
cors();
$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id']     ?? null;
$action = $_GET['action'] ?? '';

if ($method === 'POST' && $action === 'validar') {
    $body   = getBody();
    $codigo = strtoupper(trim($body['codigo'] ?? ''));
    if (!$codigo) respondError('Código requerido', 400);
    foreach (dbAll('codigos') as $c) {
        if (strtoupper($c['codigo']) !== $codigo) continue;
        if (!($c['activo'] ?? true))              respondError('Este código está desactivado', 403);
        if ($c['fecha_expiracion'] && $c['fecha_expiracion'] < date('Y-m-d')) respondError('Este código ha vencido', 403);
        if ($c['usos_maximos'] !== null && $c['usos_actuales'] >= $c['usos_maximos']) respondError('Este código alcanzó el límite de usos', 403);
        respond(['valido' => true, 'nombre' => $c['nombre']]);
    }
    respondError('Código inválido', 404);
}

if ($method === 'GET') {
    requireAuth();
    $codigos = dbAll('codigos', "json_extract(data,'$.created_at') DESC");
    if ($id) { $c = dbGet('codigos',$id); if(!$c) respondError('Código no encontrado',404); respond($c); }
    respond(array_values($codigos));
}

if ($method === 'POST' && !$action) {
    requireAuth();
    $body   = getBody();
    $nombre = sanitize($body['nombre'] ?? '');
    $codigo = strtoupper(sanitize($body['codigo'] ?? ''));
    if (!$nombre) respondError('nombre es requerido');
    if (!$codigo) $codigo = 'FAEN-' . strtoupper(substr(uniqid(), -6));
    foreach (dbAll('codigos') as $c) {
        if (strtoupper($c['codigo']) === $codigo) respondError('Ya existe un código con ese valor', 409);
    }
    $usosMaximos = isset($body['usos_maximos']) && $body['usos_maximos'] !== '' && $body['usos_maximos'] !== null
        ? (int)$body['usos_maximos'] : null;
    $fechaExp = sanitize($body['fecha_expiracion'] ?? '');
    $item = ['id'=>generateId(),'nombre'=>$nombre,'codigo'=>$codigo,'activo'=>true,
             'usos_maximos'=>$usosMaximos,'usos_actuales'=>0,'fecha_expiracion'=>$fechaExp?:null,
             'created_at'=>date('c'),'updated_at'=>date('c')];
    dbInsert('codigos', $item); respond($item, 201);
}

if ($method === 'PUT') {
    requireAuth(); if (!$id) respondError('ID requerido');
    $c    = dbGet('codigos', $id); if (!$c) respondError('Código no encontrado', 404);
    $body = getBody();
    if (isset($body['nombre']))  $c['nombre'] = sanitize($body['nombre']);
    if (isset($body['activo']))  $c['activo'] = (bool)$body['activo'];
    if (array_key_exists('usos_maximos', $body))
        $c['usos_maximos'] = ($body['usos_maximos'] !== null && $body['usos_maximos'] !== '') ? (int)$body['usos_maximos'] : null;
    if (array_key_exists('fecha_expiracion', $body)) $c['fecha_expiracion'] = $body['fecha_expiracion'] ?: null;
    $c['updated_at'] = date('c');
    dbUpdate('codigos', $c); respond($c);
}

if ($method === 'DELETE') {
    requireAuth(); if (!$id) respondError('ID requerido');
    dbDelete('codigos', $id); respond(['success' => true]);
}
respondError('Método no permitido', 405);
