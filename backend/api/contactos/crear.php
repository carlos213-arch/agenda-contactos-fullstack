<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

$usuarioAuth = autenticarUsuario($pdo);

$nombre    = sanitizarTexto($_POST['nombre'] ?? '');
$apellido  = sanitizarTexto($_POST['apellido'] ?? '');
$telefono  = sanitizarTexto($_POST['telefono'] ?? '');
$emailRaw  = trim((string) ($_POST['email'] ?? ''));
$email     = sanitizarTexto($emailRaw);
$direccion = sanitizarTexto($_POST['direccion'] ?? '');
$notas     = sanitizarTexto($_POST['notas'] ?? '');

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

// La foto es obligatoria al crear contacto
if (!isset($_FILES['foto']) || $_FILES['foto']['error'] === UPLOAD_ERR_NO_FILE) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'La fotografía del contacto es obligatoria.']);
    exit;
}

if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Error al subir la fotografía del contacto.']);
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
    echo json_encode(['success' => false, 'message' => 'No se pudo guardar la imagen en el servidor.']);
    exit;
}

$urlFoto = obtenerUrlBaseApi() . '/uploads/contactos/' . $nombreArchivo;

try {
    $stmt = $pdo->prepare(
        "INSERT INTO contactos (usuario_id, nombre, apellido, telefono, email, direccion, notas, foto)
         VALUES (:usuario_id, :nombre, :apellido, :telefono, :email, :direccion, :notas, :foto)"
    );
    $stmt->execute([
        ':usuario_id' => $usuarioAuth['id'],
        ':nombre'     => $nombre,
        ':apellido'   => $apellido !== '' ? $apellido : null,
        ':telefono'   => $telefono,
        ':email'      => $email !== '' ? $email : null,
        ':direccion'  => $direccion !== '' ? $direccion : null,
        ':notas'      => $notas !== '' ? $notas : null,
        ':foto'       => $urlFoto
    ]);

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Contacto creado correctamente.',
        'id'      => (int) $pdo->lastInsertId()
    ]);
} catch (PDOException $e) {
    if (is_file($rutaCompleta)) {
        @unlink($rutaCompleta);
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno al guardar el contacto.']);
}