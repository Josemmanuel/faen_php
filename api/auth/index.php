<?php
require_once __DIR__ . '/../helpers.php';
cors();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// POST /api/auth/login
if ($method === 'POST' && $action === 'login') {
    $body = getBody();
    $username = trim($body['username'] ?? '');
    $password = trim($body['password'] ?? '');

    if (!$username || !$password) {
        respondError('Usuario y contraseña requeridos', 400);
    }

    $users = readJson('users.json');
    $user  = null;
    foreach ($users as $u) {
        if ($u['username'] === $username && ($u['enabled'] ?? true)) {
            $user = $u;
            break;
        }
    }

    if (!$user || !password_verify($password, $user['password_hash'])) {
        respondError('Credenciales incorrectas', 401);
    }

    $payload = [
        'sub'         => $user['id'],
        'username'    => $user['username'],
        'role'        => $user['role'],
        'permissions' => $user['permissions'] ?? [],
    ];

    $token = jwtCreate($payload);

    // Cookie httpOnly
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

// POST /api/auth/logout
if ($method === 'POST' && $action === 'logout') {
    setcookie('jwt', '', time() - 3600, '/');
    respond(['message' => 'Sesión cerrada correctamente']);
}

// GET /api/auth/me
if ($method === 'GET' && $action === 'me') {
    $payload = requireAuth();
    $users   = readJson('users.json');
    foreach ($users as $u) {
        if ($u['id'] === $payload['sub']) {
            unset($u['password_hash']);
            respond($u);
        }
    }
    respondError('Usuario no encontrado', 404);
}

respondError('Acción no válida', 404);
