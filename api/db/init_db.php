<?php
// api/db/init_db.php
// Ejecutar una sola vez para crear las tablas en faen.db
// Llamar desde CLI: php api/db/init_db.php
// O desde el navegador (solo admin): /api/db/init_db.php

define('DB_PATH', __DIR__ . '/../../data/faen.db');

try {
    $pdo = new PDO('sqlite:' . DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pdo->exec("PRAGMA journal_mode=WAL;");

    // ── Tabla: tokens de reset de contraseña ──────────────────────────────
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS password_reset_tokens (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id    TEXT    NOT NULL,
            email      TEXT    NOT NULL,
            token      TEXT    NOT NULL UNIQUE,
            expires_at INTEGER NOT NULL,
            used       INTEGER NOT NULL DEFAULT 0,
            created_at INTEGER NOT NULL DEFAULT (strftime('%s','now'))
        )
    ");

    // ── Tabla: log de intentos de login ───────────────────────────────────
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS login_logs (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            username   TEXT,
            ip_address TEXT,
            user_agent TEXT,
            success    INTEGER NOT NULL DEFAULT 0,
            created_at INTEGER NOT NULL DEFAULT (strftime('%s','now'))
        )
    ");

    // Índices para consultas rápidas
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_reset_token  ON password_reset_tokens(token)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_reset_email  ON password_reset_tokens(email)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_log_username ON login_logs(username)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_log_created  ON login_logs(created_at)");

    echo json_encode(['ok' => true, 'message' => 'Base de datos inicializada correctamente']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
