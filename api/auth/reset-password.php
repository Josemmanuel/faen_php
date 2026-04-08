<?php
// api/auth/reset-password.php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db/database.php';
cors();

$method = $_SERVER['REQUEST_METHOD'];

// ── GET: validar token ────────────────────────────────────────────────────
if ($method === 'GET') {
    $token = trim($_GET['token'] ?? '');
    if (!$token) respondError('Token requerido', 400);

    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM password_reset_tokens WHERE token = ? AND used = 0 AND expires_at > ?");
    $stmt->execute([$token, time()]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$data) respondError('El enlace es inválido o ya expiró. Solicitá uno nuevo.', 410);

    respond(['valid' => true, 'email' => $data['email']]);
}

// ── POST: cambiar contraseña ──────────────────────────────────────────────
if ($method === 'POST') {
    $body     = getBody();
    $token    = trim($body['token']    ?? '');
    $password = trim($body['password'] ?? '');

    if (!$token || !$password) respondError('Token y contraseña son requeridos', 400);
    if (strlen($password) < 8)  respondError('La contraseña debe tener al menos 8 caracteres', 400);

    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM password_reset_tokens WHERE token = ? AND used = 0 AND expires_at > ?");
    $stmt->execute([$token, time()]);
    $resetData = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$resetData) respondError('El enlace es inválido o ya expiró.', 410);

    $newHash = password_hash($password, PASSWORD_BCRYPT);
    $updated = false;

    // 1. Intentar actualizar en SQLite
    try {
        $db2  = getDB();
        $rows = $db2->query("SELECT id, data FROM users")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $u = json_decode($row['data'], true);
            if ($u['id'] === $resetData['user_id']) {
                $u['password_hash'] = $newHash;
                $u['updated_at']    = date('c');
                $db2->prepare("UPDATE users SET data = ? WHERE id = ?")
                    ->execute([json_encode($u, JSON_UNESCAPED_UNICODE), $row['id']]);
                $updated = true;
                break;
            }
        }
    } catch (Exception $e) {
        error_log('[FAEN] reset-password SQLite error: ' . $e->getMessage());
    }

    // 2. Fallback: actualizar en users.json
    if (!$updated) {
        $users = readJson('users.json');
        foreach ($users as &$u) {
            if ($u['id'] === $resetData['user_id']) {
                $u['password_hash'] = $newHash;
                $u['updated_at']    = date('c');
                $updated = true;
                break;
            }
        }
        unset($u);
        if ($updated) writeJson('users.json', $users);
    }

    if (!$updated) respondError('Usuario no encontrado', 404);

    // Marcar token como usado
    $db->prepare("UPDATE password_reset_tokens SET used = 1 WHERE token = ?")
       ->execute([$token]);

    error_log("[FAEN] reset-password OK: user_id={$resetData['user_id']} email={$resetData['email']}");

    respond(['message' => 'Contraseña actualizada correctamente. Ya podés iniciar sesión.']);
}

respondError('Método no permitido', 405);
