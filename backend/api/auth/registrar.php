<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

$nombreUsuario = sanitizarTexto($_POST['nombre_de_usuario'] ?? '');
$password = trim((string) ($_POST['password'] ?? ''));

if ($nombreUsuario === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'El nombre de usuario y la contraseña son obligatorios.']);
    exit;
}

if (strlen($nombreUsuario) < 3 || strlen($nombreUsuario) > 50) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'El nombre de usuario debe tener entre 3 y 50 caracteres.']);
    exit;
}

if (strlen($password) < 4) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'La contraseña debe tener al menos 4 caracteres.']);
    exit;
}

try {
    // Verificar si el nombre de usuario ya existe
    $stmtCheck = $pdo->prepare("SELECT id FROM usuarios WHERE nombre_de_usuario = :usuario LIMIT 1");
    $stmtCheck->execute([':usuario' => $nombreUsuario]);
    if ($stmtCheck->fetch()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'El nombre de usuario ya está registrado.']);
        exit;
    }

    // Procesar foto de perfil (opcional)
    $urlFoto = '';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Error al subir la imagen de perfil.']);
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
            echo json_encode(['success' => false, 'message' => 'Formato de imagen no válido. Solo se permiten JPG, PNG y WEBP.']);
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

        $urlFoto = obtenerUrlBaseApi() . '/uploads/usuarios/' . $nombreArchivo;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare(
        "INSERT INTO usuarios (nombre_de_usuario, password, foto)
         VALUES (:usuario, :password, :foto)"
    );
    $stmt->execute([
        ':usuario'  => $nombreUsuario,
        ':password' => $passwordHash,
        ':foto'     => $urlFoto !== '' ? $urlFoto : null
    ]);

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Usuario registrado correctamente.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno al registrar el usuario.']);
}