<?php
// 1. Cargar PHPMailer y Autoload de Composer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/config.php';

// Iniciar sesión y configurar errores
error_reporting(0);
ini_set('display_errors', 0);
session_start();

// Cabeceras CORS
if (isset($_SERVER['HTTP_ORIGIN'])) {
    header("Access-Control-Allow-Origin: {$_SERVER['HTTP_ORIGIN']}");
    header('Access-Control-Allow-Credentials: true');
}
header('Content-Type: application/json');

require_once 'conexion.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'register':
        $data = json_decode(file_get_contents('php://input'), true);
        $username = trim($data['username']);
        $email = trim($data['email']);
        $password = $data['password'];

        if (strlen($password) < 6) {
            echo json_encode(['success' => false, 'error' => 'La contraseña debe tener al menos 6 caracteres']);
            exit;
        }

        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE email = ? OR nombre_usuario = ?");
        $stmt->bind_param("ss", $email, $username);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            echo json_encode(['success' => false, 'error' => 'El email o usuario ya existe']);
            exit;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO usuarios (nombre_usuario, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $email, $passwordHash);

        if ($stmt->execute()) {
            $id = $conn->insert_id;
            $_SESSION['usuario_id'] = $id;
            $_SESSION['usuario_nombre'] = $username;
            echo json_encode(['success' => true, 'usuario' => ['id' => $id, 'nombre_usuario' => $username, 'email' => $email]]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Error al registrar']);
        }
        break;

    case 'login':
        $data = json_decode(file_get_contents('php://input'), true);
        $email = trim($data['email']);
        $password = $data['password'];

        $stmt = $conn->prepare("SELECT * FROM usuarios WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $usuario = $stmt->get_result()->fetch_assoc();

        if ($usuario && password_verify($password, $usuario['password'])) {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nombre'] = $usuario['nombre_usuario'];
            echo json_encode(['success' => true, 'usuario' => ['id' => $usuario['id'], 'nombre_usuario' => $usuario['nombre_usuario'], 'email' => $usuario['email']]]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Credenciales incorrectas']);
        }
        break;

    case 'logout':
        $_SESSION = array();
        session_destroy();
        setcookie(session_name(), '', time() - 3600, '/');
        echo json_encode(['success' => true]);
        break;

    case 'check':
        if (isset($_SESSION['usuario_id'])) {
            echo json_encode(['logueado' => true, 'usuario' => ['id' => $_SESSION['usuario_id'], 'nombre_usuario' => $_SESSION['usuario_nombre']]]);
        } else {
            echo json_encode(['logueado' => false]);
        }
        break;

    case 'request_reset':
        $data = json_decode(file_get_contents('php://input'), true);
        $email = trim($data['email']);

        $stmt = $conn->prepare("SELECT id, nombre_usuario FROM usuarios WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $expira = date("Y-m-d H:i:s", strtotime('+1 hour'));

            $update = $conn->prepare("UPDATE usuarios SET reset_token = ?, token_expira = ? WHERE email = ?");
            $update->bind_param("sss", $token, $expira, $email);
            $update->execute();

            $mail = new PHPMailer(true);
            try {
                // --- CONFIGURACIÓN BREVO ---
                $mail->isSMTP();
                $mail->Host = MAIL_HOST;
                $mail->SMTPAuth = true;
                $mail->Username = MAIL_USER;
                $mail->Password = MAIL_PASSWORD;
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = MAIL_PORT;

                
                $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
                $mail->addAddress($email, $user['nombre_usuario']);

                // Contenido del Email
                $url = APP_URL . "/html/reset_password.html?token=$token";
                $mail->isHTML(true);
                $mail->Subject = 'Recuperar Contrasena - LetterBox';
                $mail->Body = "
                    <div style='font-family: Arial; padding: 20px; border: 1px solid #eee;'>
                        <h2>Hola, {$user['nombre_usuario']}</h2>
                        <p>Recibimos una solicitud para restablecer tu contraseña en LetterBox.</p>
                        <p>Haz clic en el siguiente enlace para continuar:</p>
                        <p><a href='$url' style='background:#0078d7; color:white; padding:10px; text-decoration:none; border-radius:5px;'>Restablecer Contraseña</a></p>
                        <br>
                        <p style='color: #777; font-size: 0.8em;'>Este enlace caduca en 1 hora.</p>
                    </div>";

                $mail->send();
                echo json_encode(['success' => true, 'message' => 'Enlace de recuperación enviado al email']);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => "No se pudo enviar el correo: {$mail->ErrorInfo}"]);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'El email no existe']);
        }
        break;

    case 'reset_password':
        $data = json_decode(file_get_contents('php://input'), true);
        $token = $data['token'];
        $newPassword = password_hash($data['password'], PASSWORD_DEFAULT);

        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE reset_token = ? AND token_expira > NOW()");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user) {
            $update = $conn->prepare("UPDATE usuarios SET password = ?, reset_token = NULL, token_expira = NULL WHERE id = ?");
            $update->bind_param("si", $newPassword, $user['id']);
            $update->execute();
            echo json_encode(['success' => true, 'message' => 'Contraseña actualizada correctamente']);
        } else {
            echo json_encode(['success' => false, 'error' => 'El token es inválido o ha expirado']);
        }
        break;

    default:
        echo json_encode(['error' => 'Acción no válida']);
        break;
}