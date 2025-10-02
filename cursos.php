<?php
require_once 'auth_check.php';
checkAdmin(); // Solo administradores pueden acceder a esta página

// Obtener datos de cursos desde la base de datos
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

try {
    $stmt = $conn->prepare("
        SELECT c.*, m.nombre as modalidad_nombre, COUNT(i.id) as inscritos 
        FROM cursos c 
        LEFT JOIN modalidades m ON c.modalidad_id = m.id 
        LEFT JOIN inscripciones i ON c.id = i.curso_id 
        GROUP BY c.id 
        ORDER BY c.fecha_inicio DESC
    ");
    $stmt->execute();
    $cursos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $cursos = [];
    error_log("Error al obtener cursos: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Cursos</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        
        body {
            font-family: 'Inter', sans-serif;
        }
        
        .sidebar {
            transition: all 0.3s ease;
            background: linear-gradient(180deg, #1e40af 0%, #3730a3 100%);
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
        }
        
        .stat-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .curso-card {
            transition: all 0.3s ease;
        }
        
        .curso-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        
        /* Estilos para el nombre del curso en tarjetas */
        .curso-nombre {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 3rem;
        }

        /* Asegurar que el sidebar tenga altura completa */
        .sidebar-container {
            min-height: calc(100vh - 4rem);
        }

        /* Estilos para alertas */
        .alert-success {
            background-color: #d4edda;
            border-color: #c3e6cb;
            color: #155724;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .alert-danger {
            background-color: #f8d7da;
            border-color: #f5c6cb;
            color: #721c24;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .fa-check-circle {
            color: #28a745;
            font-size: 1.2rem;
        }

        .fa-exclamation-circle {
            color: #dc3545;
            font-size: 1.2rem;
        }
        
        .confirmacion-icon {
            font-size: 4rem;
            color: #28a745;
        }
        
        .btn-eliminar {
            background-color: #dc3545;
            border-color: #dc3545;
            color: white;
        }
        
        .btn-eliminar:hover {
            background-color: #bb2d3b;
            border-color: #bb2d3b;
            color: white;
        }
    </style>
</head>

<body class="bg-gray-50">
    <!-- Navbar -->
    <nav class="bg-gradient-to-b from-slate-900 to-slate-800 shadow-lg fixed w-full z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0 flex items-center">
                        <img class="h-10 w-10 border-white/20" src="assets/logo.png" alt="Logo">
                    </div>
                </div>
                
                <div class="flex items-center">
                    <!-- Mobile menu button -->
                    <button id="mobile-menu-button" class="md:hidden inline-flex items-center justify-center p-2 rounded-md text-white hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-white">
                    </button>
                    
                    <!-- User dropdown -->
                    <div class="ml-3 relative">
                        <div>
                            <button type="button" class="bg-white/10 backdrop-blur-sm border border-white/20 text-white rounded-lg px-4 py-2 flex items-center text-sm font-medium hover:bg-white/20 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-blue-800" id="user-menu-button">
                                <i class="fas fa-user-circle mr-2"></i>
                                <span class="hidden sm:block">Administrador</span>
                                <i class="fas fa-chevron-down ml-2 text-xs"></i>
                            </button>
                        </div>
                        
                        <!-- Dropdown menu -->
                        <div class="origin-top-right absolute right-0 mt-2 w-48 rounded-md shadow-lg py-1 bg-white ring-1 ring-black ring-opacity-5 focus:outline-none hidden" id="user-menu">
                            <div class="border-t my-1"></div>
                             <a href="javascript:history.back()" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center">
                                Volver
                            </a>
                            <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center" id="logout-button">
                                <i class="fas fa-sign-out-alt mr-2 text-gray-500"></i>
                                Cerrar Sesión
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Mobile sidebar overlay -->
    <div id="mobile-overlay" class="fixed inset-0 bg-gray-900 bg-opacity-50 z-40 md:hidden hidden"></div>

    <div class="flex pt-16 min-h-screen">
        <!-- Sidebar - Visible en desktop, oculto en móviles por defecto -->
        <div class="sidebar w-64 fixed h-full z-30 md:translate-x-0">
            <?php include 'sidebar.php'; ?>
        </div>

        <!-- Main content -->
        <div class="flex-1 md:ml-64 min-h-screen">
            <div class="p-6">
                <h2 class="text-2xl font-bold text-gray-800 border-b-2 border-blue-500 pb-2 mb-6">Gestión de Cursos</h2>

                <!-- Mostrar mensajes de éxito/error -->
                <?php if (isset($_GET['success'])): ?>
                    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-md shadow-sm" role="alert">
                        <div class="flex justify-between items-center">
                            <div class="flex items-center">
                                <i class="fas fa-check-circle mr-2"></i>
                                <p>
                                    <?php
                                    $successMessages = [
                                        'curso_creado' => 'Curso creado correctamente',
                                        'curso_actualizado' => 'Curso actualizado correctamente',
                                        'curso_eliminado' => 'Curso eliminado correctamente'
                                    ];
                                    echo $successMessages[$_GET['success']] ?? 'Operación realizada con éxito';
                                    ?>
                                </p>
                            </div>
                            <button type="button" class="text-green-700 hover:text-green-900 close-alert">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-md shadow-sm" role="alert">
                        <div class="flex justify-between items-center">
                            <div class="flex items-center">
                                <i class="fas fa-exclamation-circle mr-2"></i>
                                <p>
                                    <?php
                                    $errorMessages = [
                                        'error_eliminar_curso' => 'Error al eliminar el curso',
                                        'id_no_proporcionado' => 'ID de curso no proporcionado',
                                        'error_actualizar_curso' => 'Error al actualizar el curso',
                                        'campo_obligatorio' => 'Faltan campos obligatorios',
                                        'tipo_imagen_no_valido' => 'Tipo de imagen no válido',
                                        'error_subir_imagen' => 'Error al subir la imagen',
                                        'error_basedatos' => 'Error en la base de datos'
                                    ];
                                    echo $errorMessages[$_GET['error']] ?? 'Error desconocido';
                                    ?>
                                </p>
                            </div>
                            <button type="button" class="text-red-700 hover:text-red-900 close-alert">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Header con botón crear curso -->
                <div class="flex justify-between items-center mb-6">
                    <div class="flex-1"></div>
                    <button class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors duration-200 flex items-center" data-bs-toggle="modal" data-bs-target="#crearCursoModal">
                        <i class="fas fa-plus mr-2"></i> Nuevo Curso
                    </button>
                </div>

                <!-- Filtros -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <div class="relative">
                        <input type="text" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Buscar curso..." id="busquedaCurso">
                        <button class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600" onclick="filtrarCursos()">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                    <div>
                        <select class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="filtroModalidad">
                            <option selected>Todas las modalidades</option>
                            <option>Presencial</option>
                            <option>Online</option>
                            <option>Mixto</option>
                        </select>
                    </div>
                    <div>
                        <select class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="filtroEstado">
                            <option selected>Todos los estados</option>
                            <option>Activo</option>
                            <option>Próximo</option>
                            <option>Finalizado</option>
                        </select>
                    </div>
                </div>

                <!-- Grid de cursos -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="contenedorCursos">
                    <?php foreach ($cursos as $curso): ?>
                        <?php
                        // Determinar clase de badge según estado
                        $badge_class = '';
                        switch ($curso['estado']) {
                            case 'activo':
                                $badge_class = 'bg-green-100 text-green-800';
                                break;
                            case 'proximo':
                                $badge_class = 'bg-yellow-100 text-yellow-800';
                                break;
                            case 'finalizado':
                                $badge_class = 'bg-gray-100 text-gray-800';
                                break;
                            case 'cancelado':
                                $badge_class = 'bg-red-100 text-red-800';
                                break;
                            default:
                                $badge_class = 'bg-gray-100 text-gray-800';
                        }

                        // Determinar icono según modalidad
                        $modalidad_icon = '';
                        switch ($curso['modalidad_nombre']) {
                            case 'Presencial':
                                $modalidad_icon = 'fa-chalkboard-teacher text-blue-500';
                                break;
                            case 'Online':
                                $modalidad_icon = 'fa-laptop text-purple-500';
                                break;
                            case 'Mixto':
                                $modalidad_icon = 'fa-blender-phone text-green-500';
                                break;
                            default:
                                $modalidad_icon = 'fa-book text-gray-500';
                        }
                        ?>
                        <div class="curso-card bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden card-curso">
                            <?php if (!empty($curso['imagen_url'])): ?>
                                <img src="<?php echo $curso['imagen_url']; ?>" class="w-full h-48 object-cover" alt="<?php echo $curso['titulo']; ?>">
                            <?php else: ?>
                                <img src="https://images.unsplash.com/photo-1581578021517-5d8ad8597852?ixlib=rb-4.0.3&ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&auto=format&fit=crop&w=1170&q=80"
                                    class="w-full h-48 object-cover" alt="<?php echo $curso['titulo']; ?>">
                            <?php endif; ?>
                            <div class="p-5">
                                <div class="flex justify-between items-start mb-3">
                                    <h4 class="curso-nombre font-bold text-gray-800 text-lg"><?php echo $curso['titulo']; ?></h4>
                                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full <?php echo $badge_class; ?> whitespace-nowrap ml-2">
                                        <?php echo ucfirst($curso['estado']); ?>
                                    </span>
                                </div>
                                
                                <p class="text-gray-600 text-sm mb-4 line-clamp-2"><?php echo $curso['descripcion']; ?></p>
                                
                                <div class="space-y-2 mb-4">
                                    <div class="flex items-center text-sm text-gray-600">
                                        <i class="fas fa-calendar-alt mr-2 text-blue-500"></i>
                                        <span><?php echo date('d/m/Y', strtotime($curso['fecha_inicio'])); ?> - <?php echo date('d/m/Y', strtotime($curso['fecha_fin'])); ?></span>
                                    </div>
                                    
                                    <div class="flex items-center text-sm text-gray-600">
                                        <i class="fas <?php echo $modalidad_icon; ?> mr-2"></i>
                                        <span><?php echo $curso['modalidad_nombre']; ?></span>
                                    </div>
                                    
                                    <div class="flex items-center text-sm text-gray-600">
                                        <i class="fas fa-users mr-2 text-green-500"></i>
                                        <span><?php echo $curso['inscritos']; ?> inscritos</span>
                                    </div>
                                </div>
                                
                                <div class="flex gap-2">
                                    <button class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-3 py-2 rounded-lg text-sm transition-colors duration-200 flex items-center justify-center" 
                                            onclick="cargarDatosEdicion(<?php echo $curso['id']; ?>)">
                                        <i class="fas fa-edit mr-1"></i> Editar
                                    </button>
                                    <button class="flex-1 bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded-lg text-sm transition-colors duration-200 flex items-center justify-center" 
                                            onclick="confirmarEliminacion(<?php echo $curso['id']; ?>, '<?php echo $curso['titulo']; ?>')">
                                        <i class="fas fa-trash mr-1"></i> Eliminar
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($cursos)): ?>
                        <div class="col-span-full text-center py-10">
                            <i class="fas fa-book-open text-gray-300 text-5xl mb-4"></i>
                            <p class="text-gray-500 text-lg">No hay cursos registrados</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Paginación -->
                <nav class="mt-8" aria-label="Page navigation">
                    <ul class="pagination justify-content-center" id="paginacionCursos"></ul>
                </nav>
            </div>
        </div>
    </div>

    <!-- Modal Crear Curso -->
    <div class="modal fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50" id="crearCursoModal">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-xl bg-white">
            <div class="flex justify-between items-center pb-3 border-b">
                <h3 class="text-xl font-bold text-gray-800">Crear Nuevo Curso</h3>
                <button type="button" class="close-modal text-gray-400 hover:text-gray-600 text-2xl">
                    &times;
                </button>
            </div>
            <form id="crearCursoForm" action="procesar_curso.php" method="POST" enctype="multipart/form-data">
                <div class="py-4">
                    <input type="hidden" name="accion" value="crear">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="nombreCurso" class="block text-sm font-medium text-gray-700 mb-1">Nombre del Curso</label>
                            <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="nombreCurso" name="titulo" required>
                        </div>
                        <div>
                            <label for="imagenCurso" class="block text-sm font-medium text-gray-700 mb-1">Imagen del Curso</label>
                            <input type="file" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="imagenCurso" name="imagen" accept="image/*">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="fechaInicio" class="block text-sm font-medium text-gray-700 mb-1">Fecha de Inicio</label>
                            <input type="date" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="fechaInicio" name="fecha_inicio" required>
                        </div>
                        <div>
                            <label for="fechaFin" class="block text-sm font-medium text-gray-700 mb-1">Fecha de Finalización</label>
                            <input type="date" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="fechaFin" name="fecha_fin" required>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="modalidad" class="block text-sm font-medium text-gray-700 mb-1">Modalidad</label>
                        <select class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="modalidad" name="modalidad_id" required>
                            <option value="">Seleccione una modalidad</option>
                            <?php
                            $stmt = $conn->prepare("SELECT * FROM modalidades");
                            $stmt->execute();
                            $modalidades = $stmt->fetchAll(PDO::FETCH_ASSOC);

                            foreach ($modalidades as $modalidad) {
                                echo "<option value=\"{$modalidad['id']}\">{$modalidad['nombre']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label for="descripcion" class="block text-sm font-medium text-gray-700 mb-1">Descripción del Curso</label>
                        <textarea class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="descripcion" name="descripcion" rows="3" required></textarea>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="cupo_maximo" class="block text-sm font-medium text-gray-700 mb-1">Cupo máximo</label>
                            <input type="number" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="cupo_maximo" name="cupo_maximo" min="1" required>
                        </div>
                        <div>
                            <label for="instructor" class="block text-sm font-medium text-gray-700 mb-1">Instructor</label>
                            <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="instructor" name="instructor">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="lugar" class="block text-sm font-medium text-gray-700 mb-1">Lugar</label>
                        <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="lugar" name="lugar">
                    </div>
                    <div class="mb-4">
                        <label for="contenido" class="block text-sm font-medium text-gray-700 mb-1">Material del Curso (Archivos)</label>
                        <input type="file" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="contenido" name="materiales[]" multiple>
                    </div>
                </div>
                <div class="flex justify-end pt-4 border-t">
                    <button type="button" class="close-modal mr-3 px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition-colors duration-200">
                        Cancelar
                    </button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors duration-200">
                        Crear Curso
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Editar Curso -->
    <div class="modal fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50" id="editarCursoModal">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-xl bg-white">
            <div class="flex justify-between items-center pb-3 border-b">
                <h3 class="text-xl font-bold text-gray-800">Editar Curso</h3>
                <button type="button" class="close-edit-modal text-gray-400 hover:text-gray-600 text-2xl">
                    &times;
                </button>
            </div>
            <form id="editarCursoForm" action="procesar_curso.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="accion" value="editar">
                    <input type="hidden" id="editCursoId" name="curso_id">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="editNombreCurso" class="block text-sm font-medium text-gray-700 mb-1">Nombre del Curso</label>
                            <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="editNombreCurso" name="titulo" required>
                        </div>
                        <div>
                            <label for="editImagenCurso" class="block text-sm font-medium text-gray-700 mb-1">Imagen del Curso</label>
                            <input type="file" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="editImagenCurso" name="imagen" accept="image/*">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="editFechaInicio" class="block text-sm font-medium text-gray-700 mb-1">Fecha de Inicio</label>
                            <input type="date" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="editFechaInicio" name="fecha_inicio" required>
                        </div>
                        <div>
                            <label for="editFechaFin" class="block text-sm font-medium text-gray-700 mb-1">Fecha de Finalización</label>
                            <input type="date" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="editFechaFin" name="fecha_fin" required>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="editModalidad" class="block text-sm font-medium text-gray-700 mb-1">Modalidad</label>
                        <select class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="editModalidad" name="modalidad_id" required>
                            <?php
                            foreach ($modalidades as $modalidad) {
                                echo "<option value=\"{$modalidad['id']}\">{$modalidad['nombre']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label for="editDescripcion" class="block text-sm font-medium text-gray-700 mb-1">Descripción del Curso</label>
                        <textarea class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="editDescripcion" name="descripcion" rows="3" required></textarea>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="editCupoMaximo" class="block text-sm font-medium text-gray-700 mb-1">Cupo máximo</label>
                            <input type="number" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="editCupoMaximo" name="cupo_maximo" min="1" required>
                        </div>
                        <div>
                            <label for="editInstructor" class="block text-sm font-medium text-gray-700 mb-1">Instructor</label>
                            <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="editInstructor" name="instructor">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="editLugar" class="block text-sm font-medium text-gray-700 mb-1">Lugar</label>
                        <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="editLugar" name="lugar">
                    </div>
                    <div class="mb-4">
                        <label for="editEstado" class="block text-sm font-medium text-gray-700 mb-1">Estado</label>
                        <select class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="editEstado" name="estado" required>
                            <option value="activo">Activo</option>
                            <option value="proximo">Próximo</option>
                            <option value="finalizado">Finalizado</option>
                            <option value="cancelado">Cancelado</option>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label for="editContenido" class="block text-sm font-medium text-gray-700 mb-1">Material del Curso (Archivos)</label>
                        <input type="file" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="editContenido" name="materiales[]" multiple>
                    </div>
                </div>
                <div class="flex justify-end pt-4 border-t">
                    <button type="button" class="close-edit-modal mr-3 px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition-colors duration-200">
                        Cancelar
                    </button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors duration-200">
                        Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Confirmación Eliminación -->
    <div class="modal fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50" id="confirmarEliminacionModal">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-1/2 lg:w-1/3 shadow-lg rounded-xl bg-white">
            <div class="text-center p-5">
                <div class="mb-4">
                    <i class="fas fa-exclamation-triangle text-yellow-500 text-6xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-3">Confirmar Eliminación</h3>
                <p class="mb-4 text-gray-600">¿Estás seguro de que deseas eliminar el curso: <strong id="nombreCursoEliminar"></strong>?</p>
                <p class="text-red-500 text-sm mb-6">Esta acción no se puede deshacer. También se eliminarán todas las inscripciones relacionadas a este curso.</p>
                <div class="flex justify-center gap-3">
                    <button type="button" class="close-eliminar-modal px-6 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition-colors duration-200">
                        Cancelar
                    </button>
                    <form id="formEliminarCurso" method="POST" action="procesar_curso.php">
                        <input type="hidden" name="accion" value="eliminar">
                        <input type="hidden" name="curso_id" id="cursoIdEliminar">
                        <button type="submit" class="px-6 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors duration-200">
                            Eliminar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de confirmación para cerrar sesión -->
    <div class="modal fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50" id="logoutModal">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-1/2 lg:w-1/3 shadow-lg rounded-xl bg-white">
            <div class="text-center p-5">
                <div class="mb-4">
                    <i class="fas fa-sign-out-alt text-yellow-500 text-6xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-3">¿Está seguro que desea cerrar sesión?</h3>
                <p class="mb-6 text-gray-600">Será redirigido a la página de inicio de sesión.</p>
                <div class="flex justify-center gap-3">
                    <button type="button" class="close-logout px-6 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition-colors duration-200">
                        Cancelar
                    </button>
                    <a href="index.php" class="px-6 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition-colors duration-200">
                        Sí, Cerrar Sesión
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Mobile menu functionality
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuButton = document.getElementById('mobile-menu-button');
            const sidebar = document.querySelector('.sidebar');
            const mobileOverlay = document.getElementById('mobile-overlay');
            
            if (mobileMenuButton) {
                mobileMenuButton.addEventListener('click', function() {
                    sidebar.classList.toggle('active');
                    mobileOverlay.classList.toggle('hidden');
                });
            }
            
            if (mobileOverlay) {
                mobileOverlay.addEventListener('click', function() {
                    sidebar.classList.remove('active');
                    mobileOverlay.classList.add('hidden');
                });
            }
            
            // User dropdown functionality
            const userMenuButton = document.getElementById('user-menu-button');
            const userMenu = document.getElementById('user-menu');
            
            if (userMenuButton && userMenu) {
                userMenuButton.addEventListener('click', function() {
                    userMenu.classList.toggle('hidden');
                });
                
                // Close dropdown when clicking outside
                document.addEventListener('click', function(event) {
                    if (!userMenuButton.contains(event.target) && !userMenu.contains(event.target)) {
                        userMenu.classList.add('hidden');
                    }
                });
            }
            
            // Logout modal
            const logoutButton = document.getElementById('logout-button');
            const logoutModal = document.getElementById('logoutModal');
            const closeLogoutButtons = document.querySelectorAll('.close-logout');
            
            if (logoutButton && logoutModal) {
                logoutButton.addEventListener('click', function(e) {
                    e.preventDefault();
                    logoutModal.classList.remove('hidden');
                });
            }
            
            if (closeLogoutButtons) {
                closeLogoutButtons.forEach(button => {
                    button.addEventListener('click', function() {
                        logoutModal.classList.add('hidden');
                    });
                });
            }
            
            // Close modals when clicking outside
            window.addEventListener('click', function(event) {
                const modals = document.querySelectorAll('.modal');
                modals.forEach(modal => {
                    if (event.target === modal) {
                        modal.classList.add('hidden');
                    }
                });
            });
            
            // Close alert messages
            const closeAlertButtons = document.querySelectorAll('.close-alert');
            closeAlertButtons.forEach(button => {
                button.addEventListener('click', function() {
                    this.closest('.bg-green-100, .bg-red-100').style.display = 'none';
                });
            });
            
            // Modal functionality for crear curso
            const crearCursoModal = document.getElementById('crearCursoModal');
            const closeModalButtons = document.querySelectorAll('.close-modal');
            
            closeModalButtons.forEach(button => {
                button.addEventListener('click', function() {
                    crearCursoModal.classList.add('hidden');
                });
            });
            
            // Modal functionality for editar curso
            const editarCursoModal = document.getElementById('editarCursoModal');
            const closeEditModalButtons = document.querySelectorAll('.close-edit-modal');
            
            closeEditModalButtons.forEach(button => {
                button.addEventListener('click', function() {
                    editarCursoModal.classList.add('hidden');
                });
            });
            
            // Modal functionality for eliminar curso
            const eliminarModal = document.getElementById('confirmarEliminacionModal');
            const closeEliminarButtons = document.querySelectorAll('.close-eliminar-modal');
            
            closeEliminarButtons.forEach(button => {
                button.addEventListener('click', function() {
                    eliminarModal.classList.add('hidden');
                });
            });
            
            // Show crear curso modal
            const crearCursoBtn = document.querySelector('[data-bs-target="#crearCursoModal"]');
            if (crearCursoBtn) {
                crearCursoBtn.addEventListener('click', function() {
                    crearCursoModal.classList.remove('hidden');
                });
            }
            
            // Form validation
            const crearCursoForm = document.getElementById('crearCursoForm');
            if (crearCursoForm) {
                crearCursoForm.addEventListener('submit', function(e) {
                    const fechaInicio = document.getElementById('fechaInicio').value;
                    const fechaFin = document.getElementById('fechaFin').value;
                    
                    if (fechaInicio && fechaFin && new Date(fechaInicio) > new Date(fechaFin)) {
                        e.preventDefault();
                        alert('La fecha de inicio no puede ser posterior a la fecha de fin.');
                    }
                });
            }
            
            const editarCursoForm = document.getElementById('editarCursoForm');
            if (editarCursoForm) {
                editarCursoForm.addEventListener('submit', function(e) {
                    const fechaInicio = document.getElementById('editFechaInicio').value;
                    const fechaFin = document.getElementById('editFechaFin').value;
                    
                    if (fechaInicio && fechaFin && new Date(fechaInicio) > new Date(fechaFin)) {
                        e.preventDefault();
                        alert('La fecha de inicio no puede ser posterior a la fecha de fin.');
                    }
                });
            }
        });
        
        // Function to load course data for editing
        function cargarDatosEdicion(cursoId) {
            fetch(`obtener_curso.php?id=${cursoId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('editCursoId').value = data.curso.id;
                        document.getElementById('editNombreCurso').value = data.curso.titulo;
                        document.getElementById('editFechaInicio').value = data.curso.fecha_inicio;
                        document.getElementById('editFechaFin').value = data.curso.fecha_fin;
                        document.getElementById('editModalidad').value = data.curso.modalidad_id;
                        document.getElementById('editDescripcion').value = data.curso.descripcion;
                        document.getElementById('editCupoMaximo').value = data.curso.cupo_maximo;
                        document.getElementById('editInstructor').value = data.curso.instructor || '';
                        document.getElementById('editLugar').value = data.curso.lugar || '';
                        document.getElementById('editEstado').value = data.curso.estado;
                        
                        document.getElementById('editarCursoModal').classList.remove('hidden');
                    } else {
                        alert('Error al cargar los datos del curso');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los datos del curso');
                });
        }
        
        // Function to confirm course deletion
        function confirmarEliminacion(cursoId, nombreCurso) {
            document.getElementById('cursoIdEliminar').value = cursoId;
            document.getElementById('nombreCursoEliminar').textContent = nombreCurso;
            document.getElementById('confirmarEliminacionModal').classList.remove('hidden');
        }
        
        // Function to filter courses
        function filtrarCursos() {
            const busqueda = document.getElementById('busquedaCurso').value.toLowerCase();
            const modalidad = document.getElementById('filtroModalidad').value;
            const estado = document.getElementById('filtroEstado').value;
            
            const cards = document.querySelectorAll('.card-curso');
            
            cards.forEach(card => {
                const nombre = card.querySelector('.curso-nombre').textContent.toLowerCase();
                const modalidadCard = card.querySelector('.fa-chalkboard-teacher, .fa-laptop, .fa-blender-phone').parentElement.textContent.trim();
                const estadoCard = card.querySelector('.bg-green-100, .bg-yellow-100, .bg-gray-100, .bg-red-100').textContent.toLowerCase();
                
                const coincideBusqueda = nombre.includes(busqueda);
                const coincideModalidad = modalidad === 'Todas las modalidades' || modalidadCard === modalidad;
                const coincideEstado = estado === 'Todos los estados' || estadoCard === estado.toLowerCase();
                
                if (coincideBusqueda && coincideModalidad && coincideEstado) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }
        
        // Add event listeners for filters
        document.getElementById('busquedaCurso').addEventListener('input', filtrarCursos);
        document.getElementById('filtroModalidad').addEventListener('change', filtrarCursos);
        document.getElementById('filtroEstado').addEventListener('change', filtrarCursos);
    </script>
</body>
</html>