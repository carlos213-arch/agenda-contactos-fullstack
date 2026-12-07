<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

$usuarioAuth = autenticarUsuario($pdo);

try {
    $stmt = $pdo->prepare(
        "SELECT id, nombre_de_usuario, foto, fecha_registro
         FROM usuarios
         WHERE id = :id
         LIMIT 1"
    );
    $stmt->execute([':id' => $usuarioAuth['id']]);
    $perfil = $stmt->fetch();

    if (!$perfil) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Usuario no encontrado.']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'id'                => (int) $perfil['id'],
            'nombre_de_usuario' => $perfil['nombre_de_usuario'],
            'foto'              => $perfil['foto'] ?? '',
            'fecha_registro'    => $perfil['fecha_registro']
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno al consultar el perfil.']);
}