/* confirmaciones para aceptar / rechazar */
document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll("button.reject, button.accept").forEach(btn=>{
    btn.addEventListener("click", e=>{
      const msg = btn.classList.contains('reject')
                    ? "¿Seguro que deseas RECHAZAR el proyecto?"
                    : "¿Seguro que deseas ACEPTAR el proyecto?";
      if(!confirm(msg)){ e.preventDefault(); }
    });
  });
});
