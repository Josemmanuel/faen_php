<?php
require_once __DIR__ . '/../helpers.php';
cors();

$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id']     ?? null;
$action = $_GET['action'] ?? '';

// ── ROLES ─────────────────────────────────────────────────────
if ($action === 'roles') {
    if ($method === 'GET')    { respond(dbAll('roles')); }
    if ($method === 'POST')   {
        requireAuth();
        $body = getBody(); $name = sanitize($body['name'] ?? '');
        if (!$name) respondError('name es requerido');
        foreach (dbAll('roles') as $r) { if ($r['name'] === $name) respondError("El rol '$name' ya existe"); }
        $role = ['id'=>'role_'.generateId(),'name'=>$name,'description'=>sanitize($body['description']??''),
                 'default_permissions'=>$body['default_permissions']??[]];
        dbInsert('roles', $role); respond($role, 201);
    }
    if ($method === 'PUT')    {
        requireAuth(); if (!$id) respondError('ID requerido');
        $role = dbGet('roles', $id); if (!$role) respondError('Rol no encontrado', 404);
        $body = getBody();
        if (isset($body['description']))         $role['description']         = sanitize($body['description']);
        if (isset($body['default_permissions'])) $role['default_permissions'] = $body['default_permissions'];
        dbUpdate('roles', $role); respond($role);
    }
    if ($method === 'DELETE') {
        requireAuth(); if (!$id) respondError('ID requerido');
        if (in_array($id, ['role_admin','role_editor','role_moderador','role_viewer']))
            respondError('No se puede eliminar un rol del sistema');
        dbDelete('roles', $id); respond(['success' => true]);
    }
    respondError('Método no permitido', 405);
}

// ── USUARIOS ──────────────────────────────────────────────────
if ($method === 'GET') {
    requireAuth();
    $roleFiltro = $_GET['role']   ?? null;
    $export     = $_GET['export'] ?? null;

    $users = dbAll('users', "json_extract(data,'$.created_at') ASC");
    $safe  = array_map(function($u){ unset($u['password_hash']); return $u; }, $users);

    if ($id) {
        foreach ($safe as $u) { if ($u['id'] === $id) respond($u); }
        respondError('Usuario no encontrado', 404);
    }
    if ($roleFiltro) $safe = array_values(array_filter($safe, fn($u) => ($u['role']??'') === $roleFiltro));

    if ($export === 'csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="estudiantes_'.date('Ymd_His').'.csv"');
        echo "\xEF\xBB\xBF";
        $cols = ['usuario','nombre','dni','email','telefono','carrera','anio','codigo_usado','created_at','enabled'];
        echo implode(',', $cols) . "\n";
        foreach ($safe as $u) {
            $row = [];
            foreach ($cols as $c) {
                $val = $u[$c] ?? '';
                if ($c === 'enabled') $val = $val ? 'Activo' : 'Inactivo';
                if ($c === 'anio' && !$val) $val = '';
                $val = str_replace('"', '""', (string)$val);
                $row[] = '"' . $val . '"';
            }
            echo implode(',', $row) . "\n";
        }
        exit();
    }
    respond(array_values($safe));
}

if ($method === 'POST') {
    requireAuth();
    $body     = getBody();
    $username = sanitize($body['username'] ?? '');
    $password = $body['password'] ?? '';
    $role     = sanitize($body['role'] ?? 'viewer');
    if (!$username || !$password) respondError('username y password son requeridos');
    foreach (dbAll('users') as $u) { if ($u['username'] === $username) respondError("El usuario '$username' ya existe"); }

    $defaultPerms = ['noticias'=>'nada','autoridades'=>'nada','carreras'=>'nada','documentos'=>'nada',
                     'galeria'=>'nada','mensajes'=>'nada','config'=>'nada','usuarios'=>'nada','biblioteca'=>'nada','calendario'=>'nada'];
    if (isset($body['permissions'])) {
        $perms = $body['permissions'];
    } else {
        $perms = $defaultPerms;
        foreach (dbAll('roles') as $r) {
            if ($r['name'] === $role || $r['id'] === 'role_'.$role) {
                $perms = array_merge($defaultPerms, $r['default_permissions'] ?? []); break;
            }
        }
    }
    $user = ['id'=>'user_'.generateId(),'username'=>$username,'email'=>sanitize($body['email']??''),
             'password_hash'=>password_hash($password, PASSWORD_BCRYPT),'role'=>$role,'permissions'=>$perms,
             'enabled'=>true,'created_at'=>date('c'),'updated_at'=>date('c')];
    dbInsert('users', $user);
    unset($user['password_hash']); respond($user, 201);
}

if ($method === 'PUT') {
    requireAuth(); if (!$id) respondError('ID requerido');
    $user = dbGet('users', $id); if (!$user) respondError('Usuario no encontrado', 404);
    $body = getBody();
    if ($action === 'permissions' && isset($body['module']) && isset($body['permission'])) {
        $user['permissions'][$body['module']] = $body['permission'];
    } else {
        foreach (['email','nombre','carrera','telefono','role'] as $f) {
            if (isset($body[$f])) $user[$f] = sanitize($body[$f]);
        }
        if (isset($body['anio']))        $user['anio']        = (int)$body['anio'];
        if (isset($body['enabled']))     $user['enabled']     = (bool)$body['enabled'];
        if (isset($body['permissions'])) $user['permissions'] = $body['permissions'];
        if (!empty($body['password']))   $user['password_hash'] = password_hash($body['password'], PASSWORD_BCRYPT);
    }
    $user['updated_at'] = date('c');
    dbUpdate('users', $user);
    $safe = $user; unset($safe['password_hash']); respond($safe);
}

if ($method === 'DELETE') {
    requireAuth(); if (!$id) respondError('ID requerido');
    if ($id === 'user_admin') respondError('No se puede eliminar el usuario admin');
    dbDelete('users', $id); respond(['success' => true]);
}

respondError('Método no permitido', 405);
