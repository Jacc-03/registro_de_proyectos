/*  Interactividad – solo para highlight de links
    (No hay edición ni peticiones AJAX) */
    document.addEventListener('DOMContentLoaded', ()=>{
        document.querySelectorAll('.link-input').forEach(inp=>{
          inp.addEventListener('focus', ()=>inp.select());
        });
      });
      