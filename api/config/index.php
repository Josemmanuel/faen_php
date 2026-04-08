<?php
require_once __DIR__ . '/../helpers.php';
cors();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$subId  = $_GET['subid']  ?? null;
$linkId = $_GET['linkid'] ?? null;

if ($method === 'GET') {
    if ($action === 'preinscripcion')  respond(getConfig()['preinscripcion']);
    if ($action === 'redes_sociales')  respond(getConfig()['redes_sociales'] ?? []);
    if ($action === 'instagram_cefaen') respond(['instagram_cefaen' => getConfig()['instagram_cefaen'] ?? '']);
    if ($action === 'claustros') {
        $cfg = getConfig();
        if ($subId) { foreach ($cfg['claustros'] as $c) { if ($c['id'] === $subId) respond($c); } respondError('Claustro no encontrado', 404); }
        respond($cfg['claustros']);
    }
    if ($action === 'smtp') {
    $smtp = getConfig()['smtp'] ?? [];
    respond([
        'enabled'      => $smtp['enabled']   ?? false,
        'host'         => $smtp['host']      ?? '',
        'port'         => $smtp['port']      ?? 587,
        'username'     => $smtp['username']  ?? '',
        'from'         => $smtp['from']      ?? '',
        'from_name'    => $smtp['from_name'] ?? 'FAEN',
        'has_password' => !empty($smtp['password']),
    ]);
}
    respondError('Acción no válida', 404);
}

if ($method === 'PUT') {
    requireAuth();
    if ($action === 'redes_sociales') {
        $body = getBody(); $cfg = getConfig();
        $cfg['redes_sociales'] = ['instagram'=>sanitize(trim($body['instagram']??'')),'facebook'=>sanitize(trim($body['facebook']??'')),
                                  'tiktok'=>sanitize(trim($body['tiktok']??'')),'whatsapp'=>sanitize(trim($body['whatsapp']??''))];
        saveConfig($cfg); respond($cfg['redes_sociales']);
    }
    if ($action === 'instagram_cefaen') {
        $body = getBody(); $cfg = getConfig();
        $cfg['instagram_cefaen'] = ltrim(sanitize(trim($body['instagram_cefaen']??'')), '@');
        saveConfig($cfg); respond(['instagram_cefaen' => $cfg['instagram_cefaen']]);
    }
    if ($action === 'smtp') {
    $body = getBody(); $cfg = getConfig();
    $current = $cfg['smtp'] ?? [];
    $cfg['smtp'] = [
        'enabled'   => (bool)($body['enabled']   ?? false),
        'host'      => sanitize($body['host']      ?? $current['host']      ?? ''),
        'port'      => (int)($body['port']         ?? $current['port']      ?? 587),
        'username'  => sanitize($body['username']  ?? $current['username']  ?? ''),
        'from'      => sanitize($body['from']      ?? $current['from']      ?? ''),
        'from_name' => sanitize($body['from_name'] ?? $current['from_name'] ?? 'FAEN'),
        'password'  => !empty($body['password']) ? $body['password'] : ($current['password'] ?? ''),
    ];
    saveConfig($cfg);
    respond(['message' => 'Configuración SMTP guardada correctamente']);
}

    $cfg  = getConfig(); $body = getBody();
    if ($action === 'preinscripcion') {
        $en = $body['enabled'] ?? false;
        $cfg['preinscripcion']['enabled'] = $en === true || $en === 'true' || $en === 1 || $en === '1';
        $cfg['preinscripcion']['url']     = sanitize($body['url'] ?? '');
        saveConfig($cfg); respond($cfg['preinscripcion']);
    }
    if ($action === 'claustros' && $subId && $linkId) {
        foreach ($cfg['claustros'] as &$claustro) {
            if ($claustro['id'] === $subId) {
                foreach ($claustro['links'] as &$link) {
                    if ($link['id'] === $linkId) {
                        if (isset($body['title'])) $link['title'] = sanitize($body['title']);
                        if (isset($body['url']))   $link['url']   = sanitize($body['url']);
                        if (isset($body['icon']))  $link['icon']  = sanitize($body['icon']);
                        saveConfig($cfg); respond($link);
                    }
                }
                respondError('Enlace no encontrado', 404);
            }
        }
        respondError('Claustro no encontrado', 404);
    }
    respondError('Acción no válida', 404);
}

if ($method === 'POST') {
    requireAuth(); $cfg = getConfig(); $body = getBody();
    if ($action === 'claustros' && $subId) {
        $title = sanitize($body['title']??''); $url = sanitize($body['url']??''); $icon = sanitize($body['icon']??'🔗');
        if (!$title || !$url) respondError('title y url son requeridos');
        foreach ($cfg['claustros'] as &$claustro) {
            if ($claustro['id'] === $subId) {
                $link = ['id'=>generateId(),'title'=>$title,'url'=>$url,'icon'=>$icon];
                $claustro['links'][] = $link; saveConfig($cfg); respond($link, 201);
            }
        }
        respondError('Claustro no encontrado', 404);
    }
    respondError('Acción no válida', 404);
}

if ($method === 'DELETE') {
    requireAuth(); $cfg = getConfig();
    if ($action === 'claustros' && $subId && $linkId) {
        foreach ($cfg['claustros'] as &$claustro) {
            if ($claustro['id'] === $subId) {
                foreach ($claustro['links'] as $i => $link) {
                    if ($link['id'] === $linkId) { array_splice($claustro['links'], $i, 1); saveConfig($cfg); respond(['success'=>true]); }
                }
                respondError('Enlace no encontrado', 404);
            }
        }
        respondError('Claustro no encontrado', 404);
    }
    respondError('Acción no válida', 404);
}
respondError('Método no permitido', 405);
