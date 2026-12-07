<?php
require_once __DIR__ . '/database.php';

/**
 * Extrae el token Bearer del header Authorization.
 */
function obtenerTokenBearer(): ?string
{
    $header = '';

    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        $header = $_SERVER['HTTP_AUTHORIZATION'];
    } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $header = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    } elseif (function_exists('getallheaders')) {
        $headers = getallheaders();
        foreach ($headers as $clave => $valor) {
            if (strtolower($clave) === 'authorization') {
                $header = $valor;
                break;
            }
        }
    }

    if (preg_match('/Bearer\s+([a-fA-F0-9]{32,128})/i', trim($header), $matches)) {
        return $matches[1];
    }

    return null;
}

/**
 * Valida que el token exista en BD y no haya expirado.
 * Devuelve los datos del usuario autenticado o responde 401.
 */
function autenticarUsuario(PDO $pdo): array
{
    $token = obtenerTokenBearer();

    if (!$token) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Token de autenticación no proporcionado o formato inválido.'
        ]);
        exit;
    }

    try {
        $stmt = $pdo->prepare(
            "SELECT id, nombre_de_usuario, foto, token_expiracion
             FROM usuarios
             WHERE token = :token AND token_expiracion > NOW()
             LIMIT 1"
        );
        $stmt->execute([':token' => $token]);
        $usuario = $stmt->fetch();

        if (!$usuario) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Token inválido o expirado. Inicia sesión nuevamente.'
            ]);
            exit;
        }

        return $usuario;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error interno al validar la sesión.'
        ]);
        exit;
    }
}