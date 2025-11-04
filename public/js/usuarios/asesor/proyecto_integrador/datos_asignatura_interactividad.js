/* ------------------ utilidades ------------------ */
const qs  = s => document.querySelector(s);
const qsa = s => [...document.querySelectorAll(s)];

/* ------------------ refs ------------------------ */
const selPlan = qs('#plan_estudio');
const selCuat = qs('#cuatrimestre');
const selProf = qs('#profesor');
const selAsig = qs('#asignatura');
const btnAdd  = qs('#btnAgregar');
const btnSave = qs('#btnGuardar');
const tbody   = qs('#asignaturas-table tbody');

/* ------------------ helpers --------------------- */
async function api(params){
  const url = `${BASE_URL}/handlers/usuarios/asesor/proyecto_integrador/datos_asignatura_manejador.php?${params}`;
  const r   = await fetch(url);
  if(!r.ok) throw new Error('Error de red');
  return r.json();
}

function resetSelect(sel, placeholder='Seleccione…'){
  sel.innerHTML = `<option value="">${placeholder}</option>`;
  sel.disabled   = true;
}

function enableAddIfReady(){
  btnAdd.disabled = !selAsig.value;
}

/* ------------------ eventos --------------------- */
selPlan.addEventListener('change', async () => {
  resetSelect(selCuat,'Seleccione un cuatrimestre');
  resetSelect(selProf,'Seleccione un profesor');
  resetSelect(selAsig,'Seleccione una asignatura');
  enableAddIfReady();

  if(!selPlan.value) return;

  try{
    const cuats = await api(`action=cuatrimestres&plan=${selPlan.value}`);
    cuats.forEach(c => selCuat.insertAdjacentHTML('beforeend', `<option value="${c}">${c}</option>`));
    selCuat.disabled = false;
  }catch{ alert('Error cargando cuatrimestres'); }
});

selCuat.addEventListener('change', async () => {
  resetSelect(selProf,'Seleccione un profesor');
  resetSelect(selAsig,'Seleccione una asignatura');
  enableAddIfReady();

  if(!selCuat.value) return;

  try{
    const profs = await api(`action=profesores&plan=${selPlan.value}&cuatr=${selCuat.value}`);
    profs.forEach(p => {
      const opt = document.createElement('option');
      opt.value        = p.id;
      opt.textContent  = p.nombre;
      opt.dataset.tipo = p.tipo;
      selProf.appendChild(opt);
    });
    selProf.disabled = false;
  }catch{ alert('Error cargando profesores'); }
});

selProf.addEventListener('change', async () => {
  resetSelect(selAsig,'Seleccione una asignatura');
  enableAddIfReady();

  if(!selProf.value) return;

  try{
    const asigs = await api(`action=asignaturas&plan=${selPlan.value}&cuatr=${selCuat.value}&asesor=${selProf.value}`);
    asigs.forEach(a => selAsig.insertAdjacentHTML('beforeend', `<option value="${a.id}">${a.nombre}</option>`));
    selAsig.disabled = false;
  }catch{ alert('Error cargando asignaturas'); }
});

selAsig.addEventListener('change', enableAddIfReady);

/* ------------------ agregar fila ---------------- */
btnAdd.addEventListener('click', () => {
  const profOpt = selProf.options[selProf.selectedIndex];
  const asigOpt = selAsig.options[selAsig.selectedIndex];

  // evitar duplicados materia + profesor
  const dup = qsa('#asignaturas-table tbody tr').some(tr =>
    tr.cells[0].dataset.idMat === asigOpt.value &&
    tr.cells[2].dataset.idProf === profOpt.value
  );
  if(dup){ alert('Esa asignatura ya se añadió con ese profesor.'); return; }

  const rowHTML = `
    <tr>
      <td data-id-mat="${asigOpt.value}">${asigOpt.textContent}</td>
      <td>${selCuat.value}</td>
      <td data-id-prof="${profOpt.value}">${profOpt.textContent}</td>
      <td>Profesor</td>
      <td>${profOpt.dataset.tipo}</td>
      <td><button type="button" class="delete-row"><i class="fas fa-trash"></i></button></td>
    </tr>`;
  tbody.insertAdjacentHTML('beforeend', rowHTML);

  // reset formulario
  selPlan.selectedIndex = 0;
  resetSelect(selCuat);
  resetSelect(selProf);
  resetSelect(selAsig);
  enableAddIfReady();
});

/* ---------- eliminar fila (delegación) ---------- */
tbody.addEventListener('click', e => {
  if(e.target.closest('.delete-row')){
    e.target.closest('tr').remove();
  }
});

/* ------------------ guardar -------------------- */
btnSave.addEventListener('click', async () => {
  const filas = qsa('#asignaturas-table tbody tr');
  if(!filas.length){
    alert('Agregue al menos una asignatura');
    return;
  }

  const asesores = [...new Set(filas.map(tr => parseInt(tr.cells[2].dataset.idProf)))];
  const materias = [...new Set(filas.map(tr => parseInt(tr.cells[0].dataset.idMat)))];

  try{
    const r = await fetch(
      `${BASE_URL}/handlers/usuarios/asesor/proyecto_integrador/datos_asignatura_manejador.php`,
      {
        method : 'POST',
        headers: {'Content-Type':'application/json'},
        body   : JSON.stringify({ proyecto : PROJECT_ID, asesores, materias })
      }
    );
    const j = await r.json();
    if(j.ok){
      // redirigir a la pantalla inicial de proyectos del asesor
      window.location.href = `${BASE_URL}/views/usuarios/asesor/proyecto_integrador/pantalla_inicial_2.php`;
    }else{
      alert(j.msg || 'Ocurrió un error al guardar');
    }
  }catch{
    alert('Error de comunicación con el servidor');
  }
});
