/* Interactividad – Detalles PI v2 */
document.addEventListener('DOMContentLoaded', () => {

  /* ========== Modal Finalizar (solo asesor líder) ========== */
  if (IS_LEADER) {
    const modal    = document.querySelector('#modalFinalizar');
    const btnOpen  = document.querySelector('#btn-finalizar');
    const btnClose = document.querySelector('#modalClose');
    const btnOk    = document.querySelector('#btn-aprobar');
    const btnBad   = document.querySelector('#btn-reprobar');

    btnOpen .addEventListener('click', () => modal.style.display = 'flex');
    btnClose.addEventListener('click', () => modal.style.display = 'none');
    window  .addEventListener('click',  e => { if (e.target === modal) modal.style.display = 'none'; });

    const finalizar = async (accion) => {
      try {
        const r = await fetch(
          `${BASE_URL}/handlers/usuarios/asesor/proyecto_integrador/detalles_proyecto_integrador_2_manejador.php`,
          {
            method : 'POST',
            headers: { 'Content-Type':'application/json' },
            body   : JSON.stringify({proyecto: PROYECTO_ID, accion})
          });
        const j = await r.json();
        if (j.ok) {
          window.location.href = `${BASE_URL}/views/usuarios/asesor/proyecto_integrador/pantalla_inicial_2.php`;
        } else { alert(j.msg || 'Error al actualizar estado'); }
      } catch { alert('Error de comunicación con el servidor'); }
    };

    btnOk .addEventListener('click', () => finalizar('aprobar'));
    btnBad.addEventListener('click', () => finalizar('reprobar'));
  }

  /* ========== Guardar comentario general (solo líder) ========== */
  const btnSave = document.querySelector('#btn-save-comment');
  if (btnSave) {
    btnSave.addEventListener('click', async () => {
      const comentario = document.querySelector('#txtComentario').value.trim();
      try {
        const r = await fetch(
          `${BASE_URL}/handlers/usuarios/asesor/proyecto_integrador/detalles_proyecto_integrador_2_manejador.php`,
          {
            method : 'POST',
            headers: { 'Content-Type':'application/json' },
            body   : JSON.stringify({proyecto: PROYECTO_ID, accion: 'comentario', comentario})
          });
        const j = await r.json();
        alert(j.ok ? 'Comentario guardado' : (j.msg || 'Error al guardar'));
      } catch { alert('Error de comunicación con el servidor'); }
    });
  }
});
