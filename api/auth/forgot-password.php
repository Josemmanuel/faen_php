<?php
// api/auth/forgot-password.php
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db/database.php';
cors();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondError('Método no permitido', 405);
}

$body  = getBody();
$email = trim(strtolower($body['email'] ?? ''));

if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respondError('Email inválido', 400);
}

$genericResponse = ['message' => 'Si el email está registrado, recibirás un enlace para restablecer tu contraseña.'];

// ── Buscar usuario: primero SQLite, luego users.json ─────────────────────
$found = null;

try {
    $db   = getDB();
    $stmt = $db->query("SELECT data FROM users");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $u = json_decode($row['data'], true);
        if (strtolower($u['email'] ?? '') === $email && ($u['enabled'] ?? true)) {
            $found = $u;
            break;
        }
    }
} catch (Exception $e) {
    error_log('[FAEN] forgot-password SQLite error: ' . $e->getMessage());
}

// Fallback a users.json
if (!$found) {
    $users = readJson('users.json');
    foreach ($users as $u) {
        if (strtolower($u['email'] ?? '') === $email && ($u['enabled'] ?? true)) {
            $found = $u;
            break;
        }
    }
}

if (!$found) {
    error_log("[FAEN] forgot-password: email no encontrado: $email");
    respond($genericResponse);
}

// ── Generar token ─────────────────────────────────────────────────────────
$token     = bin2hex(random_bytes(32));
$expiresAt = time() + 3600;

$db = getDB();
$db->prepare("DELETE FROM password_reset_tokens WHERE user_id = ? OR email = ?")
   ->execute([$found['id'], $email]);
$db->prepare("INSERT INTO password_reset_tokens (user_id, email, token, expires_at) VALUES (?, ?, ?, ?)")
   ->execute([$found['id'], $email, $token, $expiresAt]);

// ── Construir URL ─────────────────────────────────────────────────────────
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$resetUrl = "$protocol://$host/reset-password.html?token=$token";
$name     = $found['username'] ?? 'Usuario';
$subject  = 'Restablecer contraseña - FAEN';
$bodyText = "Hola $name,\r\n\r\n"
          . "Recibimos una solicitud para restablecer tu contraseña en el sistema FAEN.\r\n\r\n"
          . "Hacé clic en el siguiente enlace para crear una nueva contraseña:\r\n"
          . "$resetUrl\r\n\r\n"
          . "Este enlace es válido por 1 hora.\r\n\r\n"
          . "Si no solicitaste este cambio, podés ignorar este correo.\r\n\r\n"
          . "-- FAEN | Facultad de Administración, Economía y Negocios";

// ── Intentar envío con PHPMailer + SMTP ───────────────────────────────────
$cfg  = readJson('config.json');
$smtp = $cfg['smtp'] ?? [];
$sent = false;

$phpmailerPath = __DIR__ . '/../vendor/phpmailer/';

if (
    !empty($smtp['enabled']) &&
    !empty($smtp['host']) &&
    !empty($smtp['username']) &&
    !empty($smtp['password']) &&
    file_exists($phpmailerPath . 'PHPMailer.php')
) {
    require_once $phpmailerPath . 'PHPMailer.php';
    require_once $phpmailerPath . 'SMTP.php';
    require_once $phpmailerPath . 'Exception.php';

    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = $smtp['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtp['username'];
        $mail->Password   = $smtp['password'];
        $mail->SMTPSecure = ((int)$smtp['port'] === 465)
                            ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                            : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int)($smtp['port'] ?? 587);
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom($smtp['from'] ?? $smtp['username'], $smtp['from_name'] ?? 'FAEN');
        $mail->addAddress($found['email'], $name);
        $mail->Subject = $subject;
        $mail->Body    = $bodyText;

        $mail->send();
        $sent = true;
        error_log("[FAEN] forgot-password [PHPMailer OK] user={$found['username']} email=$email");
    } catch (PHPMailer\PHPMailer\Exception $e) {
        error_log("[FAEN] forgot-password PHPMailer error: " . $e->getMessage());
    }
} else {
    if (!file_exists($phpmailerPath . 'PHPMailer.php')) {
        error_log("[FAEN] PHPMailer no encontrado en $phpmailerPath");
    }
}

// ── Fallback a mail() ─────────────────────────────────────────────────────
if (!$sent) {
    $headers  = "From: no-reply@$host\r\n";
    $headers .= "Reply-To: no-reply@$host\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $sent = @mail($found['email'], $subject, $bodyText, $headers);
    error_log("[FAEN] forgot-password [mail()] " . ($sent ? 'OK' : 'FAIL') . " user={$found['username']}");
}

if (!$sent) {
    error_log("[FAEN] RESET LINK (mail falló): $resetUrl");
}

respond($genericResponse);
