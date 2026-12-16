<!DOCTYPE html>
<html lang="es">
<?php include '../includes/head.php'; ?>
<link rel="stylesheet" href="../css/perfil.css">
<body>
    <?php include '../includes/header.php'; ?>
    <main>
        <div class="profile-container">

            <!-- Cabecera del perfil -->
            <div class="profile-header">
                <div class="profile-avatar">
                    <div class="avatar-wrapper" id="avatar-wrapper">
                        <img id="profile-avatar-img" src="../assets/img/sin-foto.svg" alt="Avatar">
                        <div class="avatar-overlay">
                            <button class="avatar-overlay-btn" id="view-avatar-btn" title="Ver foto">🔍</button>
                            <button class="avatar-overlay-btn" id="change-avatar-btn" title="Cambiar foto">📷</button>
                        </div>
                    </div>
                    <input type="file" id="avatar-upload" accept="image/*" style="display: none;">
                </div>

                <div class="profile-info">
                    <div class="profile-name-row">
                        <h2 id="profile-username">Cargando...</h2>
                        <button class="btn-edit-bio" id="toggle-bio-edit" title="Editar biografía">✏️</button>
                    </div>
                    <p id="profile-email"></p>

                    <!-- Bio visible -->
                    <p id="profile-bio" class="profile-bio">Sin biografía aún</p>

                    <!-- Editor bio inline -->
                    <div id="bio-editor" class="bio-editor" style="display:none;">
                        <textarea id="edit-bio" placeholder="Cuéntanos sobre ti, tu película favorita..." rows="3"></textarea>
                        <div class="bio-editor-actions">
                            <button id="save-bio-btn" class="bio-btn bio-btn-save">Guardar</button>
                            <button id="cancel-bio-btn" class="bio-btn bio-btn-cancel">Cancelar</button>
                        </div>
                    </div>

                    <p class="profile-date">Miembro desde: <span id="profile-fecha"></span></p>

                    <div class="profile-stats">
                        <div class="stat-item">
                            <span class="stat-value" id="stat-peliculas">0</span>
                            <span class="stat-label">Películas</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value" id="stat-favoritos">0</span>
                            <span class="stat-label">Favoritas</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value" id="stat-seguidores">0</span>
                            <span class="stat-label">Seguidores</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value" id="stat-siguiendo">0</span>
                            <span class="stat-label">Siguiendo</span>
                        </div>
                    </div>

                    <div class="perfil-accesos">
                        <a href="resumen.php" class="btn-hero btn-hero--principal">📅 Mi año en cine</a>
                        <a href="importar.php" class="btn-hero btn-hero--secundario">🔄 Importar / exportar</a>
                    </div>
                </div>
            </div>

            <!-- Pestañas -->
            <div class="profile-tabs">
                <button class="tab-btn active" onclick="showProfileTab('peliculas')">Mis Películas</button>
                <button class="tab-btn" onclick="showProfileTab('favoritos')">Favoritas</button>
            </div>

            <div id="profile-peliculas" class="profile-tab-content active">
                <h3>Mis Películas Agregadas</h3>
                <div id="user-peliculas-list" class="movies-grid"></div>
            </div>

            <div id="profile-favoritos" class="profile-tab-content">
                <h3>Mis Películas Favoritas</h3>
                <div id="user-favoritos-list" class="movies-grid"></div>
            </div>


        </div>
    </main>

    <!-- Modal avatar -->
    <div id="avatar-modal" class="avatar-modal" style="display:none;">
        <div class="avatar-modal-backdrop" id="avatar-modal-backdrop"></div>
        <div class="avatar-modal-content">
            <button class="avatar-modal-close" id="close-avatar-modal">✕</button>
            <img id="avatar-modal-img" src="" alt="Avatar ampliado">
            <button class="avatar-modal-change" id="modal-change-avatar-btn">📷 Cambiar foto</button>
        </div>
    </div>

    <!-- Toast container -->
    <div id="toast-container"></div>

    <?php include '../includes/footer.php'; ?>
    <script src="../js/modoOscuroClaro.js"></script>
    <script src="../js/auth.js"></script>
    <script src="../js/autocompletado.js"></script>
    <script src="../js/perfil.js"></script>
</body>
</html>