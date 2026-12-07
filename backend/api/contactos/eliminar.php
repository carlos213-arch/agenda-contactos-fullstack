<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

$usuarioAuth = autenticarUsuario($pdo);

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Cuerpo JSON inválido.']);
    exit;
}

$id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'El id del contacto es obligatorio y debe ser válido.']);
    exit;
}

try {
    // Verificar pertenencia del contacto antes de eliminar
    $stmtCheck = $pdo->prepare(
        "SELECT id, foto FROM contactos WHERE id = :id AND usuario_id = :usuario_id LIMIT 1"
    );
    $stmtCheck->execute([
        ':id'         => $id,
        ':usuario_id' => $usuarioAuth['id']
    ]);
    $contacto = $stmtCheck->fetch();

    if (!$contacto) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Contacto no encontrado o no tienes permiso para eliminarlo.'
        ]);
        exit;
    }

    $stmtDelete = $pdo->prepare(
        "DELETE FROM contactos WHERE id = :id AND usuario_id = :usuario_id"
    );
    $stmtDelete->execute([
        ':id'         => $id,
        ':usuario_id' => $usuarioAuth['id']
    ]);

    if (!empty($contacto['foto'])) {
        $archivoFoto = __DIR__ . '/../uploads/contactos/' . basename($contacto['foto']);
        if (is_file($archivoFoto)) {
            @unlink($archivoFoto);
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Contacto eliminado correctamente.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno al eliminar el contacto.']);
}