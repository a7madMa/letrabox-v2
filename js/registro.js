document.getElementById('register-form').addEventListener('submit', async (e) => {
    e.preventDefault();

    const username = document.getElementById('username').value;
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    const confirm = document.getElementById('confirm-password').value;
    const messageDiv = document.getElementById('register-message');

    messageDiv.className = 'message';
    messageDiv.textContent = '';

    if (password !== confirm) {
        messageDiv.className = 'message error';
        messageDiv.textContent = '❌ Las contraseñas no coinciden';
        return;
    }

    if (password.length < 6) {
        messageDiv.className = 'message error';
        messageDiv.textContent = '❌ La contraseña debe tener al menos 6 caracteres';
        return;
    }

    try {
        const response = await fetch('../php/auth.php?action=register', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ username, email, password })
        });

        const data = await response.json();

        if (data.success) {
            messageDiv.className = 'message success';
            messageDiv.textContent = '✅ ¡Registro exitoso! Redirigiendo...';

            localStorage.setItem('usuario', JSON.stringify(data.usuario));

            setTimeout(() => {

                window.location.replace('index.php');
            }, 1500);
        } else {
            messageDiv.className = 'message error';
            messageDiv.textContent = '❌ ' + (data.error || 'Error al registrarse');
        }
    } catch (error) {
        messageDiv.className = 'message error';
        messageDiv.textContent = '❌ Error de conexión';
    }
});