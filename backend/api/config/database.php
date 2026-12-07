<?php
// Ocultar errores internos de PHP/SQL al cliente
ini_set('display_errors', '0');
error_reporting(E_ALL);

$DB_HOST = 'localhost';
$DB_NAME = 'agenda_contactos';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error al conectar con la base de datos.'
    ]);
    exit;
}

/**
 * Devuelve la URL pública base hasta /api automáticamente.
 */
function obtenerUrlBaseApi(): string
{
    $esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    $protocolo = $esHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $rutaApi = dirname(dirname($_SERVER['SCRIPT_NAME']));
    $rutaApi = rtrim(str_replace('\\', '/', $rutaApi), '/');

    return $protocolo . '://' . $host . $rutaApi;
}

/**
 * Sanitiza texto para prevenir inyección XSS.
 */
function sanitizarTexto(?string $texto): string
{
    return htmlspecialchars(trim((string) $texto), ENT_QUOTES, 'UTF-8');
}