<?php
// Registro, login, logout, comprobar sesión y recuperar contraseña

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/conexion.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? '';

// Las acciones que cambian datos solo se aceptan por POST
$accionesPost = ['register', 'login', 'logout', 'request_reset', 'reset_password'];
if (in_array($action, $accionesPost, true) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJSON(['success' => false, 'error' => 'Método no permitido'], 405);
}

const PASSWORD_MIN = 6;

switch ($action) {
    case 'register':
        $data     = leerJSON();
        $username = trim($data['username'] ?? '');
        $email    = trim($data['email'] ?? '');
        $password = (string) ($data['password'] ?? '');

        // Nombre de usuario: 3-30 caracteres, letras, números, punto, guion y guion bajo
        if (!preg_match('/^[\p{L}0-9_.-]{3,30}$/u', $username)) {
            responderJSON(['success' => false, 'error' => 'El usuario debe tener entre 3 y 30 caracteres (letras, números, punto, guion o guion bajo)']);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            responderJSON(['success' => false, 'error' => 'El email no es válido']);
        }
        if (strlen($password) < PASSWORD_MIN) {
            responderJSON(['success' => false, 'error' => 'La contraseña debe tener al menos ' . PASSWORD_MIN . ' caracteres']);
        }

        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE email = ? OR nombre_usuario = ?");
        $stmt->bind_param("ss", $email, $username);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            responderJSON(['success' => false, 'error' => 'El email o usuario ya existe']);
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO usuarios (nombre_usuario, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $email, $passwordHash);

        try {
            $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            responderJSON(['success' => false, 'error' => errorInterno($e, 'Error al registrar')]);
        }

        $id = $conn->insert_id;
        session_regenerate_id(true);
        $_SESSION['usuario_id']     = $id;
        $_SESSION['usuario_nombre'] = $username;
        responderJSON(['success' => true, 'usuario' => ['id' => $id, 'nombre_usuario' => $username, 'email' => $email]]);

    case 'login':
        $data     = leerJSON();
        $email    = trim($data['email'] ?? '');
        $password = (string) ($data['password'] ?? '');

        // Freno sencillo contra ataques de fuerza bruta (por sesión)
        $intentos = $_SESSION['intentos_login'] ?? ['num' => 0, 'desde' => time()];
        if (time() - $intentos['desde'] > 900) {
            $intentos = ['num' => 0, 'desde' => time()];
        }
        if ($intentos['num'] >= 10) {
            responderJSON(['success' => false, 'error' => 'Demasiados intentos. Espera unos minutos y vuelve a probar']);
        }

        $stmt = $conn->prepare("SELECT id, nombre_usuario, email, password FROM usuarios WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $usuario = $stmt->get_result()->fetch_assoc();

        if ($usuario && password_verify($password, $usuario['password'])) {
            session_regenerate_id(true);   // evita el robo de sesión (session fixation)
            unset($_SESSION['intentos_login']);
            $_SESSION['usuario_id']     = (int) $usuario['id'];
            $_SESSION['usuario_nombre'] = $usuario['nombre_usuario'];

            $stmt = $conn->prepare("UPDATE usuarios SET ultima_conexion = NOW() WHERE id = ?");
            $stmt->bind_param("i", $usuario['id']);
            try { $stmt->execute(); } catch (mysqli_sql_exception $e) { /* columna opcional */ }

            responderJSON(['success' => true, 'usuario' => ['id' => (int) $usuario['id'], 'nombre_usuario' => $usuario['nombre_usuario'], 'email' => $usuario['email']]]);
        }

        $intentos['num']++;
        $_SESSION['intentos_login'] = $intentos;
        responderJSON(['success' => false, 'error' => 'Credenciales incorrectas']);

    case 'logout':
        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        session_destroy();
        responderJSON(['success' => true]);

    case 'check':
        if (estaLogueado()) {
            responderJSON(['logueado' => true, 'usuario' => ['id' => usuarioActual(), 'nombre_usuario' => $_SESSION['usuario_nombre'] ?? '']]);
        }
        responderJSON(['logueado' => false]);

    case 'request_reset':
        $data  = leerJSON();
        $email = trim($data['email'] ?? '');

        // Mismo mensaje exista o no el email (así no se puede averiguar quién está registrado)
        $mensajeGenerico = 'Si el email está registrado, recibirás un enlace para cambiar la contraseña';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            responderJSON(['success' => false, 'error' => 'El email no es válido']);
        }

        $stmt = $conn->prepare("SELECT id, nombre_usuario FROM usuarios WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user) {
            responderJSON(['success' => true, 'message' => $mensajeGenerico]);
        }

        $token  = bin2hex(random_bytes(32));
        $expira = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $update = $conn->prepare("UPDATE usuarios SET reset_token = ?, token_expira = ? WHERE id = ?");
        $update->bind_param("ssi", $token, $expira, $user['id']);
        $update->execute();

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = MAIL_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = MAIL_USER;
            $mail->Password   = MAIL_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = MAIL_PORT;
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
            $mail->addAddress($email, $user['nombre_usuario']);

            $url    = APP_URL . '/html/reset_password.html?token=' . $token;
            $nombre = htmlspecialchars($user['nombre_usuario'], ENT_QUOTES, 'UTF-8');

            $mail->isHTML(true);
            $mail->Subject = 'Recuperar contraseña - MOVIES DB';
            $mail->Body = "
                <div style='font-family: Arial; padding: 20px; border: 1px solid #eee;'>
                    <h2>Hola, {$nombre}</h2>
                    <p>Recibimos una solicitud para restablecer tu contraseña en MOVIES DB.</p>
                    <p>Haz clic en el siguiente enlace para continuar:</p>
                    <p><a href='{$url}' style='background:#0078d7; color:white; padding:10px; text-decoration:none; border-radius:5px;'>Restablecer contraseña</a></p>
                    <br>
                    <p style='color: #777; font-size: 0.8em;'>Este enlace caduca en 1 hora. Si no lo has pedido tú, ignora este correo.</p>
                </div>";
            $mail->AltBody = "Hola {$user['nombre_usuario']}, para cambiar tu contraseña entra en: {$url} (caduca en 1 hora)";

            $mail->send();
            responderJSON(['success' => true, 'message' => $mensajeGenerico]);
        } catch (Exception $e) {
            error_log('[MOVIES DB] Error enviando correo: ' . $mail->ErrorInfo);
            responderJSON(['success' => false, 'error' => 'No se pudo enviar el correo. Inténtalo más tarde']);
        }

    case 'reset_password':
        $data     = leerJSON();
        $token    = (string) ($data['token'] ?? '');
        $password = (string) ($data['password'] ?? '');

        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            responderJSON(['success' => false, 'error' => 'El token es inválido o ha expirado']);
        }
        if (strlen($password) < PASSWORD_MIN) {
            responderJSON(['success' => false, 'error' => 'La contraseña debe tener al menos ' . PASSWORD_MIN . ' caracteres']);
        }

        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE reset_token = ? AND token_expira > NOW()");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user) {
            responderJSON(['success' => false, 'error' => 'El token es inválido o ha expirado']);
        }

        $newPassword = password_hash($password, PASSWORD_DEFAULT);
        $update = $conn->prepare("UPDATE usuarios SET password = ?, reset_token = NULL, token_expira = NULL WHERE id = ?");
        $update->bind_param("si", $newPassword, $user['id']);
        $update->execute();
        responderJSON(['success' => true, 'message' => 'Contraseña actualizada correctamente']);

    default:
        responderJSON(['success' => false, 'error' => 'Acción no válida'], 400);
}
