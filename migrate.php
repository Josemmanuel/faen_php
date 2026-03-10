<?php
// ============================================================
//  migrate.php — Migración de JSON a SQLite
//  Ejecutar UNA SOLA VEZ desde el navegador, luego eliminar.
// ============================================================

// Protección básica — cambiar antes de subir
define('MIGRATE_KEY', 'faen2026');
if (($_GET['key'] ?? '') !== MIGRATE_KEY) {
    http_response_code(403);
    die('<h2>Acceso denegado. Agregá ?key=faen2026 a la URL.</h2>');
}

require_once __DIR__ . '/api/helpers.php';

$log = [];
$ok  = true;

function logMsg(string $msg, bool $error = false) {
    global $log;
    $log[] = ['msg' => $msg, 'error' => $error];
    if ($error) global $ok; $ok = false;
}

// ── 1. Crear tablas ──────────────────────────────────────────
try {
    $pdo = db();
    $tablas = ['users','roles','news','autoridades','carreras','codigos',
               'biblioteca','calendario','documentos','galeria','mensajes','noticias_cefaen'];
    foreach ($tablas as $t) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS {$t} (id TEXT PRIMARY KEY, data TEXT NOT NULL)");
        logMsg("✅ Tabla '{$t}' lista");
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS config (key TEXT PRIMARY KEY, value TEXT NOT NULL)");
    logMsg("✅ Tabla 'config' lista");
} catch (Exception $e) {
    logMsg("❌ Error creando tablas: " . $e->getMessage(), true);
}

// ── 2. Función de migración ───────────────────────────────────
function migrarJson(string $jsonFile, string $tabla, string $idField = 'id'): void {
    $path = DATA_DIR . $jsonFile;
    if (!file_exists($path)) { logMsg("⚠️  {$jsonFile} no existe, se omite"); return; }
    $items = json_decode(file_get_contents($path), true) ?? [];
    if (empty($items)) { logMsg("ℹ️  {$jsonFile} está vacío"); return; }

    $count = 0;
    foreach ($items as $item) {
        if (!isset($item[$idField])) continue;
        try {
            $st = db()->prepare("INSERT OR IGNORE INTO {$tabla} (id, data) VALUES (?, ?)");
            $st->execute([$item[$idField], json_encode($item, JSON_UNESCAPED_UNICODE)]);
            $count++;
        } catch (Exception $e) {
            logMsg("❌ Error en {$tabla}: " . $e->getMessage(), true);
        }
    }
    logMsg("✅ {$tabla}: {$count} registros migrados desde {$jsonFile}");
}

// ── 3. Migrar cada JSON ───────────────────────────────────────
migrarJson('users.json',          'users');
migrarJson('roles.json',          'roles');
migrarJson('news.json',           'news');
migrarJson('autoridades.json',    'autoridades');
migrarJson('carreras.json',       'carreras');
migrarJson('codigos.json',        'codigos');
migrarJson('biblioteca.json',     'biblioteca');
migrarJson('calendario.json',     'calendario');
migrarJson('documents.json',      'documentos');
migrarJson('galeria.json',        'galeria');
migrarJson('mensajes.json',       'mensajes');
migrarJson('noticias_cefaen.json','noticias_cefaen');

// ── 4. Migrar config.json ─────────────────────────────────────
$configPath = DATA_DIR . 'config.json';
if (file_exists($configPath)) {
    $cfg = json_decode(file_get_contents($configPath), true) ?? [];
    if (!empty($cfg)) {
        try {
            $st = db()->prepare("INSERT OR REPLACE INTO config (key, value) VALUES ('main', ?)");
            $st->execute([json_encode($cfg, JSON_UNESCAPED_UNICODE)]);
            logMsg("✅ config: migrado correctamente");
        } catch (Exception $e) {
            logMsg("❌ Error en config: " . $e->getMessage(), true);
        }
    } else {
        logMsg("ℹ️  config.json está vacío, se usará config por defecto");
    }
} else {
    logMsg("⚠️  config.json no existe, se usará config por defecto");
}

// ── 5. Verificar conteos ──────────────────────────────────────
$tablas = ['users','roles','news','autoridades','carreras','codigos',
           'biblioteca','calendario','documentos','galeria','mensajes','noticias_cefaen'];
foreach ($tablas as $t) {
    $count = db()->query("SELECT COUNT(*) FROM {$t}")->fetchColumn();
    logMsg("📊 {$t}: {$count} registros en SQLite");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Migración FAEN — JSON a SQLite</title>
<style>
    body { font-family: monospace; background: #0f1117; color: #e5e7eb; padding: 2rem; }
    h1   { color: #4f8ef7; }
    .ok  { color: #10b981; }
    .err { color: #ef4444; }
    .warn{ color: #f59e0b; }
    .info{ color: #6b7280; }
    .box { background: #1e2333; border-radius: 8px; padding: 1.5rem; margin-top: 1rem; }
    .result { font-size: 1.2rem; margin-top: 1.5rem; padding: 1rem; border-radius: 8px; }
    .result.ok  { background: #064e3b; color: #10b981; }
    .result.err { background: #7f1d1d; color: #ef4444; }
</style>
</head>
<body>
<h1>🔄 Migración FAEN — JSON → SQLite</h1>
<div class="box">
<?php foreach ($log as $entry): ?>
    <div class="<?= $entry['error'] ? 'err' : (str_starts_with($entry['msg'], '⚠') ? 'warn' : (str_starts_with($entry['msg'], 'ℹ') ? 'info' : 'ok')) ?>">
        <?= htmlspecialchars($entry['msg']) ?>
    </div>
<?php endforeach; ?>
</div>
<?php if ($ok): ?>
    <div class="result ok">
        ✅ Migración completada exitosamente.<br>
        <strong>IMPORTANTE: Eliminá este archivo (migrate.php) del servidor ahora.</strong>
    </div>
<?php else: ?>
    <div class="result err">
        ❌ Hubo errores durante la migración. Revisá los mensajes de arriba.
    </div>
<?php endif; ?>
</body>
</html>
