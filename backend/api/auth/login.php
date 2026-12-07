<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Cuerpo JSON inválido.']);
    exit;
}

$nombreUsuario = sanitizarTexto($input['nombre_de_usuario'] ?? '');
$password = (string) ($input['password'] ?? '');

if ($nombreUsuario === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Debe ingresar usuario y contraseña.']);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "SELECT id, nombre_de_usuario, password, foto
         FROM usuarios
         WHERE nombre_de_usuario = :usuario
         LIMIT 1"
    );
    $stmt->execute([':usuario' => $nombreUsuario]);
    $usuario = $stmt->fetch();

    if (!$usuario || !password_verify($password, $usuario['password'])) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Usuario o clave incorrectos.'
        ]);
        exit;
    }

    // Generar token propietario y guardarlo con 24 horas de expiración usando la hora de MySQL
    $token = bin2hex(random_bytes(32));

    $stmtUpdate = $pdo->prepare(
        "UPDATE usuarios
         SET token = :token, token_expiracion = DATE_ADD(NOW(), INTERVAL 24 HOUR)
         WHERE id = :id"
    );
    $stmtUpdate->execute([
        ':token' => $token,
        ':id'    => $usuario['id']
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Inicio de sesión exitoso',
        'token'   => $token,
        'usuario' => [
            'id'                => (int) $usuario['id'],
            'nombre_de_usuario' => $usuario['nombre_de_usuario'],
            'foto'              => $usuario['foto'] ?? ''
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno al iniciar sesión.']);
}