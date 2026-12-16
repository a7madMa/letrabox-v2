<!DOCTYPE html>
<html lang="es">

<?php include '../includes/head.php'; ?>

<link rel="stylesheet" href="../css/contacto.css">
</head>

<body>
  <?php include '../includes/header.php'; ?>

  <main>
    <div class="contact-container">
      <div class="contact-info">
        <h2>📬 Contáctanos</h2>
        <p>¿Tienes alguna pregunta, sugerencia o problema con la página? Estamos aquí para ayudarte. Completa el
          formulario o usa cualquiera de estos medios:</p>

        <div class="contact-details">
          <div class="contact-detail-item">
            <div class="contact-icon">📍</div>
            <div class="contact-text">
              <h4>Dirección</h4>
              <p>Carrer Còndor 9, <br>07181 Son Ferrer, Illes Balears España</p>
            </div>
          </div>

          <div class="contact-detail-item">
            <div class="contact-icon">📧</div>
            <div class="contact-text">
              <h4>Email</h4>
              <p>info@moviesdb.com<br>soporte@moviesdb.com</p>
            </div>
          </div>

          <div class="contact-detail-item">
            <div class="contact-icon">📞</div>
            <div class="contact-text">
              <h4>Teléfono</h4>
              <p>+34 66 123 45 67<br>Lun-Vie: 10:00 - 18:00</p>
            </div>
          </div>
        </div>

      </div>

      <div class="contact-form-container">
        <h2>✉️ Envíanos un mensaje</h2>

        <?php if (isset($_GET['status']) && $_GET['status'] == 'success'): ?>
          <p style="color: #2ecc71; margin-bottom: 20px; font-weight: bold;">✅ ¡Mensaje enviado con éxito! Te
            responderemos pronto.</p>
        <?php elseif (isset($_GET['status']) && $_GET['status'] == 'error'): ?>
          <p style="color: #e74c3c; margin-bottom: 20px; font-weight: bold;">❌ Error al enviar el mensaje. Por favor,
            inténtalo de nuevo.</p>
        <?php endif; ?>

        <form id="contact-form" action="../php/enviar_contacto.php" method="POST">

          <!-- Honeypot Anti-spam -->
          <div style="display:none !important;">
            <input type="text" name="website_url" value="">
          </div>

          <div class="form-group">
            <label for="name">Nombre completo</label>
            <input type="text" id="name" name="name" placeholder="John Doe :)" required>
          </div>

          <div class="form-group">
            <label for="email">Correo electrónico</label>
            <input type="email" id="email" name="email" placeholder="JohnDoe@correo.com" required>
          </div>

          <div class="form-group">
            <label for="subject">Asunto</label>
            <input type="text" id="subject" name="subject" placeholder="¿Sobre qué quieres hablarnos?" required>
          </div>

          <div class="form-group">
            <label for="message">Mensaje</label>
            <textarea id="message" name="message" placeholder="Escribe tu mensaje aquí..." required></textarea>
          </div>

          <button type="submit" class="submit-btn">Enviar mensaje ✉️</button>
        </form>
      </div>
    </div>

    <div class="map-container">
      <iframe
        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2024.415918206498!2d2.501591610824796!3d39.49833394668229!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x129788fef0948d5b%3A0xc10accc3ef41ff66!2sIES%20Son%20Ferrer!5e1!3m2!1ses!2ses!4v1779966909679!5m2!1ses!2ses"
        width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy"
        referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>
  </main>

  <?php include '../includes/footer.php'; ?>

  <script src="../js/modoOscuroClaro.js"></script>
  <script src="../js/auth.js"></script>
  <script src="../js/autocompletado.js"></script>
</body>

</html>