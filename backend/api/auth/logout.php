<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

$usuarioAuth = autenticarUsuario($pdo);

try {
    $stmt = $pdo->prepare(
        "UPDATE usuarios
         SET token = NULL, token_expiracion = NULL
         WHERE id = :id"
    );
    $stmt->execute([':id' => $usuarioAuth['id']]);

    echo json_encode([
        'success' => true,
        'message' => 'Sesión cerrada correctamente.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno al cerrar la sesión.']);
}