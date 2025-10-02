// Configurar paginación para tablas
function configurarPaginacion(tablaId, elementosPorPagina) {
    const tabla = document.getElementById(tablaId);
    const tbody = tabla.querySelector('tbody');
    const filas = Array.from(tbody.querySelectorAll('tr'));
    const totalPaginas = Math.ceil(filas.length / elementosPorPagina);
    const paginacion = document.getElementById('paginacion' + tablaId.charAt(0).toUpperCase() + tablaId.slice(1));
    
    // Ocultar todas las filas inicialmente
    filas.forEach(fila => fila.style.display = 'none');
    
    // Mostrar primera página
    mostrarPagina(1, filas, elementosPorPagina);
    
    // Generar botones de paginación
    if (totalPaginas > 1) {
        paginacion.innerHTML = '';
        
        // Botón anterior
        const liAnterior = document.createElement('li');
        liAnterior.className = 'page-item';
        liAnterior.innerHTML = '<a class="page-link" href="#" aria-label="Anterior" onclick="cambiarPagina(-1)"><span aria-hidden="true">&laquo;</span></a>';
        paginacion.appendChild(liAnterior);
        
        // Botones de página
        for (let i = 1; i <= totalPaginas; i++) {
            const li = document.createElement('li');
            li.className = 'page-item';
            li.innerHTML = `<a class="page-link" href="#" onclick="mostrarPagina(${i}, filas, ${elementosPorPagina})">${i}</a>`;
            paginacion.appendChild(li);
        }
        
        // Botón siguiente
        const liSiguiente = document.createElement('li');
        liSiguiente.className = 'page-item';
        liSiguiente.innerHTML = '<a class="page-link" href="#" aria-label="Siguiente" onclick="cambiarPagina(1)"><span aria-hidden="true">&raquo;</span></a>';
        paginacion.appendChild(liSiguiente);
    } else {
        paginacion.innerHTML = '';
    }
}

// Mostrar página específica
function mostrarPagina(numeroPagina, filas, elementosPorPagina) {
    const inicio = (numeroPagina - 1) * elementosPorPagina;
    const fin = inicio + elementosPorPagina;
    
    filas.forEach((fila, index) => {
        if (index >= inicio && index < fin) {
            fila.style.display = '';
        } else {
            fila.style.display = 'none';
        }
    });
    
    // Actualizar clase activa en paginación
    document.querySelectorAll('.pagination .page-link').forEach((enlace, index) => {
        if (index === numeroPagina) {
            enlace.parentElement.classList.add('active');
        } else {
            enlace.parentElement.classList.remove('active');
        }
    });
}

// Cambiar página (siguiente/anterior)
function cambiarPagina(direccion) {
    // Esta función necesitaría ser adaptada según la implementación específica
    console.log('Cambiar página: ' + direccion);
}

// Filtrar personal
function filtrarPersonal() {
    const busqueda = document.getElementById('busquedaPersonal').value.toLowerCase();
    const filtroUnidad = document.getElementById('filtroUnidad').value;
    const tabla = document.getElementById('tablaPersonal');
    const filas = tabla.querySelectorAll('tbody tr');
    
    filas.forEach(fila => {
        const dni = fila.cells[0].textContent.toLowerCase();
        const apellido = fila.cells[1].textContent.toLowerCase();
        const nombre = fila.cells[2].textContent.toLowerCase();
        const unidad = fila.cells[4].textContent;
        
        const coincideBusqueda = dni.includes(busqueda) || apellido.includes(busqueda) || nombre.includes(busqueda);
        const coincideUnidad = filtroUnidad === 'Todas las unidades' || unidad === filtroUnidad;
        
        if (coincideBusqueda && coincideUnidad) {
            fila.style.display = '';
        } else {
            fila.style.display = 'none';
        }
    });
}

// Inscripción en cursos
function inscribirEnCurso(cursoId) {
    if (!confirm('¿Estás seguro de que deseas inscribirte en este curso?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('accion', 'inscribir');
    formData.append('curso_id', cursoId);
    
    fetch('procesar_inscripcion.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            // Recargar la página o actualizar la interfaz
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al procesar la inscripción');
    });
}