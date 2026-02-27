<?php
require_once __DIR__ . '/../helpers.php';
cors();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';   // preinscripcion | claustros
$subId  = $_GET['subid']  ?? null; // ID de claustro
$linkId = $_GET['linkid'] ?? null; // ID de enlace

// ─── Configuración por defecto ───────────────────────────────
function defaultConfig(): array {
    return [
        'preinscripcion' => ['enabled' => false, 'url' => ''],
        'claustros' => [
            ['id'=>'estudiantes', 'name'=>'Estudiantes', 'icon'=>'👨‍🎓', 'links'=>[]],
            ['id'=>'graduados',   'name'=>'Graduados',   'icon'=>'🎓',   'links'=>[]],
            ['id'=>'docentes',    'name'=>'Docentes',    'icon'=>'👨‍🏫', 'links'=>[]],
            ['id'=>'no-docentes', 'name'=>'No Docentes', 'icon'=>'👨‍💼', 'links'=>[]],
        ],
    ];
}

function getConfig(): array {
    $cfg = readJson('config.json');
    if (empty($cfg)) $cfg = defaultConfig();
    if (!isset($cfg['claustros'])) $cfg['claustros'] = defaultConfig()['claustros'];
    if (!isset($cfg['preinscripcion'])) $cfg['preinscripcion'] = defaultConfig()['preinscripcion'];
    return $cfg;
}

// ─── GET ────────────────────────────────────────────────────

if ($method === 'GET') {

    if ($action === 'preinscripcion') {
        respond(getConfig()['preinscripcion']);
    }

    if ($action === 'claustros') {
        $cfg = getConfig();
        if ($subId) {
            foreach ($cfg['claustros'] as $c) {
                if ($c['id'] === $subId) respond($c);
            }
            respondError('Claustro no encontrado', 404);
        }
        respond($cfg['claustros']);
    }

    respondError('Acción no válida', 404);
}

// ─── PUT ────────────────────────────────────────────────────

if ($method === 'PUT') {
    requireAuth();
    $cfg  = getConfig();
    $body = getBody();

    if ($action === 'preinscripcion') {
        $en = $body['enabled'] ?? false;
        $cfg['preinscripcion']['enabled'] = $en === true || $en === 'true' || $en === 1 || $en === '1';
        $cfg['preinscripcion']['url']     = sanitize($body['url'] ?? '');
        writeJson('config.json', $cfg);
        respond($cfg['preinscripcion']);
    }

    // PUT claustro link: /api/config?action=claustros&subid=estudiantes&linkid=xxx
    if ($action === 'claustros' && $subId && $linkId) {
        foreach ($cfg['claustros'] as &$claustro) {
            if ($claustro['id'] === $subId) {
                foreach ($claustro['links'] as &$link) {
                    if ($link['id'] === $linkId) {
                        if (isset($body['title'])) $link['title'] = sanitize($body['title']);
                        if (isset($body['url']))   $link['url']   = sanitize($body['url']);
                        if (isset($body['icon']))  $link['icon']  = sanitize($body['icon']);
                        writeJson('config.json', $cfg);
                        respond($link);
                    }
                }
                respondError('Enlace no encontrado', 404);
            }
        }
        respondError('Claustro no encontrado', 404);
    }

    respondError('Acción no válida', 404);
}

// ─── POST ────────────────────────────────────────────────────

if ($method === 'POST') {
    requireAuth();
    $cfg  = getConfig();
    $body = getBody();

    // POST claustro link: /api/config?action=claustros&subid=estudiantes
    if ($action === 'claustros' && $subId) {
        $title = sanitize($body['title'] ?? '');
        $url   = sanitize($body['url']   ?? '');
        $icon  = sanitize($body['icon']  ?? '🔗');

        if (!$title || !$url) respondError('title y url son requeridos');

        foreach ($cfg['claustros'] as &$claustro) {
            if ($claustro['id'] === $subId) {
                $link = ['id' => generateId(), 'title' => $title, 'url' => $url, 'icon' => $icon];
                $claustro['links'][] = $link;
                writeJson('config.json', $cfg);
                respond($link, 201);
            }
        }
        respondError('Claustro no encontrado', 404);
    }

    respondError('Acción no válida', 404);
}

// ─── DELETE ──────────────────────────────────────────────────

if ($method === 'DELETE') {
    requireAuth();
    $cfg = getConfig();

    // DELETE claustro link: /api/config?action=claustros&subid=estudiantes&linkid=xxx
    if ($action === 'claustros' && $subId && $linkId) {
        foreach ($cfg['claustros'] as &$claustro) {
            if ($claustro['id'] === $subId) {
                foreach ($claustro['links'] as $i => $link) {
                    if ($link['id'] === $linkId) {
                        array_splice($claustro['links'], $i, 1);
                        writeJson('config.json', $cfg);
                        respond(['success' => true]);
                    }
                }
                respondError('Enlace no encontrado', 404);
            }
        }
        respondError('Claustro no encontrado', 404);
    }

    respondError('Acción no válida', 404);
}

respondError('Método no permitido', 405);
