<?php
// ============================================================
//  helpers.php — Funciones compartidas por toda la API
// ============================================================

// ---------- CORS ----------
function cors() {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
    header("Access-Control-Allow-Origin: $origin");
    header("Access-Control-Allow-Credentials: true");
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
    header("Content-Type: application/json; charset=UTF-8");
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit();
    }
}

// ---------- Rutas ----------
define('DATA_DIR',    __DIR__ . '/../data/');
define('UPLOADS_DIR', __DIR__ . '/../uploads/');
define('JWT_SECRET',  getenv('JWT_SECRET') ?: 'cambiar_esto_en_produccion');
define('JWT_EXPIRY',  8 * 60 * 60); // 8 horas en segundos

// ---------- JSON helpers ----------
function readJson(string $file): array {
    $path = DATA_DIR . $file;
    if (!file_exists($path)) return [];
    $content = file_get_contents($path);
    return json_decode($content, true) ?? [];
}

function writeJson(string $file, $data): void {
    $path = DATA_DIR . $file;
    if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0775, true);
    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// ---------- Respuestas ----------
function respond($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

function respondError(string $message, int $code = 400): void {
    respond(['error' => $message, 'message' => $message], $code);
}

// ---------- Body ----------
function getBody(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    return json_decode($raw, true) ?? [];
}

// ---------- JWT mínimo (sin librería) ----------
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
    // 1. Authorization header
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/Bearer\s+(.+)/i', $auth, $m)) return $m[1];
    // 2. Cookie
    return $_COOKIE['jwt'] ?? null;
}

function requireAuth(): array {
    $token = getTokenFromRequest();
    if (!$token) respondError('No autenticado', 401);
    $payload = jwtVerify($token);
    if (!$payload) respondError('Token inválido o expirado', 401);
    return $payload;
}

// ---------- Utilidades ----------
function generateId(): string {
    return uniqid('', true);
}

function sanitize(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

function handleUpload(string $field, string $subfolder = ''): ?string {
    if (empty($_FILES[$field]['tmp_name'])) return null;
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) return null;

    $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed  = ['jpg','jpeg','png','gif','webp','pdf','doc','docx'];
    if (!in_array($ext, $allowed)) return null;

    $dir = UPLOADS_DIR . ($subfolder ? $subfolder . '/' : '');
    if (!is_dir($dir)) mkdir($dir, 0775, true);

    $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file['name']);
    $dest     = $dir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) return null;

    return 'uploads/' . ($subfolder ? $subfolder . '/' : '') . $filename;
}

function deleteFile(string $relativePath): void {
    $path = __DIR__ . '/../../' . ltrim($relativePath, '/');
    if (file_exists($path)) @unlink($path);
}
