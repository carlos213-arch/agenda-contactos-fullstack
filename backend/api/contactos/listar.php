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
        "SELECT id, nombre, apellido, telefono, email, direccion, notas, foto
         FROM contactos
         WHERE usuario_id = :usuario_id
         ORDER BY id DESC"
    );
    $stmt->execute([':usuario_id' => $usuarioAuth['id']]);
    $contactos = $stmt->fetchAll();

    foreach ($contactos as &$contacto) {
        $contacto['id'] = (int) $contacto['id'];
        $contacto['apellido'] = $contacto['apellido'] ?? '';
        $contacto['email'] = $contacto['email'] ?? '';
        $contacto['direccion'] = $contacto['direccion'] ?? '';
        $contacto['notas'] = $contacto['notas'] ?? '';
        $contacto['foto'] = $contacto['foto'] ?? '';
    }
    unset($contacto);

    echo json_encode([
        'success' => true,
        'data' => $contactos
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno al listar los contactos.']);
}