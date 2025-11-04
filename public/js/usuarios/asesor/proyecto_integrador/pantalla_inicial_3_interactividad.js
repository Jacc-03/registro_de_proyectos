/*  Interactividad – Histórico
 *  (Por ahora solo resaltamos filas al pasar el ratón)
 */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.project-table tbody tr').forEach(tr=>{
      tr.addEventListener('mouseenter',()=>tr.classList.add('hover'));
      tr.addEventListener('mouseleave',()=>tr.classList.remove('hover'));
    });
  });
  