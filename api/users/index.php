<?php
require_once __DIR__ . '/../helpers.php';
cors();

$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id']     ?? null;
$action = $_GET['action'] ?? ''; // roles | permissions

// ════════════════════════════════════════
//  ROLES  (action=roles)
// ════════════════════════════════════════

if ($action === 'roles') {

    if ($method === 'GET') {
        respond(readJson('roles.json'));
    }

    if ($method === 'POST') {
        requireAuth();
        $body = getBody();
        $name = sanitize($body['name'] ?? '');
        if (!$name) respondError('name es requerido');

        $roles = readJson('roles.json');
        foreach ($roles as $r) {
            if ($r['name'] === $name) respondError("El rol '$name' ya existe");
        }

        $defaultPerms = ['noticias'=>'none','autoridades'=>'none','carreras'=>'none',
                         'documentos'=>'none','galeria'=>'none','mensajes'=>'none',
                         'config'=>'none','usuarios'=>'none'];

        $role = [
            'id'                  => 'role_' . generateId(),
            'name'                => $name,
            'description'         => sanitize($body['description'] ?? ''),
            'default_permissions' => $body['default_permissions'] ?? $defaultPerms,
        ];
        $roles[] = $role;
        writeJson('roles.json', $roles);
        respond($role, 201);
    }

    if ($method === 'PUT') {
        requireAuth();
        if (!$id) respondError('ID requerido');
        $roles = readJson('roles.json');
        $body  = getBody();
        foreach ($roles as &$r) {
            if ($r['id'] === $id) {
                if (isset($body['description'])) $r['description'] = sanitize($body['description']);
                if (isset($body['default_permissions'])) $r['default_permissions'] = $body['default_permissions'];
                writeJson('roles.json', $roles);
                respond($r);
            }
        }
        respondError('Rol no encontrado', 404);
    }

    if ($method === 'DELETE') {
        requireAuth();
        if (!$id) respondError('ID requerido');
        $protected = ['role_admin','role_editor','role_moderador','role_viewer'];
        if (in_array($id, $protected)) respondError('No se puede eliminar un rol del sistema');

        $roles = readJson('roles.json');
        foreach ($roles as $i => $r) {
            if ($r['id'] === $id) {
                array_splice($roles, $i, 1);
                writeJson('roles.json', array_values($roles));
                respond(['success' => true]);
            }
        }
        respondError('Rol no encontrado', 404);
    }

    respondError('Método no permitido', 405);
}

// ════════════════════════════════════════
//  USUARIOS
// ════════════════════════════════════════

if ($method === 'GET') {
    requireAuth();
    $users = readJson('users.json');
    // Nunca devolver password_hash
    $safe = array_map(function($u){ unset($u['password_hash']); return $u; }, $users);
    if ($id) {
        foreach ($safe as $u) {
            if ($u['id'] === $id) respond($u);
        }
        respondError('Usuario no encontrado', 404);
    }
    respond(array_values($safe));
}

if ($method === 'POST') {
    requireAuth();
    $body     = getBody();
    $username = sanitize($body['username'] ?? '');
    $email    = sanitize($body['email']    ?? '');
    $password = $body['password'] ?? '';
    $role     = sanitize($body['role']     ?? 'viewer');

    if (!$username || !$password) respondError('username y password son requeridos');

    $users = readJson('users.json');
    foreach ($users as $u) {
        if ($u['username'] === $username) respondError("El usuario '$username' ya existe");
    }

    $defaultPerms = ['noticias'=>'none','autoridades'=>'none','carreras'=>'none',
                     'documentos'=>'none','galeria'=>'none','mensajes'=>'none',
                     'config'=>'none','usuarios'=>'none'];

    $user = [
        'id'            => 'user_' . generateId(),
        'username'      => $username,
        'email'         => $email,
        'password_hash' => password_hash($password, PASSWORD_BCRYPT),
        'role'          => $role,
        'permissions'   => $body['permissions'] ?? $defaultPerms,
        'enabled'       => true,
        'created_at'    => date('c'),
        'updated_at'    => date('c'),
    ];
    $users[] = $user;
    writeJson('users.json', $users);
    unset($user['password_hash']);
    respond($user, 201);
}

if ($method === 'PUT') {
    requireAuth();
    if (!$id) respondError('ID requerido');

    // Asignar permisos: /api/users?id=xxx&action=permissions
    $users = readJson('users.json');
    $body  = getBody();

    foreach ($users as &$u) {
        if ($u['id'] === $id) {
            if ($action === 'permissions' && isset($body['module']) && isset($body['permission'])) {
                $u['permissions'][$body['module']] = $body['permission'];
            } else {
                if (isset($body['email']))    $u['email']   = sanitize($body['email']);
                if (isset($body['role']))     $u['role']    = sanitize($body['role']);
                if (isset($body['enabled']))  $u['enabled'] = (bool)$body['enabled'];
                if (isset($body['permissions'])) $u['permissions'] = $body['permissions'];
                if (!empty($body['password'])) {
                    $u['password_hash'] = password_hash($body['password'], PASSWORD_BCRYPT);
                }
            }
            $u['updated_at'] = date('c');
            writeJson('users.json', $users);
            $safe = $u; unset($safe['password_hash']);
            respond($safe);
        }
    }
    respondError('Usuario no encontrado', 404);
}

if ($method === 'DELETE') {
    requireAuth();
    if (!$id) respondError('ID requerido');
    if ($id === 'user_admin') respondError('No se puede eliminar el usuario admin');

    $users = readJson('users.json');
    foreach ($users as $i => $u) {
        if ($u['id'] === $id) {
            array_splice($users, $i, 1);
            writeJson('users.json', array_values($users));
            respond(['success' => true]);
        }
    }
    respondError('Usuario no encontrado', 404);
}

respondError('Método no permitido', 405);
