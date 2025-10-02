<?php
require_once 'auth_check.php';
checkAdmin(); // Solo administradores pueden acceder a esta página

// Obtener datos del historial desde la base de datos
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

try {
    // Obtener historial de cursos
    $stmt = $conn->prepare("
        SELECT c.id, c.titulo, c.fecha_inicio, c.fecha_fin, m.nombre as modalidad, 
               COUNT(i.id) as total_inscritos,
               SUM(CASE WHEN i.estado = 'completado' THEN 1 ELSE 0 END) as completados,
               SUM(CASE WHEN i.estado = 'abandonado' THEN 1 ELSE 0 END) as abandonados
        FROM cursos c 
        LEFT JOIN modalidades m ON c.modalidad_id = m.id 
        LEFT JOIN inscripciones i ON c.id = i.curso_id 
        GROUP BY c.id 
        ORDER BY c.fecha_inicio DESC
    ");
    $stmt->execute();
    $historial_cursos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $historial_cursos = [];
    error_log("Error al obtener historial: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Cursos</title>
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
                width: 280px;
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

        /* Estilos para tablas responsive */
        .table-responsive {
            border-radius: 0.75rem;
            overflow: hidden;
            overflow-x: auto;
        }
        
        .table th {
            background-color: #f8fafc;
            font-weight: 600;
            color: #374151;
            border-bottom: 2px solid #e5e7eb;
            white-space: nowrap;
        }
        
        .table td {
            border-color: #f1f5f9;
        }
        
        .table tbody tr:hover {
            background-color: #f8fafc;
        }

        /* Estilos para cards en móviles */
        @media (max-width: 768px) {
            .mobile-card {
                border: 1px solid #e5e7eb;
                border-radius: 0.75rem;
                padding: 1rem;
                margin-bottom: 1rem;
                background: white;
                box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            }
            
            .mobile-card-header {
                border-bottom: 1px solid #f1f5f9;
                padding-bottom: 0.75rem;
                margin-bottom: 0.75rem;
            }
            
            .mobile-stats {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 0.5rem;
                margin: 0.75rem 0;
            }
            
            .mobile-stat-item {
                text-align: center;
                padding: 0.5rem;
                border-radius: 0.5rem;
                background: #f8fafc;
            }
            
            .mobile-actions {
                display: flex;
                gap: 0.5rem;
                justify-content: center;
                margin-top: 0.75rem;
            }
        }

        /* Mejoras para modales en móviles */
        @media (max-width: 768px) {
            .modal-content {
                margin: 1rem;
                width: calc(100% - 2rem);
            }
            
            .mobile-modal-grid {
                grid-template-columns: 1fr;
            }
            
            .mobile-modal-stats {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        /* Scroll suave para móviles */
        .mobile-scroll {
            -webkit-overflow-scrolling: touch;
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
                        <span class="ml-3 text-white font-semibold hidden sm:block">Sistema Cursos</span>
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
                            <a href="logout.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center" id="logout-button">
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
        <div class="flex-1 md:ml-64 min-h-screen w-full">
            <div class="p-4 md:p-6">
                <!-- Header móvil -->
                <div class="flex items-center justify-between mb-4 md:mb-6">
                    <h2 class="text-xl md:text-2xl font-bold text-gray-800">Historial de Cursos</h2>
                    <div class="md:hidden">
                        <button id="mobile-filter-button" class="bg-blue-600 text-white p-2 rounded-lg">
                            <i class="fas fa-filter"></i>
                        </button>
                    </div>
                </div>

                <!-- Filtros - Versión móvil colapsable -->
                <div class="bg-white rounded-xl shadow-md mb-4 md:mb-6 p-4 md:p-6" id="filtros-container">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3 md:gap-4">
                        <div class="relative">
                            <input type="text" class="w-full px-4 py-2 pl-10 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm md:text-base" 
                                   placeholder="Buscar curso..." id="busquedaCurso">
                            <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        </div>
                        <div>
                            <select class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm md:text-base" id="filtroEstado">
                                <option selected>Todos los estados</option>
                                <option>Activo</option>
                                <option>Finalizado</option>
                                <option>Cancelado</option>
                            </select>
                        </div>
                        <div>
                            <select class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm md:text-base" id="filtroModalidad">
                                <option selected>Todas las modalidades</option>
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
                        <div>
                            <button class="w-full bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors duration-200 flex items-center justify-center text-sm md:text-base" 
                                    onclick="aplicarFiltros()">
                                <i class="fas fa-filter mr-2"></i> <span class="hidden sm:inline">Filtrar</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Tabla de historial - Versión desktop -->
                <div class="hidden md:block bg-white rounded-xl shadow-md overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-800">Cursos Realizados</h3>
                    </div>
                    <div class="p-6">
                        <div class="table-responsive mobile-scroll">
                            <table class="w-full min-w-full" id="tablaHistorial">
                                <thead>
                                    <tr class="bg-gray-50">
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Curso</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fecha</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Modalidad</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Inscritos</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Completados</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Abandonados</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($historial_cursos as $curso): ?>
                                        <tr class="hover:bg-gray-50 transition-colors duration-150">
                                            <td class="px-4 py-4">
                                                <div class="text-sm font-medium text-gray-900"><?php echo $curso['titulo']; ?></div>
                                            </td>
                                            <td class="px-4 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900"><?php echo date('d/m/Y', strtotime($curso['fecha_inicio'])); ?></div>
                                                <div class="text-sm text-gray-500"><?php echo date('d/m/Y', strtotime($curso['fecha_fin'])); ?></div>
                                            </td>
                                            <td class="px-4 py-4 whitespace-nowrap">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                    <?php echo $curso['modalidad']; ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900 text-center">
                                                <?php echo $curso['total_inscritos']; ?>
                                            </td>
                                            <td class="px-4 py-4 whitespace-nowrap text-sm text-green-600 font-medium text-center">
                                                <?php echo $curso['completados']; ?>
                                            </td>
                                            <td class="px-4 py-4 whitespace-nowrap text-sm text-red-600 font-medium text-center">
                                                <?php echo $curso['abandonados']; ?>
                                            </td>
                                            <td class="px-4 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex space-x-2 justify-center">
                                                    <button class="text-blue-600 hover:text-blue-900 transition-colors duration-200 p-1" 
                                                            onclick="verDetallesCurso('<?php echo $curso['titulo']; ?>')"
                                                            title="Ver detalles">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <button class="text-green-600 hover:text-green-900 transition-colors duration-200 p-1" 
                                                            onclick="generarReporte(<?php echo $curso['id']; ?>)"
                                                            title="Descargar reporte">
                                                        <i class="fas fa-download"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    
                                    <?php if (empty($historial_cursos)): ?>
                                        <tr>
                                            <td colspan="7" class="px-6 py-8 text-center">
                                                <i class="fas fa-inbox text-gray-300 text-4xl md:text-5xl mb-3 md:mb-4"></i>
                                                <p class="text-gray-500 text-base md:text-lg">No hay cursos en el historial</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Paginación -->
                        <nav class="mt-6 flex items-center justify-between" aria-label="Pagination">
                            <div class="hidden sm:block">
                                <p class="text-sm text-gray-700">
                                    Mostrando
                                    <span class="font-medium">1</span>
                                    a
                                    <span class="font-medium">10</span>
                                    de
                                    <span class="font-medium"><?php echo count($historial_cursos); ?></span>
                                    resultados
                                </p>
                            </div>
                            <div class="flex-1 flex justify-between sm:justify-end space-x-2">
                                <button class="relative inline-flex items-center px-3 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                                    <i class="fas fa-chevron-left mr-1"></i>
                                    <span class="hidden sm:inline">Anterior</span>
                                </button>
                                <button class="relative inline-flex items-center px-3 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                                    <span class="hidden sm:inline">Siguiente</span>
                                    <i class="fas fa-chevron-right ml-1"></i>
                                </button>
                            </div>
                        </nav>
                    </div>
                </div>

                <!-- Versión móvil - Cards -->
                <div class="md:hidden space-y-3" id="mobile-cards">
                    <?php foreach ($historial_cursos as $curso): ?>
                        <div class="mobile-card">
                            <div class="mobile-card-header">
                                <h3 class="font-semibold text-gray-800 text-sm"><?php echo $curso['titulo']; ?></h3>
                                <div class="flex items-center justify-between mt-1">
                                    <span class="text-xs text-gray-500">
                                        <?php echo date('d/m/Y', strtotime($curso['fecha_inicio'])); ?> - <?php echo date('d/m/Y', strtotime($curso['fecha_fin'])); ?>
                                    </span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        <?php echo $curso['modalidad']; ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="mobile-stats">
                                <div class="mobile-stat-item">
                                    <div class="text-lg font-bold text-gray-700"><?php echo $curso['total_inscritos']; ?></div>
                                    <div class="text-xs text-gray-500">Inscritos</div>
                                </div>
                                <div class="mobile-stat-item">
                                    <div class="text-lg font-bold text-green-600"><?php echo $curso['completados']; ?></div>
                                    <div class="text-xs text-green-500">Completados</div>
                                </div>
                                <div class="mobile-stat-item">
                                    <div class="text-lg font-bold text-red-600"><?php echo $curso['abandonados']; ?></div>
                                    <div class="text-xs text-red-500">Abandonados</div>
                                </div>
                            </div>
                            
                            <div class="mobile-actions">
                                <button class="bg-blue-600 text-white px-3 py-2 rounded-lg text-sm flex items-center"
                                        onclick="verDetallesCurso('<?php echo $curso['titulo']; ?>')">
                                    <i class="fas fa-eye mr-1"></i>
                                    Ver
                                </button>
                                <button class="bg-green-600 text-white px-3 py-2 rounded-lg text-sm flex items-center"
                                        onclick="generarReporte(<?php echo $curso['id']; ?>)">
                                    <i class="fas fa-download mr-1"></i>
                                    Reporte
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($historial_cursos)): ?>
                        <div class="mobile-card text-center py-8">
                            <i class="fas fa-inbox text-gray-300 text-4xl mb-3"></i>
                            <p class="text-gray-500">No hay cursos en el historial</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detalles Curso - Optimizado para móviles -->
    <div class="modal fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50 mobile-scroll" id="detallesCursoModal">
        <div class="relative top-4 md:top-20 mx-auto p-4 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-xl bg-white max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center pb-3 border-b sticky top-0 bg-white z-10">
                <h3 class="text-lg md:text-xl font-bold text-gray-800" id="tituloDetallesCurso">Detalles del Curso</h3>
                <button type="button" class="close-detalles-modal text-gray-400 hover:text-gray-600 text-2xl">
                    &times;
                </button>
            </div>
            <div class="py-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6 mb-4 md:mb-6 mobile-modal-grid">
                    <div>
                        <h4 class="text-base md:text-lg font-semibold text-gray-800 mb-3 md:mb-4">Información del Curso</h4>
                        <div class="space-y-2 md:space-y-3">
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-500">Fecha de Inicio:</span>
                                <span class="text-sm text-gray-900" id="detalleFechaInicio"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-500">Fecha de Fin:</span>
                                <span class="text-sm text-gray-900" id="detalleFechaFin"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-500">Modalidad:</span>
                                <span class="text-sm text-gray-900" id="detalleModalidad"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-500">Instructor:</span>
                                <span class="text-sm text-gray-900" id="detalleInstructor"></span>
                            </div>
                        </div>
                    </div>
                    <div>
                        <h4 class="text-base md:text-lg font-semibold text-gray-800 mb-3 md:mb-4">Estadísticas</h4>
                        <div class="grid grid-cols-3 gap-2 md:gap-4 text-center mobile-modal-stats">
                            <div class="bg-blue-50 rounded-lg p-3 md:p-4">
                                <div class="text-xl md:text-2xl font-bold text-blue-600" id="detalleTotalInscritos">0</div>
                                <div class="text-xs md:text-sm text-blue-500 mt-1">Inscritos</div>
                            </div>
                            <div class="bg-green-50 rounded-lg p-3 md:p-4">
                                <div class="text-xl md:text-2xl font-bold text-green-600" id="detalleCompletados">0</div>
                                <div class="text-xs md:text-sm text-green-500 mt-1">Completados</div>
                            </div>
                            <div class="bg-red-50 rounded-lg p-3 md:p-4">
                                <div class="text-xl md:text-2xl font-bold text-red-600" id="detalleAbandonados">0</div>
                                <div class="text-xs md:text-sm text-red-500 mt-1">Abandonados</div>
                            </div>
                        </div>
                    </div>
                </div>

                <h4 class="text-base md:text-lg font-semibold text-gray-800 mb-3 md:mb-4">Lista de Participantes</h4>
                <div class="bg-gray-50 rounded-lg p-3 md:p-4">
                    <div class="table-responsive mobile-scroll">
                        <table class="w-full min-w-full">
                            <thead>
                                <tr class="bg-gray-100">
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">DNI</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nombre</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Unidad</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Calificación</th>
                                </tr>
                            </thead>
                            <tbody id="tablaParticipantes" class="bg-white divide-y divide-gray-200">
                                <!-- Los participantes se cargarán aquí dinámicamente -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="flex justify-end pt-4 border-t sticky bottom-0 bg-white">
                <button type="button" class="close-detalles-modal px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition-colors duration-200 text-sm md:text-base">
                    Cerrar
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de confirmación para cerrar sesión -->
    <div class="modal fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50" id="logoutModal">
        <div class="relative top-4 md:top-20 mx-auto p-4 border w-11/12 md:w-1/2 lg:w-1/3 shadow-lg rounded-xl bg-white">
            <div class="text-center p-4 md:p-5">
                <div class="mb-3 md:mb-4">
                    <i class="fas fa-sign-out-alt text-yellow-500 text-4xl md:text-6xl"></i>
                </div>
                <h3 class="text-xl md:text-2xl font-bold text-gray-800 mb-2 md:mb-3">¿Cerrar sesión?</h3>
                <p class="mb-4 md:mb-6 text-gray-600 text-sm md:text-base">Será redirigido a la página de inicio de sesión.</p>
                <div class="flex justify-center gap-2 md:gap-3">
                    <button type="button" class="close-logout px-4 md:px-6 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition-colors duration-200 text-sm md:text-base">
                        Cancelar
                    </button>
                    <a href="logout.php" class="px-4 md:px-6 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition-colors duration-200 text-sm md:text-base">
                        Sí, Cerrar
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
            
            // Toggle filtros en móvil
            const mobileFilterButton = document.getElementById('mobile-filter-button');
            const filtrosContainer = document.getElementById('filtros-container');
            
            if (mobileFilterButton && filtrosContainer) {
                let filtrosVisible = false;
                mobileFilterButton.addEventListener('click', function() {
                    filtrosVisible = !filtrosVisible;
                    if (filtrosVisible) {
                        filtrosContainer.classList.remove('hidden');
                        mobileFilterButton.innerHTML = '<i class="fas fa-times"></i>';
                    } else {
                        filtrosContainer.classList.add('hidden');
                        mobileFilterButton.innerHTML = '<i class="fas fa-filter"></i>';
                    }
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
            
            // Modal functionality for detalles curso
            const detallesModal = document.getElementById('detallesCursoModal');
            const closeDetallesButtons = document.querySelectorAll('.close-detalles-modal');
            
            closeDetallesButtons.forEach(button => {
                button.addEventListener('click', function() {
                    detallesModal.classList.add('hidden');
                });
            });
            
            // Close modals when clicking outside
            window.addEventListener('click', function(event) {
                const modals = document.querySelectorAll('.modal');
                modals.forEach(modal => {
                    if (event.target === modal) {
                        modal.classList.add('hidden');
                    }
                });
            });

            // Ocultar filtros por defecto en móviles
            if (window.innerWidth < 768) {
                filtrosContainer.classList.add('hidden');
            }
        });

        function verDetallesCurso(tituloCurso) {
            // Aquí se cargarían los detalles del curso mediante AJAX
            // Por ahora, solo mostramos el título en el modal
            document.getElementById('tituloDetallesCurso').textContent = tituloCurso;

            // Simular datos de ejemplo
            document.getElementById('detalleFechaInicio').textContent = '01/01/2023';
            document.getElementById('detalleFechaFin').textContent = '15/01/2023';
            document.getElementById('detalleModalidad').textContent = 'Presencial';
            document.getElementById('detalleInstructor').textContent = 'Juan Pérez';
            document.getElementById('detalleTotalInscritos').textContent = '25';
            document.getElementById('detalleCompletados').textContent = '20';
            document.getElementById('detalleAbandonados').textContent = '5';

            // Simular lista de participantes
            const tabla = document.getElementById('tablaParticipantes');
            tabla.innerHTML = '';

            for (let i = 1; i <= 5; i++) {
                const fila = document.createElement('tr');
                fila.innerHTML = `
                    <td class="px-3 py-2 whitespace-nowrap text-sm text-gray-900">${30000000 + i}</td>
                    <td class="px-3 py-2 whitespace-nowrap text-sm text-gray-900">Persona ${i}</td>
                    <td class="px-3 py-2 whitespace-nowrap text-sm text-gray-900">Unidad ${i}</td>
                    <td class="px-3 py-2 whitespace-nowrap">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            Completado
                        </span>
                    </td>
                    <td class="px-3 py-2 whitespace-nowrap text-sm text-gray-900">${8 + i}</td>
                `;
                tabla.appendChild(fila);
            }

            // Mostrar el modal
            document.getElementById('detallesCursoModal').classList.remove('hidden');
        }

        function generarReporte(cursoId) {
            // Aquí se implementaría la generación de reportes
            alert(`Generando reporte para el curso ID: ${cursoId}`);
        }

        function aplicarFiltros() {
            const busqueda = document.getElementById('busquedaCurso').value.toLowerCase();
            const estado = document.getElementById('filtroEstado').value;
            const modalidad = document.getElementById('filtroModalidad').value;

            // Filtrar en versión móvil (cards)
            const cards = document.querySelectorAll('#mobile-cards .mobile-card');
            cards.forEach(card => {
                const titulo = card.querySelector('h3').textContent.toLowerCase();
                const modalidadCard = card.querySelector('.bg-blue-100').textContent;
                
                const coincideBusqueda = titulo.includes(busqueda);
                const coincideModalidad = modalidad === 'Todas las modalidades' || modalidadCard === modalidad;
                
                if (coincideBusqueda && coincideModalidad) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });

            // Filtrar en versión desktop (tabla)
            const rows = document.querySelectorAll('#tablaHistorial tbody tr');
            rows.forEach(row => {
                const titulo = row.querySelector('td:first-child').textContent.toLowerCase();
                const modalidadRow = row.querySelector('.bg-blue-100').textContent;
                
                const coincideBusqueda = titulo.includes(busqueda);
                const coincideModalidad = modalidad === 'Todas las modalidades' || modalidadRow === modalidad;
                
                if (coincideBusqueda && coincideModalidad) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        // Función para buscar en tiempo real
        document.getElementById('busquedaCurso').addEventListener('input', function() {
            aplicarFiltros();
        });

        // Ajustar comportamiento en redimensionamiento
        window.addEventListener('resize', function() {
            if (window.innerWidth >= 768) {
                // En desktop, mostrar siempre los filtros
                const filtrosContainer = document.getElementById('filtros-container');
                if (filtrosContainer) {
                    filtrosContainer.classList.remove('hidden');
                }
            }
        });
    </script>
</body>
</html>