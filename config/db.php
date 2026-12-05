<?php
require_once __DIR__ . '/config.php';

function getDBConnection(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s", DB_HOST, DB_PORT, DB_NAME);
        if (!in_array(DB_HOST, ['127.0.0.1', 'localhost'], true)) {
            $dsn .= ';sslmode=require';
        }
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'error' => 'Database connection failed. Check PostgreSQL settings in config/config.php.',
                'details' => $e->getMessage()
            ]);
            exit;
        }
    }
    return $pdo;
}