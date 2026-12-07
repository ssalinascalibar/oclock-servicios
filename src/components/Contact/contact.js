const contactForm = document.querySelector('.contact-form');

if (contactForm) {
    const submitButton = contactForm.querySelector('.contact-button');
    const buttonText = contactForm.querySelector('.contact-button-text');
    const statusMessage = contactForm.querySelector('.contact-status');
    const isSubmissionEnabled = contactForm.dataset.submissionEnabled === 'true';
    const defaultButtonText = buttonText.textContent;
    let isSubmitting = false;

    const showStatus = (message, state) => {
        statusMessage.textContent = message;
        statusMessage.dataset.state = state;
    };

    contactForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (!isSubmissionEnabled || isSubmitting) {
            return;
        }

        isSubmitting = true;
        submitButton.disabled = true;
        submitButton.setAttribute('aria-busy', 'true');
        buttonText.textContent = 'Enviando solicitud...';
        showStatus('Enviando solicitud...', 'sending');

        try {
            const formData = new FormData(contactForm);
            const response = await fetch(contactForm.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: formData,
            });

            if (!response.ok) {
                throw new Error('El servidor no pudo procesar tu solicitud. Inténtalo nuevamente más tarde.');
            }

            let result;

            try {
                result = await response.json();
            } catch {
                throw new Error('No pudimos confirmar el envío: la respuesta del servidor no es válida.');
            }

            // El endpoint debe confirmar el envío mediante { success: true }.
            if (result?.success !== true) {
                throw new Error('El servidor no confirmó el envío de tu solicitud. Inténtalo nuevamente más tarde.');
            }

            contactForm.reset();
            showStatus('Tu solicitud fue enviada correctamente.', 'success');
        } catch (error) {
            const message = error instanceof TypeError
                ? 'No pudimos conectar con el servidor. Revisa tu conexión e inténtalo nuevamente.'
                : error.message;

            showStatus(message, 'error');
        } finally {
            isSubmitting = false;
            submitButton.disabled = !isSubmissionEnabled;
            submitButton.removeAttribute('aria-busy');
            buttonText.textContent = defaultButtonText;
        }
    });

    submitButton.disabled = !isSubmissionEnabled;

    if (!isSubmissionEnabled) {
        showStatus('El envío del formulario aún no está disponible.', 'unavailable');
    }
}
