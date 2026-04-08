<?php
require_once __DIR__ . '/../helpers.php';
cors();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    requireAuth();
    $cfg  = readJson('config.json');
    $smtp = $cfg['smtp'] ?? [];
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

if ($method === 'PUT') {
    requireAuth();
    $body    = getBody();
    $cfg     = readJson('config.json');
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

    writeJson('config.json', $cfg);
    respond(['message' => 'Configuración SMTP guardada correctamente']);
}

respondError('Método no permitido', 405);