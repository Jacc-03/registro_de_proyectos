// archivo: pantalla_inicial_interactividad.js

function openModal() {
  const modal = document.getElementById("projectModal");
  if (modal) {
    modal.style.display = "block";
  }
}

function closeModal() {
  const modal = document.getElementById("projectModal");
  if (modal) {
    modal.style.display = "none";
  }
}

document.addEventListener('DOMContentLoaded', () => {
  console.log("Interactividad de pantalla_inicial (asesor) lista.");
});
