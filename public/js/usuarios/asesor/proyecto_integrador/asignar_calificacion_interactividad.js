document.addEventListener("DOMContentLoaded", () => {

    const form = document.querySelector("#form-calif");
    form.addEventListener("submit", async (e) => {
      e.preventDefault();
  
      const data = Object.fromEntries(new FormData(form).entries());
  
      try{
        const r = await fetch(
          `${BASE_URL}/handlers/usuarios/asesor/proyecto_integrador/asignar_calificacion_manejador.php`,
          {
            method : "POST",
            headers: {"Content-Type":"application/json"},
            body   : JSON.stringify(data)
          }
        );
        const j = await r.json();
        if(j.ok){
          window.location.href = RETURN_URL;
        }else{
          alert(j.msg || "Error al guardar");
        }
      }catch{
        alert("Error de comunicación con el servidor");
      }
    });
  
  });
  