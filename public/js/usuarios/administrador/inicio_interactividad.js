// archivo: /registro_de_proyectos/public/js/usuarios/estudiante/inicio_interactividad.js

document.addEventListener("DOMContentLoaded", function () {
    console.log("JavaScript cargado y listo para la interactividad.");

    // Ejemplo: agregar interacción con botones de las cards (si es necesario)
    const projectCards = document.querySelectorAll(".project-card");
    projectCards.forEach(card => {
        card.addEventListener("click", () => {
            alert("Acción para esta categoría.");
        });
    });
});
