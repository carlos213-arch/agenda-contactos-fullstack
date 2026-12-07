<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

$usuarioAuth = autenticarUsuario($pdo);

$id        = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$nombre    = sanitizarTexto($_POST['nombre'] ?? '');
$apellido  = sanitizarTexto($_POST['apellido'] ?? '');
$telefono  = sanitizarTexto($_POST['telefono'] ?? '');
$emailRaw  = trim((string) ($_POST['email'] ?? ''));
$email     = sanitizarTexto($emailRaw);
$direccion = sanitizarTexto($_POST['direccion'] ?? '');
$notas     = sanitizarTexto($_POST['notas'] ?? '');

if (!$id || $id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'El id del contacto es obligatorio y debe ser válido.']);
    exit;
}

if ($nombre === '' || $telefono === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Los campos nombre y teléfono son obligatorios.']);
    exit;
}

if (strlen($nombre) > 100 || strlen($apellido) > 100) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'El nombre y apellido no deben superar los 100 caracteres.']);
    exit;
}

if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $telefono)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'El teléfono debe tener entre 7 y 20 caracteres numéricos válidos.']);
    exit;
}

if ($emailRaw !== '' && !filter_var($emailRaw, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'El correo electrónico no tiene un formato válido.']);
    exit;
}

try {
    // Verificar que el contacto exista y pertenezca al usuario autenticado
    $stmtCheck = $pdo->prepare(
        "SELECT id, foto FROM contactos WHERE id = :id AND usuario_id = :usuario_id LIMIT 1"
    );
    $stmtCheck->execute([
        ':id'         => $id,
        ':usuario_id' => $usuarioAuth['id']
    ]);
    $contactoActual = $stmtCheck->fetch();

    if (!$contactoActual) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Contacto no encontrado o no tienes permiso para editarlo.'
        ]);
        exit;
    }

    $urlFoto = $contactoActual['foto'];

    // Si se envía una nueva foto, se valida y reemplaza la anterior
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
            echo json_encode(['success' => false, 'message' => 'Formato de imagen no permitido. Usa JPG, PNG o WEBP.']);
            exit;
        }

        $carpetaDestino = __DIR__ . '/../uploads/contactos/';
        if (!is_dir($carpetaDestino)) {
            mkdir($carpetaDestino, 0755, true);
        }

        $nombreArchivo = uniqid('cnt_', true) . '.' . $mimesPermitidos[$mime];
        $rutaCompleta = $carpetaDestino . $nombreArchivo;

        if (!move_uploaded_file($_FILES['foto']['tmp_name'], $rutaCompleta)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'No se pudo guardar la nueva imagen en el servidor.']);
            exit;
        }

        if (!empty($contactoActual['foto'])) {
            $archivoAnterior = $carpetaDestino . basename($contactoActual['foto']);
            if (is_file($archivoAnterior)) {
                @unlink($archivoAnterior);
            }
        }

        $urlFoto = obtenerUrlBaseApi() . '/uploads/contactos/' . $nombreArchivo;
    }

    $stmt = $pdo->prepare(
        "UPDATE contactos
         SET nombre = :nombre,
             apellido = :apellido,
             telefono = :telefono,
             email = :email,
             direccion = :direccion,
             notas = :notas,
             foto = :foto
         WHERE id = :id AND usuario_id = :usuario_id"
    );
    $stmt->execute([
        ':nombre'     => $nombre,
        ':apellido'   => $apellido !== '' ? $apellido : null,
        ':telefono'   => $telefono,
        ':email'      => $email !== '' ? $email : null,
        ':direccion'  => $direccion !== '' ? $direccion : null,
        ':notas'      => $notas !== '' ? $notas : null,
        ':foto'       => $urlFoto,
        ':id'         => $id,
        ':usuario_id' => $usuarioAuth['id']
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Contacto actualizado correctamente.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno al actualizar el contacto.']);
}