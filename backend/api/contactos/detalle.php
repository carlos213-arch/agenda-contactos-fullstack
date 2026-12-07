<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

$usuarioAuth = autenticarUsuario($pdo);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'El parámetro id es obligatorio y debe ser válido.']);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "SELECT id, nombre, apellido, telefono, email, direccion, notas, foto
         FROM contactos
         WHERE id = :id AND usuario_id = :usuario_id
         LIMIT 1"
    );
    $stmt->execute([
        ':id'         => $id,
        ':usuario_id' => $usuarioAuth['id']
    ]);
    $contacto = $stmt->fetch();

    if (!$contacto) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Contacto no encontrado o no tienes permiso para verlo.'
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'id'        => (int) $contacto['id'],
            'nombre'    => $contacto['nombre'],
            'apellido'  => $contacto['apellido'] ?? '',
            'telefono'  => $contacto['telefono'],
            'email'     => $contacto['email'] ?? '',
            'direccion' => $contacto['direccion'] ?? '',
            'notas'     => $contacto['notas'] ?? '',
            'foto'      => $contacto['foto'] ?? ''
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno al consultar el contacto.']);
}