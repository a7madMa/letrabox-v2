<?php
// ============================================
// CONFIGURACIÓN DE CORREO PARA CONTACTO
// ============================================

require_once __DIR__ . '/seguridad.php';

comprobarMismoOrigen();

$destinatario = MAIL_TO;


require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Verificar método POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../html/contacto.php?status=error");
    exit;
}

// Honeypot
if (!empty($_POST['website_url'])) {
    header("Location: ../html/contacto.php?status=success");
    exit;
}

// Obtener datos
$nombre = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$asunto = trim($_POST['subject'] ?? '');
$mensaje = mb_substr(trim($_POST['message'] ?? ''), 0, 5000);

// Validaciones
if (empty($nombre) || empty($email) || empty($asunto) || empty($mensaje)) {
    header("Location: ../html/contacto.php?status=error");
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../html/contacto.php?status=error");
    exit;
}

// Sanitizar
$nombre = htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8');
$email = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
$asunto = htmlspecialchars($asunto, ENT_QUOTES, 'UTF-8');
$mensaje = htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');

// Generar número de ticket único
$ticket_numero = strtoupper(substr(md5(uniqid()), 0, 8));
$fecha_actual = date('d/m/Y');
$hora_actual = date('H:i:s');

// Enviar email
$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = MAIL_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = MAIL_USER;
    $mail->Password = MAIL_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = MAIL_PORT;
    $mail->CharSet = 'UTF-8';

    $mail->setFrom(MAIL_FROM, '🎬 MoviesDB - Taquilla');
    $mail->addAddress($destinatario);
    $mail->addReplyTo($email, $nombre);

    $mail->isHTML(true);
    $mail->Subject = "🎟️ TICKET CINE #" . $ticket_numero . " - " . $asunto;

    $mail->Body = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body {
                font-family: 'Courier New', 'Georgia', 'Times New Roman', monospace;
                background: #1a0f0a;
                padding: 30px 20px;
                margin: 0;
            }
            .ticket-container {
                max-width: 620px;
                margin: 0 auto;
                background: #fef6e0;
                border-radius: 0;
                box-shadow: 0 20px 50px rgba(0,0,0,0.6);
                overflow: hidden;
                border: 2px solid #d4a017;
            }
          
            .ticket-top {
                height: 20px;
                background: repeating-linear-gradient(
                    45deg,
                    #fef6e0,
                    #fef6e0 15px,
                    #1a0f0a 15px,
                    #1a0f0a 30px
                );
            }
            
            .ticket-header {
                background: linear-gradient(135deg, #d4a017 0%, #b8860b 50%, #8b6914 100%);
                padding: 25px 20px 20px 20px;
                text-align: center;
                border-bottom: 3px solid #fef6e0;
                position: relative;
            }
            .ticket-header h1 {
                margin: 0;
                font-size: 32px;
                letter-spacing: 4px;
                color: #1a0f0a;
                font-weight: bold;
                text-transform: uppercase;
                text-shadow: 2px 2px 0 rgba(255,215,0,0.5);
                font-family: 'Courier New', monospace;
            }
            .ticket-header p {
                margin: 8px 0 0;
                font-size: 12px;
                color: #1a0f0a;
                font-style: italic;
                letter-spacing: 1px;
            }
            .cine-icon {
                font-size: 45px;
                display: block;
                margin-bottom: 10px;
            }
            /* Cuerpo del ticket */
            .ticket-body {
                padding: 25px 30px;
                position: relative;
            }
            /* Detalle de línea de corte */
            .cut-line {
                border-top: 2px dashed #d4a017;
                margin: 20px 0;
            }
            /* Filas de información */
            .info-row {
                margin: 15px 0;
                padding: 8px 0;
                border-bottom: 1px dotted #d4a017;
                display: flex;
                align-items: baseline;
                flex-wrap: wrap;
            }
            .info-label {
                font-weight: bold;
                color: #8b6914;
                font-size: 12px;
                letter-spacing: 2px;
                text-transform: uppercase;
                min-width: 100px;
                font-family: 'Courier New', monospace;
            }
            .info-label-small {
                min-width: 80px;
            }
            .info-value {
                color: #2c1810;
                font-size: 15px;
                font-family: monospace;
                flex: 1;
            }
           
            .message-box {
                background: #2c1810;
                color: #fef6e0;
                padding: 20px;
                margin: 20px 0;
                border-left: 5px solid #d4a017;
                font-family: 'Courier New', monospace;
                font-size: 14px;
                line-height: 1.7;
                border-radius: 4px;
                box-shadow: inset 0 0 10px rgba(0,0,0,0.3);
            }
            .message-box p {
                margin: 0;
                white-space: pre-wrap;
            }
            
            .stamp {
                text-align: center;
                margin: 20px 0;
                transform: rotate(-5deg);
            }
            .stamp span {
                border: 2px solid #d4a017;
                color: #d4a017;
                padding: 5px 15px;
                font-size: 12px;
                letter-spacing: 2px;
                text-transform: uppercase;
                font-weight: bold;
                display: inline-block;
                background: #fef6e0;
            }
          
            .ticket-footer {
                background: #1a0f0a;
                padding: 20px;
                text-align: center;
                border-top: 3px solid #d4a017;
            }
            .ticket-footer p {
                margin: 5px 0;
                color: #d4a017;
                font-size: 11px;
                font-family: monospace;
                letter-spacing: 1px;
            }
            .ticket-number {
                font-family: 'Courier New', monospace;
                font-size: 13px;
                color: #fef6e0;
                background: #2c1810;
                display: inline-block;
                padding: 5px 12px;
                letter-spacing: 2px;
                margin-top: 10px;
            }
           
            .ticket-bottom {
                height: 20px;
                background: repeating-linear-gradient(
                    45deg,
                    #fef6e0,
                    #fef6e0 15px,
                    #1a0f0a 15px,
                    #1a0f0a 30px
                );
            }
            hr {
                border: none;
                border-top: 1px dashed #d4a017;
                margin: 15px 0;
            }
        </style>
    </head>
    <body>
        <div class='ticket-container'>
            <div class='ticket-top'></div>
            
            <div class='ticket-header'>
                <div class='cine-icon'>🎟️ 🎬</div>
                <h1>MOVIESDB</h1>
                <p>\"Don't dream it, stream it\"</p>
            </div>
            
            <div class='ticket-body'>
                <div class='info-row'>
                    <span class='info-label'>🎭 ESPECTADOR</span>
                    <span class='info-value'>$nombre</span>
                </div>
                
                <div class='info-row'>
                    <span class='info-label'>📧 E-MAIL</span>
                    <span class='info-value'>$email</span>
                </div>
                
                <div class='info-row'>
                    <span class='info-label'>🎬 PELÍCULA / ASUNTO</span>
                    <span class='info-value'>\"$asunto\"</span>
                </div>
                
                <div class='info-row'>
                    <span class='info-label info-label-small'>📅 FECHA</span>
                    <span class='info-value'>$fecha_actual</span>
                </div>
                
                <div class='info-row'>
                    <span class='info-label info-label-small'>⏰ HORA</span>
                    <span class='info-value'>$hora_actual</span>
                </div>
                
                <div class='info-row'>
                    <span class='info-label info-label-small'>🎪 SALA</span>
                    <span class='info-value'>CONTACTO Nº $ticket_numero</span>
                </div>
                
                <div class='cut-line'></div>
                
                <div style='text-align: center; font-family: monospace; font-size: 11px; letter-spacing: 3px; color: #8b6914; margin: 15px 0;'>
                    ═════ MENSAJE DEL ESPECTADOR ═════
                </div>
                
                <div class='message-box'>
                    <p>\"" . nl2br($mensaje) . "\"</p>
                </div>
                
                <div class='stamp'>
                    <span>★ APROBADO ★</span>
                </div>
                
                <hr>
                
                <div style='font-size: 10px; text-align: center; font-family: monospace; color: #8b6914;'>
                    Conserva este ticket como comprobante
                </div>
            </div>
            
            <div class='ticket-footer'>
                <p>📍 Carrer Còndor 9,  · 07181 Son Ferrer, Illes Balears España, España</p>
                <p>📧 info@moviesdb.com | soporte@moviesdb.com</p>
                <p>📞 +34 66 123 45 67 · Lun-Vie: 10:00 - 18:00</p>
                <div class='ticket-number'>
                    🎫 TICKET #$ticket_numero
                </div>
                <p style='margin-top: 12px; font-size: 9px;'>© " . date('Y') . " MoviesDB - Todos los derechos cinéfilos reservados</p>
            </div>
            
            <div class='ticket-bottom'></div>
        </div>
    </body>
    </html>
    ";

    $mail->AltBody = "╔══════════════════════════════════════╗\n" .
        "║         🎟️ TICKET DE CINE 🎟️          ║\n" .
        "╠══════════════════════════════════════╣\n" .
        "║ MOVIESDB - NUEVO MENSAJE DE CONTACTO  ║\n" .
        "╠══════════════════════════════════════╣\n" .
        "║\n" .
        "║ 🎭 ESPECTADOR: $nombre\n" .
        "║ 📧 EMAIL: $email\n" .
        "║ 🎬 ASUNTO: $asunto\n" .
        "║ 📅 FECHA: $fecha_actual\n" .
        "║ ⏰ HORA: $hora_actual\n" .
        "║ 🎪 TICKET: #$ticket_numero\n" .
        "║\n" .
        "╠══════════════════════════════════════╣\n" .
        "║ 💬 MENSAJE:\n" .
        "║ \n" .
        wordwrap("║ " . $mensaje, 60, "\n║ ", true) . "\n" .
        "║\n" .
        "╠══════════════════════════════════════╣\n" .
        "║ 📍 Av. de las Películas, 123\n" .
        "║    46020 Palma de Mallorca, España\n" .
        "║ 📧 info@moviesdb.com\n" .
        "║ 📞 +34 66 123 45 67\n" .
        "╠══════════════════════════════════════╣\n" .
        "║ 🎫 TICKET #$ticket_numero\n" .
        "║ © " . date('Y') . " MoviesDB\n" .
        "╚══════════════════════════════════════╝";

    $mail->send();
    header("Location: ../html/contacto.php?status=success");

} catch (Exception $e) {
    error_log("Error al enviar: " . $mail->ErrorInfo);
    header("Location: ../html/contacto.php?status=error");
}
exit;
?>