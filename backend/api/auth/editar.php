<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

$usuarioAuth = autenticarUsuario($pdo);

$nombreUsuario = sanitizarTexto($_POST['nombre_de_usuario'] ?? '');
$password = trim((string) ($_POST['password'] ?? ''));

if ($nombreUsuario === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'El nombre de usuario es obligatorio.']);
    exit;
}

if (strlen($nombreUsuario) < 3 || strlen($nombreUsuario) > 50) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'El nombre de usuario debe tener entre 3 y 50 caracteres.']);
    exit;
}

if ($password !== '' && strlen($password) < 4) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'La nueva contraseña debe tener al menos 4 caracteres.']);
    exit;
}

try {
    // Verificar que el nuevo nombre de usuario no lo use otra cuenta
    $stmtCheck = $pdo->prepare(
        "SELECT id FROM usuarios WHERE nombre_de_usuario = :usuario AND id != :id LIMIT 1"
    );
    $stmtCheck->execute([
        ':usuario' => $nombreUsuario,
        ':id'      => $usuarioAuth['id']
    ]);
    if ($stmtCheck->fetch()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Ese nombre de usuario ya está en uso.']);
        exit;
    }

    $urlFoto = $usuarioAuth['foto'] ?? '';

    // Procesar nueva foto si se envió
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Error al subir la nueva imagen.']);
            exit;
        }

        if ($_FILES['foto']['size'] > 5 * 1024 * 1024) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'La imagen no debe superar los 5 MB.']);
            exit;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($_FILES['foto']['tmp_name']);
        $mimesPermitidos = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($mimesPermitidos[$mime])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Formato no válido. Solo JPG, PNG y WEBP.']);
            exit;
        }

        $carpetaDestino = __DIR__ . '/../uploads/usuarios/';
        if (!is_dir($carpetaDestino)) {
            mkdir($carpetaDestino, 0755, true);
        }

        $nombreArchivo = uniqid('usr_', true) . '.' . $mimesPermitidos[$mime];
        $rutaCompleta = $carpetaDestino . $nombreArchivo;

        if (!move_uploaded_file($_FILES['foto']['tmp_name'], $rutaCompleta)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'No se pudo guardar la imagen en el servidor.']);
            exit;
        }

        // Eliminar foto anterior si existía en este servidor
        if ($urlFoto !== '') {
            $archivoAnterior = $carpetaDestino . basename($urlFoto);
            if (is_file($archivoAnterior)) {
                @unlink($archivoAnterior);
            }
        }

        $urlFoto = obtenerUrlBaseApi() . '/uploads/usuarios/' . $nombreArchivo;
    }

    if ($password !== '') {
        $stmt = $pdo->prepare(
            "UPDATE usuarios
             SET nombre_de_usuario = :usuario, password = :password, foto = :foto
             WHERE id = :id"
        );
        $stmt->execute([
            ':usuario'  => $nombreUsuario,
            ':password' => password_hash($password, PASSWORD_DEFAULT),
            ':foto'     => $urlFoto !== '' ? $urlFoto : null,
            ':id'       => $usuarioAuth['id']
        ]);
    } else {
        $stmt = $pdo->prepare(
            "UPDATE usuarios
             SET nombre_de_usuario = :usuario, foto = :foto
             WHERE id = :id"
        );
        $stmt->execute([
            ':usuario' => $nombreUsuario,
            ':foto'    => $urlFoto !== '' ? $urlFoto : null,
            ':id'      => $usuarioAuth['id']
        ]);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Perfil actualizado correctamente.',
        'data' => [
            'id'                => (int) $usuarioAuth['id'],
            'nombre_de_usuario' => $nombreUsuario,
            'foto'              => $urlFoto
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno al actualizar el perfil.']);
}