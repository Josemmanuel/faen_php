<?php
// api/auth/login-logs.php
// GET /api/auth/login-logs  → lista los últimos logs (solo admin)

require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../db/database.php';
cors();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    respondError('Método no permitido', 405);
}

requireAuth(); // Solo usuarios autenticados

$limit  = min((int)($_GET['limit']  ?? 50), 200);
$offset = max((int)($_GET['offset'] ?? 0), 0);

$db   = getDB();
$stmt = $db->prepare("
    SELECT id, username, ip_address, user_agent, success,
           datetime(created_at, 'unixepoch', 'localtime') AS fecha
    FROM login_logs
    ORDER BY created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute([$limit, $offset]);
$logs = $stmt->fetchAll();

$total = $db->query("SELECT COUNT(*) FROM login_logs")->fetchColumn();

respond([
    'logs'   => $logs,
    'total'  => (int)$total,
    'limit'  => $limit,
    'offset' => $offset,
]);
