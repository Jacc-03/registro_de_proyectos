document.addEventListener('DOMContentLoaded', () => {
    const forgotForm = document.getElementById('forgot-form');
    const forgotButton = document.getElementById('forgot-button');
    const errorEmail = document.getElementById('error-email');

    // Clave de localStorage para bloqueo
    const LS_KEY = 'forgotLockExpires';
    let countdownInterval = null;

    function lockButton() {
        forgotButton.disabled = true;
    }

    function unlockButton() {
        forgotButton.disabled = false;
        forgotButton.textContent = "Enviar solicitud de recuperación";
    }

    function startCountdown(secondsLeft) {
        lockButton();
        updateButtonLabel(secondsLeft);
        clearInterval(countdownInterval);
        countdownInterval = setInterval(() => {
            secondsLeft--;
            if (secondsLeft <= 0) {
                clearInterval(countdownInterval);
                unlockButton();
                localStorage.removeItem(LS_KEY);
            } else {
                updateButtonLabel(secondsLeft);
            }
        }, 1000);
    }

    function updateButtonLabel(secondsLeft) {
        const minutes = Math.floor(secondsLeft / 60);
        const seconds = secondsLeft % 60;
        forgotButton.textContent = `Espera (${minutes}:${seconds < 10 ? '0' : ''}${seconds}) para reenviar`;
    }

    function checkLockStatus() {
        const lockExpiresStr = localStorage.getItem(LS_KEY);
        if (lockExpiresStr) {
            const lockExpires = parseInt(lockExpiresStr, 10);
            const now = Date.now();
            if (now < lockExpires) {
                const secondsLeft = Math.ceil((lockExpires - now) / 1000);
                startCountdown(secondsLeft);
            } else {
                // Expiró
                unlockButton();
                localStorage.removeItem(LS_KEY);
            }
        }
    }

    // Revisar si hay bloqueo previo
    checkLockStatus();

    if (forgotForm && forgotButton) {
        forgotForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            errorEmail.textContent = '';

            if (forgotButton.disabled) {
                return; // Si está bloqueado, no hacemos nada
            }

            // Bloqueo de 60s
            const lockDurationMs = 60 * 1000;
            const lockExpires = Date.now() + lockDurationMs;
            localStorage.setItem(LS_KEY, lockExpires.toString());
            startCountdown(60);

            try {
                const formData = new FormData(forgotForm);
                const response = await fetch(forgotForm.action, {
                    method: 'POST',
                    body: formData
                });

                if (!response.ok) {
                    throw new Error("Error HTTP: " + response.status);
                }
                const data = await response.json();
                
                if (data.success) {
                    alert(data.message || "Solicitud enviada. Revisa tu correo.");
                } else {
                    // Si el mensaje contiene detalles, lo mostramos
                    if (data.message) {
                        // Se puede mostrar en la zona de error
                        errorEmail.textContent = data.message;
                    } else {
                        alert("Ocurrió un error al procesar la solicitud.");
                    }
                }

            } catch (error) {
                console.error("Error al enviar la solicitud:", error);
                alert("Ocurrió un error. Vuelve a intentarlo.");
            }
        });
    }
});
