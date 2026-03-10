<?php
// ============================================================
//  helpers.php — v2.0 SQLite
// ============================================================

function cors() {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
    header("Access-Control-Allow-Origin: $origin");
    header("Access-Control-Allow-Credentials: true");
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
    header("Content-Type: application/json; charset=UTF-8");
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
}

define('DATA_DIR',    __DIR__ . '/../data/');
define('DB_PATH',     __DIR__ . '/../data/faen.db');
define('UPLOADS_DIR', __DIR__ . '/../uploads/');
define('JWT_SECRET',  getenv('JWT_SECRET') ?: 'cambiar_esto_en_produccion');
define('JWT_EXPIRY',  8 * 60 * 60);

// ── SQLite ────────────────────────────────────────────────────
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . DB_PATH);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA journal_mode=WAL');
        $pdo->exec('PRAGMA foreign_keys=ON');
    }
    return $pdo;
}

function dbAll(string $table, string $orderBy = 'rowid ASC'): array {
    $rows = db()->query("SELECT data FROM {$table} ORDER BY {$orderBy}")->fetchAll();
    return array_map(fn($r) => json_decode($r['data'], true), $rows);
}

function dbGet(string $table, string $id): ?array {
    $st = db()->prepare("SELECT data FROM {$table} WHERE id = ?");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ? json_decode($row['data'], true) : null;
}

function dbInsert(string $table, array $item): void {
    $st = db()->prepare("INSERT INTO {$table} (id, data) VALUES (?, ?)");
    $st->execute([$item['id'], json_encode($item, JSON_UNESCAPED_UNICODE)]);
}

function dbUpdate(string $table, array $item): void {
    $st = db()->prepare("UPDATE {$table} SET data = ? WHERE id = ?");
    $st->execute([json_encode($item, JSON_UNESCAPED_UNICODE), $item['id']]);
}

function dbDelete(string $table, string $id): void {
    $st = db()->prepare("DELETE FROM {$table} WHERE id = ?");
    $st->execute([$id]);
}

function getConfig(): array {
    $st  = db()->query("SELECT value FROM config WHERE key = 'main'");
    $row = $st->fetch();
    if (!$row) return defaultConfig();
    $cfg = json_decode($row['value'], true) ?? [];
    if (!isset($cfg['claustros']))      $cfg['claustros']      = defaultConfig()['claustros'];
    if (!isset($cfg['preinscripcion'])) $cfg['preinscripcion'] = defaultConfig()['preinscripcion'];
    return $cfg;
}

function saveConfig(array $cfg): void {
    $st = db()->prepare("INSERT OR REPLACE INTO config (key, value) VALUES ('main', ?)");
    $st->execute([json_encode($cfg, JSON_UNESCAPED_UNICODE)]);
}

function defaultConfig(): array {
    return [
        'preinscripcion'   => ['enabled' => false, 'url' => ''],
        'instagram_cefaen' => '',
        'redes_sociales'   => ['instagram'=>'','facebook'=>'','tiktok'=>'','whatsapp'=>''],
        'claustros' => [
            ['id'=>'estudiantes', 'name'=>'Estudiantes', 'icon'=>'👨‍🎓', 'links'=>[]],
            ['id'=>'graduados',   'name'=>'Graduados',   'icon'=>'🎓',   'links'=>[]],
            ['id'=>'docentes',    'name'=>'Docentes',    'icon'=>'👨‍🏫', 'links'=>[]],
            ['id'=>'no-docentes', 'name'=>'No Docentes', 'icon'=>'👨‍💼', 'links'=>[]],
        ],
    ];
}

// Compatibilidad con código viejo durante migración
function readJson(string $file): array {
    $path = DATA_DIR . $file;
    if (!file_exists($path)) return [];
    return json_decode(file_get_contents($path), true) ?? [];
}

function writeJson(string $file, $data): void {
    $path = DATA_DIR . $file;
    if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0775, true);
    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// ── Respuestas ────────────────────────────────────────────────
function respond($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

function respondError(string $message, int $code = 400): void {
    respond(['error' => $message, 'message' => $message], $code);
}

function getBody(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    return json_decode($raw, true) ?? [];
}

// ── JWT ───────────────────────────────────────────────────────
function base64url_encode(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}
function base64url_decode(string $data): string {
    return base64_decode(strtr($data, '-_', '+/'));
}

function jwtCreate(array $payload): string {
    $header  = base64url_encode(json_encode(['alg'=>'HS256','typ'=>'JWT']));
    $payload['iat'] = time();
    $payload['exp'] = time() + JWT_EXPIRY;
    $body    = base64url_encode(json_encode($payload));
    $sig     = base64url_encode(hash_hmac('sha256', "$header.$body", JWT_SECRET, true));
    return "$header.$body.$sig";
}

function jwtVerify(string $token): ?array {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;
    [$header, $body, $sig] = $parts;
    $expected = base64url_encode(hash_hmac('sha256', "$header.$body", JWT_SECRET, true));
    if (!hash_equals($expected, $sig)) return null;
    $payload = json_decode(base64url_decode($body), true);
    if (!$payload || $payload['exp'] < time()) return null;
    return $payload;
}

function getTokenFromRequest(): ?string {
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/Bearer\s+(.+)/i', $auth, $m)) return $m[1];
    return $_COOKIE['jwt'] ?? null;
}

function requireAuth(): array {
    $token = getTokenFromRequest();
    if (!$token) respondError('No autenticado', 401);
    $payload = jwtVerify($token);
    if (!$payload) respondError('Token inválido o expirado', 401);
    return $payload;
}

// ── Utilidades ────────────────────────────────────────────────
function generateId(): string {
    return str_replace('.', '', uniqid('', true));
}

function sanitize(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

function handleUpload(string $field, string $subfolder = ''): ?string {
    if (empty($_FILES[$field]['tmp_name'])) return null;
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','gif','webp','pdf','doc','docx'];
    if (!in_array($ext, $allowed)) return null;
    $dir = UPLOADS_DIR . ($subfolder ? $subfolder . '/' : '');
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file['name']);
    $dest     = $dir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) return null;
    return 'uploads/' . ($subfolder ? $subfolder . '/' : '') . $filename;
}

function deleteFile(string $relativePath): void {
    $root = dirname(__DIR__);
    $path = $root . '/' . ltrim($relativePath, '/');
    if (file_exists($path)) @unlink($path);
}
