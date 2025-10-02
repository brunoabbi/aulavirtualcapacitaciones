<?php
require_once 'auth_check.php';
checkAdmin(); // Solo administradores pueden acceder a esta página

// Obtener estadísticas desde la base de datos
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

// Verificar si la conexión se estableció correctamente
if (!$conn) {
    die("Error: No se pudo conectar a la base de datos.");
}

try {
    // Obtener cantidad de cursos activos
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM cursos WHERE estado = 'activo'");
    $stmt->execute();
    $cursos_activos = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Obtener cantidad de personal registrado
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM personal_policial WHERE estado = 'activo'");
    $stmt->execute();
    $personal_registrado = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Obtener cantidad de cursos completados
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT curso_id) as total FROM inscripciones WHERE estado = 'completado'");
    $stmt->execute();
    $cursos_completados = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Obtener cursos recientes
    $stmt = $conn->prepare("
        SELECT c.*, m.nombre as modalidad_nombre, COUNT(i.id) as inscritos 
        FROM cursos c 
        LEFT JOIN modalidades m ON c.modalidad_id = m.id 
        LEFT JOIN inscripciones i ON c.id = i.curso_id 
        GROUP BY c.id 
        ORDER BY c.fecha_creacion DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $cursos_recientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $cursos_activos = 0;
    $personal_registrado = 0;
    $cursos_completados = 0;
    $cursos_recientes = [];
    error_log("Error al obtener estadísticas: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración</title>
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
                            <!-- <a href="perfil.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center">
                                <i class="fas fa-user mr-2 text-gray-500"></i>
                                Mi Perfil
                            </a>
                            <a href="configuracion.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center">
                                <i class="fas fa-cog mr-2 text-gray-500"></i>
                                Configuración
                            </a> -->
                            <div class="border-t my-1"></div>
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
                <h2 class="text-2xl font-bold text-gray-800 border-b-2 border-blue-500 pb-2 mb-6">Panel de Administración</h2>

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
                                        'metodo_no_permitido' => 'Método no permitido',
                                        'accion_no_especificada' => 'Acción no especificada',
                                        'campo_obligatorio' => 'Faltan campos obligatorios',
                                        'error_crear_curso' => 'Error al crear el curso',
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

                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <div class="stat-card bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-xl shadow-lg overflow-hidden">
                        <div class="p-6">
                            <div class="flex justify-between items-center">
                                <div>
                                    <p class="text-blue-100 text-sm font-medium">Cursos Activos</p>
                                    <h3 class="text-3xl font-bold mt-1"><?php echo $cursos_activos; ?></h3>
                                </div>
                                <div class="bg-white/20 p-3 rounded-full">
                                    <i class="fas fa-book text-2xl"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-gradient-to-r from-green-500 to-green-600 text-white rounded-xl shadow-lg overflow-hidden">
                        <div class="p-6">
                            <div class="flex justify-between items-center">
                                <div>
                                    <p class="text-green-100 text-sm font-medium">Personal Registrado</p>
                                    <h3 class="text-3xl font-bold mt-1"><?php echo $personal_registrado; ?></h3>
                                </div>
                                <div class="bg-white/20 p-3 rounded-full">
                                    <i class="fas fa-users text-2xl"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-gradient-to-r from-cyan-500 to-cyan-600 text-white rounded-xl shadow-lg overflow-hidden">
                        <div class="p-6">
                            <div class="flex justify-between items-center">
                                <div>
                                    <p class="text-cyan-100 text-sm font-medium">Cursos Completados</p>
                                    <h3 class="text-3xl font-bold mt-1"><?php echo $cursos_completados; ?></h3>
                                </div>
                                <div class="bg-white/20 p-3 rounded-full">
                                    <i class="fas fa-check-circle text-2xl"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="bg-white rounded-xl shadow-md mb-8 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-800">Acciones Rápidas</h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <a href="#" class="curso-card bg-white border border-blue-200 rounded-lg p-4 text-center hover:bg-blue-50 transition-all duration-200 block" id="crear-curso-btn">
                                <div class="bg-blue-100 p-3 rounded-full w-12 h-12 mx-auto mb-3 flex items-center justify-center">
                                    <i class="fas fa-plus-circle text-blue-600 text-xl"></i>
                                </div>
                                <span class="text-blue-700 font-medium">Crear Nuevo Curso</span>
                            </a>
                            
                            <a href="personal.php" class="curso-card bg-white border border-green-200 rounded-lg p-4 text-center hover:bg-green-50 transition-all duration-200 block">
                                <div class="bg-green-100 p-3 rounded-full w-12 h-12 mx-auto mb-3 flex items-center justify-center">
                                    <i class="fas fa-file-excel text-green-600 text-xl"></i>
                                </div>
                                <span class="text-green-700 font-medium">Cargar Personal</span>
                            </a>
                            
                            <a href="historial.php" class="curso-card bg-white border border-cyan-200 rounded-lg p-4 text-center hover:bg-cyan-50 transition-all duration-200 block">
                                <div class="bg-cyan-100 p-3 rounded-full w-12 h-12 mx-auto mb-3 flex items-center justify-center">
                                    <i class="fas fa-search text-cyan-600 text-xl"></i>
                                </div>
                                <span class="text-cyan-700 font-medium">Buscar Historial</span>
                            </a>
                            
                            <a href="cursos.php" class="curso-card bg-white border border-gray-200 rounded-lg p-4 text-center hover:bg-gray-50 transition-all duration-200 block">
                                <div class="bg-gray-100 p-3 rounded-full w-12 h-12 mx-auto mb-3 flex items-center justify-center">
                                    <i class="fas fa-chart-bar text-gray-600 text-xl"></i>
                                </div>
                                <span class="text-gray-700 font-medium">Gestionar Cursos</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Recent Courses - Cards Layout -->
                <div class="bg-white rounded-xl shadow-md overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                        <h3 class="text-lg font-semibold text-gray-800">Cursos Recientes</h3>
                        <a href="cursos.php" class="text-sm bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors duration-200">
                            Ver Todos
                        </a>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            <?php foreach ($cursos_recientes as $curso): ?>
                                <?php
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
                                ?>
                                <div class="curso-card bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                                    <div class="p-5">
                                        <div class="flex justify-between items-start mb-3">
                                            <h4 class="curso-nombre font-bold text-gray-800 text-lg"><?php echo $curso['titulo']; ?></h4>
                                            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full <?php echo $badge_class; ?> whitespace-nowrap ml-2">
                                                <?php echo ucfirst($curso['estado']); ?>
                                            </span>
                                        </div>
                                        
                                        <div class="space-y-3 mb-4">
                                            <div class="flex items-center text-sm text-gray-600">
                                                <i class="fas fa-calendar-alt mr-2 text-blue-500"></i>
                                                <span><?php echo date('d/m/Y', strtotime($curso['fecha_inicio'])); ?> - <?php echo date('d/m/Y', strtotime($curso['fecha_fin'])); ?></span>
                                            </div>
                                            
                                            <div class="flex items-center text-sm text-gray-600">
                                                <i class="fas fa-laptop mr-2 text-purple-500"></i>
                                                <span><?php echo $curso['modalidad_nombre']; ?></span>
                                            </div>
                                            
                                            <div class="flex items-center text-sm text-gray-600">
                                                <i class="fas fa-users mr-2 text-green-500"></i>
                                                <span><?php echo $curso['inscritos']; ?> inscritos</span>
                                            </div>
                                        </div>
                                        
                                        <div class="pt-4 border-t border-gray-100 flex justify-between items-center">
                                            <span class="text-xs text-gray-500">Creado: <?php echo date('d/m/Y', strtotime($curso['fecha_creacion'])); ?></span>
                                            <button class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                                Ver detalles
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <?php if (empty($cursos_recientes)): ?>
                                <div class="col-span-full text-center py-10">
                                    <i class="fas fa-book-open text-gray-300 text-5xl mb-4"></i>
                                    <p class="text-gray-500 text-lg">No hay cursos registrados</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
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

    <!-- Modal de confirmación -->
    <div class="modal fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50" id="confirmacionModal">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-1/2 lg:w-1/3 shadow-lg rounded-xl bg-white">
            <div class="text-center p-5">
                <div class="mb-4">
                    <i class="fas fa-check-circle text-green-500 text-6xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-3">¡Curso cargado con éxito!</h3>
                <p class="mb-6 text-gray-600">El curso ha sido creado correctamente en el sistema.</p>
                <button type="button" class="close-confirmacion px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors duration-200">
                    Aceptar
                </button>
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
                    <a href="logout.php" class="px-6 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition-colors duration-200">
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
            
            // User dropdown functionality - CORREGIDO
            const userMenuButton = document.getElementById('user-menu-button');
            const userMenu = document.getElementById('user-menu');
            
            if (userMenuButton && userMenu) {
                userMenuButton.addEventListener('click', function(e) {
                    e.stopPropagation();
                    userMenu.classList.toggle('hidden');
                });
                
                // Close dropdown when clicking outside
                document.addEventListener('click', function(event) {
                    if (!userMenuButton.contains(event.target) && !userMenu.contains(event.target)) {
                        userMenu.classList.add('hidden');
                    }
                });
            }
            
            // Logout button functionality
            const logoutButton = document.getElementById('logout-button');
            if (logoutButton) {
                logoutButton.addEventListener('click', function(e) {
                    e.preventDefault();
                    document.getElementById('logoutModal').classList.remove('hidden');
                    // Close user menu
                    if (userMenu) {
                        userMenu.classList.add('hidden');
                    }
                });
            }
            
            // Modal functionality
            const crearCursoModal = document.getElementById('crearCursoModal');
            const confirmacionModal = document.getElementById('confirmacionModal');
            const logoutModal = document.getElementById('logoutModal');
            
            // Open crear curso modal
            const crearCursoBtn = document.getElementById('crear-curso-btn');
            if (crearCursoBtn) {
                crearCursoBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    crearCursoModal.classList.remove('hidden');
                });
            }
            
            // Close modals
            document.querySelectorAll('.close-modal').forEach(button => {
                button.addEventListener('click', function() {
                    crearCursoModal.classList.add('hidden');
                });
            });
            
            document.querySelectorAll('.close-confirmacion').forEach(button => {
                button.addEventListener('click', function() {
                    confirmacionModal.classList.add('hidden');
                });
            });
            
            document.querySelectorAll('.close-logout').forEach(button => {
                button.addEventListener('click', function() {
                    logoutModal.classList.add('hidden');
                });
            });
            
            // Close alerts
            document.querySelectorAll('.close-alert').forEach(button => {
                button.addEventListener('click', function() {
                    this.closest('.bg-green-100, .bg-red-100').style.display = 'none';
                });
            });
            
            // Close modals when clicking outside
            [crearCursoModal, confirmacionModal, logoutModal].forEach(modal => {
                if (modal) {
                    modal.addEventListener('click', function(event) {
                        if (event.target === modal) {
                            modal.classList.add('hidden');
                        }
                    });
                }
            });
            
            // Show confirmation modal if success parameter exists
            const urlParams = new URLSearchParams(window.location.search);
            const success = urlParams.get('success');
            
            if (success === 'curso_creado') {
                confirmacionModal.classList.remove('hidden');
                
                // Clean URL parameters
                const url = new URL(window.location);
                url.searchParams.delete('success');
                window.history.replaceState({}, '', url);
            }
        });

        function showAlert(message, type = 'success') {
            // Create alert element
            const alertDiv = document.createElement('div');
            alertDiv.className = `fixed top-5 right-5 z-50 p-4 rounded-lg shadow-lg min-w-80 ${
                type === 'success' ? 'bg-green-100 border-l-4 border-green-500 text-green-700' : 
                'bg-red-100 border-l-4 border-red-500 text-red-700'
            }`;
            alertDiv.innerHTML = `
                <div class="flex items-center">
                    ${type === 'success' ? '<i class="fas fa-check-circle mr-2"></i>' : '<i class="fas fa-exclamation-circle mr-2"></i>'}
                    <span>${message}</span>
                    <button type="button" class="ml-auto text-gray-500 hover:text-gray-700 close-alert">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            
            // Add to document body
            document.body.appendChild(alertDiv);
            
            // Add event listener to close button
            alertDiv.querySelector('.close-alert').addEventListener('click', function() {
                alertDiv.remove();
            });
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.parentNode.removeChild(alertDiv);
                }
            }, 5000);
        }
    </script>
</body>

</html>