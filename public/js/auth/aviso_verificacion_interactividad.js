document.addEventListener('DOMContentLoaded', function () {
    let resendButton = document.getElementById('resend-button');
    let resendForm   = document.getElementById('resend-form');
    let timerDisplay = document.getElementById('timer');

    if (!resendButton || !resendForm || !timerDisplay) return;

    let timeLeft  = 60;
    let countdown = null;

    function startCountdown() {
        timeLeft = 60;
        resendButton.disabled = true;
        timerDisplay.textContent = "1:00";
        clearInterval(countdown);

        countdown = setInterval(() => {
            if (timeLeft <= 0) {
                clearInterval(countdown);
                resendButton.disabled = false;
                resendButton.textContent = "Reenviar token";
            } else {
                timeLeft--;
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                timerDisplay.textContent = `${minutes}:${seconds < 10 ? '0' : ''}${seconds}`;
            }
        }, 1000);
    }

    startCountdown();

    // Manejo del envío del formulario de reenvío
    resendForm.addEventListener('submit', function (e) {
        e.preventDefault();
        resendButton.disabled = true;
        resendButton.textContent = "Reenviando...";

        const formData = new FormData(resendForm);
        fetch(resendForm.action, {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                // Reiniciar
                resendButton.innerHTML = 'Reenviar token en <span id="timer">1:00</span>';
                timerDisplay = document.getElementById('timer');
                startCountdown();
            } else {
                alert(data.message || "No se pudo reenviar el token.");
                resendButton.disabled = false;
                resendButton.textContent = "Reenviar token";
            }
        })
        .catch(err => {
            console.error(err);
            alert("Ocurrió un error al reenviar el token.");
            resendButton.disabled = false;
            resendButton.textContent = "Reenviar token";
        });
    });

    // Redirección si se detecta error
    let h2Text = document.querySelector('.aviso-verificacion-box h2').textContent.toLowerCase();
    if (h2Text.includes('error') || h2Text.includes('expirado') || h2Text.includes('ya verificada')) {
        setTimeout(() => {
            window.location.href = "iniciar_sesion.php";
        }, 10000);
    }
});
