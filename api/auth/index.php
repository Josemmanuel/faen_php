<?php
// api/auth/index.php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db/database.php';
cors();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// ── Rutas delegadas ───────────────────────────────────────────────────────
if ($action === 'forgot-password') {
    require __DIR__ . '/forgot-password.php';
    exit();
}
if ($action === 'reset-password') {
    require __DIR__ . '/reset-password.php';
    exit();
}
if ($action === 'login-logs') {
    require __DIR__ . '/login-logs.php';
    exit();
}

// ── Helpers internos ──────────────────────────────────────────────────────
function logLogin(string $username, bool $success): void {
    try {
        $db = getDB();
        $db->prepare("
            INSERT INTO login_logs (username, ip_address, user_agent, success)
            VALUES (?, ?, ?, ?)
        ")->execute([
            $username,
            $_SERVER['REMOTE_ADDR']     ?? 'unknown',
            substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
            $success ? 1 : 0,
        ]);
    } catch (Exception $e) {
        error_log('[FAEN] login_log error: ' . $e->getMessage());
    }
}

// Busca un usuario por username en SQLite (tabla users con columna data JSON)
// Si no lo encuentra en SQLite, busca en users.json como fallback
function findUserByUsername(string $username): ?array {
    // 1. Buscar en SQLite
    try {
        $db   = getDB();
        $stmt = $db->query("SELECT data FROM users");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $u = json_decode($row['data'], true);
            if (($u['username'] ?? '') === $username && ($u['enabled'] ?? true)) {
                return $u;
            }
        }
    } catch (Exception $e) {
        error_log('[FAEN] SQLite users error: ' . $e->getMessage());
    }

    // 2. Fallback a users.json
    $users = readJson('users.json');
    foreach ($users as $u) {
        if (($u['username'] ?? '') === $username && ($u['enabled'] ?? true)) {
            return $u;
        }
    }

    return null;
}

// Busca un usuario por ID en SQLite, con fallback a users.json
function findUserById(string $id): ?array {
    // 1. Buscar en SQLite
    try {
        $db   = getDB();
        $stmt = $db->prepare("SELECT data FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) return json_decode($row['data'], true);
    } catch (Exception $e) {
        error_log('[FAEN] SQLite users error: ' . $e->getMessage());
    }

    // 2. Fallback a users.json
    $users = readJson('users.json');
    foreach ($users as $u) {
        if ($u['id'] === $id) return $u;
    }

    return null;
}

// ── POST /api/auth/login ──────────────────────────────────────────────────
if ($method === 'POST' && $action === 'login') {
    $body     = getBody();
    $username = trim($body['username'] ?? '');
    $password = trim($body['password'] ?? '');

    if (!$username || !$password) {
        respondError('Usuario y contraseña requeridos', 400);
    }

    $user = findUserByUsername($username);

    if (!$user || !password_verify($password, $user['password_hash'])) {
        logLogin($username, false);
        respondError('Credenciales incorrectas', 401);
    }

    logLogin($username, true);

    $payload = [
        'sub'         => $user['id'],
        'username'    => $user['username'],
        'role'        => $user['role'],
        'permissions' => $user['permissions'] ?? [],
    ];

    $token = jwtCreate($payload);

    setcookie('jwt', $token, [
        'expires'  => time() + JWT_EXPIRY,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => isset($_SERVER['HTTPS']),
    ]);

    $safeUser = $user;
    unset($safeUser['password_hash']);

    respond(['access_token' => $token, 'user' => $safeUser]);
}

// ── POST /api/auth/logout ─────────────────────────────────────────────────
if ($method === 'POST' && $action === 'logout') {
    setcookie('jwt', '', time() - 3600, '/');
    respond(['message' => 'Sesión cerrada correctamente']);
}

// ── GET /api/auth/me ──────────────────────────────────────────────────────
if ($method === 'GET' && $action === 'me') {
    $payload = requireAuth();
    $user    = findUserById($payload['sub']);

    if (!$user) respondError('Usuario no encontrado', 404);

    unset($user['password_hash']);
    respond($user);
}

respondError('Acción no válida', 404);
