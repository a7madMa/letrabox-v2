<!DOCTYPE html>
<html lang="es">

<?php include '../includes/head.php'; ?>
<link rel="stylesheet" href="../css/perfil.css">
<link rel="stylesheet" href="../css/perfil_usuario.css">

<body>
    <?php include '../includes/header.php'; ?>

    <main>
        <div class="profile-container" id="profile-container">
            <div class="loading">Cargando perfil...</div>
        </div>
    </main>

    <div id="toast-container"></div>

    <?php include '../includes/footer.php'; ?>


    <script src="../js/auth.js"></script>
    <script src="../js/perfil_usuario.js"></script>
</body>

</html>