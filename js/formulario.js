document.getElementById('contact-form')?.addEventListener('submit', async function (e) {
    e.preventDefault();

    const form = e.target;
    const formData = new FormData(form);
    const messageDiv = document.getElementById('form-message');

    messageDiv.className = 'form-message';
    messageDiv.textContent = 'Enviando mensaje...';
    messageDiv.style.display = 'block';

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: {
                'Accept': 'application/json'
            }
        });

        if (response.ok) {
            messageDiv.className = 'form-message success';
            messageDiv.textContent = '✅ ¡Mensaje enviado correctamente! Te responderemos pronto.';
            form.reset();
        } else {
            const data = await response.json();
            throw new Error(data.error || 'Error al enviar');
        }
    } catch (error) {
        messageDiv.className = 'form-message error';
        messageDiv.textContent = '❌ ' + (error.message || 'Error al enviar el mensaje');
    }
});