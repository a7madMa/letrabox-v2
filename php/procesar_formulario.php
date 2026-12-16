<?php
// Verifica si el formulario ha sido enviado
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Recoge los datos del formulario
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $message = trim($_POST["message"]);

    // Validación básica
    $errors = [];
    if (empty($name)) {
        $errors[] = "El nombre es requerido.";
    }
    if (empty($email)) {
        $errors[] = "El correo electrónico es requerido.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "El formato del correo electrónico no es válido.";
    }
    if (empty($message)) {
        $errors[] = "El mensaje es requerido.";
    }

    // Si no hay errores, procesa los datos
    if (empty($errors)) {
        $to = "ahmad@artblau.com";
        $subject = "Nuevo mensaje de contacto de $name";
        $body = "Nombre: $name\nCorreo: $email\nMensaje:\n$message";
        $headers = "From: $email";

        if (mail($to, $subject, $body, $headers)) {
            echo "Gracias por tu mensaje. Nos pondremos en contacto contigo pronto.";
        } else {
            echo "Hubo un error al enviar tu mensaje. Por favor, inténtalo de nuevo.";
        }
    } else {
        // Muestra los errores
        foreach ($errors as $error) {
            echo "<p>$error</p>";
        }
    }
}
?>