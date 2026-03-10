<?php
require_once __DIR__ . '/../helpers.php';
cors();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// ─── CHECK USERNAME ──────────────────────────────────────────
if ($method === 'GET' && $action === 'check_username') {
    $username = trim($_GET['username'] ?? '');
    if (!$username) respondError('username requerido', 400);
    $users = dbAll('users');
    $existe = false;
    foreach ($users as $u) {
        if (strtolower($u['username']) === strtolower($username)) { $existe = true; break; }
    }
    respond(['available' => !$existe]);
}

// ─── LOGIN ───────────────────────────────────────────────────
if ($method === 'POST' && $action === 'login') {
    $body     = getBody();
    $username = trim($body['username'] ?? '');
    $password = trim($body['password'] ?? '');
    if (!$username || !$password) respondError('Usuario y contraseña requeridos', 400);

    $users = dbAll('users');
    $user  = null;
    foreach ($users as $u) {
        if ($u['username'] === $username && ($u['enabled'] ?? true)) { $user = $u; break; }
    }
    if (!$user || !password_verify($password, $user['password_hash'])) {
        respondError('Credenciales incorrectas', 401);
    }

    $payload = ['sub' => $user['id'], 'username' => $user['username'],
                'role' => $user['role'], 'permissions' => $user['permissions'] ?? []];
    $token = jwtCreate($payload);
    setcookie('jwt', $token, ['expires'=>time()+JWT_EXPIRY,'path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>isset($_SERVER['HTTPS'])]);
    $safeUser = $user; unset($safeUser['password_hash']);
    respond(['access_token' => $token, 'user' => $safeUser]);
}

// ─── REGISTER ────────────────────────────────────────────────
if ($method === 'POST' && $action === 'register') {
    $body     = getBody();
    $username = trim($body['username'] ?? '');
    $password = trim($body['password'] ?? '');
    $nombre   = sanitize($body['nombre']   ?? '');
    $dni      = sanitize($body['dni']      ?? '');
    $email    = sanitize($body['email']    ?? '');
    $carrera  = sanitize($body['carrera']  ?? '');
    $anio     = (int)($body['anio']        ?? 0);
    $telefono = sanitize($body['telefono'] ?? '');
    $codigo   = strtoupper(trim($body['codigo'] ?? ''));

    if (!$username || !$password || !$nombre || !$dni || !$codigo)
        respondError('username, password, nombre, dni y codigo son requeridos', 400);
    if (strlen($password) < 6) respondError('La contraseña debe tener al menos 6 caracteres', 400);

    $users = dbAll('users');
    foreach ($users as $u) {
        if ($u['username'] === $username) respondError('El nombre de usuario ya está en uso', 409);
        if (!empty($u['dni']) && $u['dni'] === $dni) respondError('Ya existe una cuenta con ese DNI', 409);
    }

    $codigos = dbAll('codigos');
    $codigoItem  = null;
    foreach ($codigos as $c) {
        if (strtoupper($c['codigo']) !== $codigo) continue;
        if (!($c['activo'] ?? true)) respondError('Este código está desactivado', 403);
        if ($c['fecha_expiracion'] && $c['fecha_expiracion'] < date('Y-m-d')) respondError('Este código ha vencido', 403);
        if ($c['usos_maximos'] !== null && $c['usos_actuales'] >= $c['usos_maximos']) respondError('Este código alcanzó el límite de usos', 403);
        $codigoItem = $c;
        break;
    }
    if (!$codigoItem) respondError('Código de acceso inválido', 403);

    $newUser = [
        'id' => 'est_' . generateId(), 'username' => $username, 'nombre' => $nombre,
        'dni' => $dni, 'email' => $email, 'telefono' => $telefono, 'carrera' => $carrera,
        'anio' => $anio, 'password_hash' => password_hash($password, PASSWORD_BCRYPT),
        'role' => 'estudiante',
        'permissions' => ['noticias'=>'nada','autoridades'=>'nada','carreras'=>'nada',
            'documentos'=>'nada','galeria'=>'nada','mensajes'=>'nada','config'=>'nada',
            'usuarios'=>'nada','biblioteca'=>'nada','calendario'=>'nada','codigos'=>'nada'],
        'codigo_usado' => $codigo, 'enabled' => true,
        'created_at' => date('c'), 'updated_at' => date('c'),
    ];
    dbInsert('users', $newUser);

    $codigoItem['usos_actuales'] = ($codigoItem['usos_actuales'] ?? 0) + 1;
    $codigoItem['updated_at']    = date('c');
    dbUpdate('codigos', $codigoItem);

    $safe = $newUser; unset($safe['password_hash']);
    respond(['message' => 'Cuenta creada exitosamente', 'user' => $safe], 201);
}

// ─── LOGOUT ──────────────────────────────────────────────────
if ($method === 'POST' && $action === 'logout') {
    setcookie('jwt', '', time() - 3600, '/');
    respond(['message' => 'Sesión cerrada correctamente']);
}

// ─── ME ──────────────────────────────────────────────────────
if ($method === 'GET' && $action === 'me') {
    $payload = requireAuth();
    $user    = dbGet('users', $payload['sub']);
    if (!$user) respondError('Usuario no encontrado', 404);
    unset($user['password_hash']);
    respond($user);
}

respondError('Acción no válida', 404);
