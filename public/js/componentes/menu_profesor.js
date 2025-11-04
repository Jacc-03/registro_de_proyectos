/* Archivo: /registro_de_proyectos/public/js/menu_profesor.js */

// Toggle del menú de usuario
function toggleDropdown() {
    const dropdown = document.getElementById('dropdownMenu');
    dropdown.classList.toggle('active');
}

// Toggle del sidebar
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('active');
}

// Toggle del submenú
function toggleSubmenu(submenuId) {
    const submenu = document.getElementById(submenuId);
    submenu.classList.toggle('active');
}

// Cerrar el dropdown al hacer clic fuera
window.addEventListener('click', function(event) {
    const dropdown = document.getElementById('dropdownMenu');
    if (!event.target.matches('.username') && !dropdown.contains(event.target)) {
        dropdown.classList.remove('active');
    }
});
