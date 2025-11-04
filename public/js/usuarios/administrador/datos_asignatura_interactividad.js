let asignaturasAgregadas = [];

function mostrarInfo() {
    document.getElementById("infoModal").style.display = "block";
}

function closeModal() {
    document.getElementById("infoModal").style.display = "none";
}

function closeConfirmModal() {
    document.getElementById("confirmModal").style.display = "none";
}

// Referencias a los selects
const selectCarrera      = document.getElementById('mapa_curricular');
const selectCuatrimestre = document.getElementById('cuatrimestre');
const selectAsignatura   = document.getElementById('asignatura');
const selectProfesor     = document.getElementById('profesor');

/**
 * Cambiar "Mapa Curricular" => Cargar cuatrimestres
 */
selectCarrera.addEventListener('change', function() {
    const carreraId = this.value;
    if (carreraId) {
        // Llamamos a un manejador en /handlers
        fetch(`${BASE_URL}/handlers/usuarios/estudiante/proyecto_integrador/obtener_cuatrimestres_manejador.php?carrera_id=${carreraId}`)
            .then(resp => resp.json())
            .then(data => {
                selectCuatrimestre.innerHTML = '<option value="">Seleccione un cuatrimestre</option>';
                data.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c;
                    opt.textContent = c;
                    selectCuatrimestre.appendChild(opt);
                });
            })
            .catch(err => console.error("Error cuatrimestres:", err));
    }
});

/**
 * Cambiar "Cuatrimestre" => Cargar asignaturas
 */
selectCuatrimestre.addEventListener('change', function() {
    const carreraId    = selectCarrera.value;
    const cuatri       = this.value;
    if (carreraId && cuatri) {
        fetch(`${BASE_URL}/handlers/usuarios/estudiante/proyecto_integrador/obtener_asignaturas_manejador.php?carrera_id=${carreraId}&cuatrimestre=${cuatri}`)
            .then(resp => resp.json())
            .then(data => {
                selectAsignatura.innerHTML = '<option value="">Seleccione una asignatura</option>';
                data.forEach(a => {
                    const opt = document.createElement('option');
                    opt.value = a.id;
                    opt.textContent = a.nombre;
                    selectAsignatura.appendChild(opt);
                });
            })
            .catch(err => console.error("Error asignaturas:", err));
    }
});

/**
 * Cambiar "Asignatura" => Cargar profesores
 */
selectAsignatura.addEventListener('change', function() {
    const asigId = this.value;
    if (asigId) {
        fetch(`${BASE_URL}/handlers/usuarios/estudiante/proyecto_integrador/obtener_profesores_manejador.php?asignatura_id=${asigId}`)
            .then(resp => resp.json())
            .then(data => {
                selectProfesor.innerHTML = '<option value="">Seleccione un profesor</option>';
                data.forEach(p => {
                    const opt = document.createElement('option');
                    opt.value = p.id;
                    opt.textContent = p.nombre_completo;
                    selectProfesor.appendChild(opt);
                });
            })
            .catch(err => console.error("Error profesores:", err));
    }
});

/**
 * Agregar la asignatura a la tabla y al array local
 */
function agregarAsignatura() {
    const asigId       = selectAsignatura.value;
    const cuatrimestre = selectCuatrimestre.value;
    const profId       = selectProfesor.value;
    const cargo        = document.getElementById('cargo').value;

    if (asigId && profId && cargo) {
        // Tomar los textos
        const asigText = selectAsignatura.options[selectAsignatura.selectedIndex].text;
        const profText = selectProfesor.options[selectProfesor.selectedIndex].text;

        // Obtener turno desde /handlers
        fetch(`${BASE_URL}/handlers/usuarios/estudiante/proyecto_integrador/obtener_turno_manejador.php?profesor_id=${profId}`)
            .then(r => r.json())
            .then(data => {
                const turno = data.turno || 'Desconocido';

                // Insertar fila en la tabla
                const tableBody = document.getElementById('asignaturas-table').querySelector('tbody');
                const row = tableBody.insertRow();
                row.insertCell(0).textContent = asigText;
                row.insertCell(1).textContent = cuatrimestre;
                row.insertCell(2).textContent = profText;
                row.insertCell(3).textContent = cargo;
                row.insertCell(4).textContent = turno;

                // Guardar en el array local
                asignaturasAgregadas.push({
                    asignatura_id: asigId,
                    cuatrimestre,
                    profesor_id: profId,
                    cargo,
                    turno
                });

                // Limpiar selects
                selectAsignatura.selectedIndex = 0;
                selectProfesor.selectedIndex   = 0;
                document.getElementById('cargo').selectedIndex = 0;
            })
            .catch(err => console.error("Error turno:", err));
    } else {
        alert("Por favor, completa todos los campos antes de agregar.");
    }
}

/**
 * Guardar en la BD -> fetch a datos_asignatura_manejador.php (en handlers)
 * y luego mostrar modal o redirigir
 */
function guardarAsignaturas() {
    if (asignaturasAgregadas.length === 0) {
        alert("No has agregado ninguna asignatura.");
        return;
    }

    fetch(`${BASE_URL}/handlers/usuarios/estudiante/proyecto_integrador/datos_asignatura_manejador.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ asignaturas: asignaturasAgregadas })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            // Limpiar array y tabla
            asignaturasAgregadas = [];
            document.getElementById('asignaturas-table').querySelector('tbody').innerHTML = '';

            // Mostrar modal de confirmación
            document.getElementById("confirmModal").style.display = "block";

            // O redirigir directamente:
            // window.location.href = `${BASE_URL}/views/usuarios/estudiante/proyecto_integrador/detalles_proyecto_integrador.php`;

        } else {
            alert("Error al guardar asignaturas: " + (data.message || 'Desconocido'));
        }
    })
    .catch(err => {
        console.error("Error guardando asignaturas:", err);
        alert("Ocurrió un error al guardar.");
    });
}
