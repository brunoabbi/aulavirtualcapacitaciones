<?php
require_once 'auth_check.php';
checkAdmin(); // Solo administradores pueden acceder a esta página

// Obtener datos de personal desde la base de datos
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

try {
    $stmt = $conn->prepare("SELECT * FROM personal_policial ORDER BY apellido, nombre");
    $stmt->execute();
    $personal = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $personal = [];
    error_log("Error al obtener personal: " . $e->getMessage());
}

// Obtener unidades para el filtro
$unidades = ['URC', 'URS', 'URN', 'URE', 'URO'];
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Personal</title>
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
        
        .mobile-menu-button {
            display: none;
        }
        
        @media (max-width: 768px) {
            .mobile-menu-button {
                display: inline-flex;
            }
        }
        
        /* Mejoras para móviles */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .personal-card {
            display: none;
        }
        
        @media (max-width: 768px) {
            .personal-table {
                display: none;
            }
            
            .personal-card {
                display: block;
            }
        }
        
        /* Scroll suave */
        html {
            scroll-behavior: smooth;
        }
        
        /* Mejoras táctiles */
        @media (max-width: 768px) {
            button, a, .btn {
                min-height: 44px;
                min-width: 44px;
            }
            
            input, select, textarea {
                font-size: 16px; /* Previene zoom en iOS */
            }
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
                    <button id="mobile-menu-button" class="mobile-menu-button inline-flex items-center justify-center p-2 rounded-md text-white hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-white">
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
                            <a href="aaa-cap/" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center" id="logout-button">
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

        <!-- Main Content -->
        <div class="flex-1 md:ml-64 min-h-screen w-full">
            <div class="p-4 md:p-6">
                <!-- Header -->
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
                    <h2 class="text-xl md:text-2xl font-bold text-gray-800 border-b-2 border-blue-500 pb-2">Gestión de Personal</h2>
                    <a href="register.php" class="bg-green-600 hover:bg-green-700 text-white px-4 py-3 rounded-lg transition-colors duration-200 flex items-center justify-center w-full sm:w-auto">
                        <i class="fas fa-user-plus mr-2"></i> Nuevo Registro
                    </a>
                </div>

                <!-- Filtros -->
                <div class="bg-white rounded-xl shadow-md p-4 md:p-6 mb-6">
                    <div class="grid grid-cols-1 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Buscar personal</label>
                            <div class="flex">
                                <input type="text" class="flex-1 px-3 py-3 border border-gray-300 rounded-l-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="DNI, nombre o apellido..." id="busquedaPersonal">
                                <button class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-3 rounded-r-lg transition-colors duration-200 min-h-[44px]" type="button" onclick="filtrarPersonal()">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label for="filtroUnidad" class="block text-sm font-medium text-gray-700 mb-2">Filtrar por unidad</label>
                            <select class="w-full px-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="filtroUnidad">
                                <option selected>Todas las unidades</option>
                                <?php foreach ($unidades as $unidad): ?>
                                    <option value="<?php echo $unidad; ?>"><?php echo $unidad; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Estadísticas rápidas -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                    <div class="bg-blue-500 text-white rounded-lg p-4 text-center">
                        <div class="text-2xl font-bold"><?php echo count($personal); ?></div>
                        <div class="text-sm opacity-90">Total Personal</div>
                    </div>
                    <div class="bg-green-500 text-white rounded-lg p-4 text-center">
                        <div class="text-2xl font-bold"><?php echo count(array_filter($personal, fn($p) => $p['estado'] === 'activo')); ?></div>
                        <div class="text-sm opacity-90">Activos</div>
                    </div>
                    <div class="bg-yellow-500 text-white rounded-lg p-4 text-center">
                        <div class="text-2xl font-bold"><?php echo count(array_filter($personal, fn($p) => $p['estado'] === 'licencia')); ?></div>
                        <div class="text-sm opacity-90">En Licencia</div>
                    </div>
                    <div class="bg-red-500 text-white rounded-lg p-4 text-center">
                        <div class="text-2xl font-bold"><?php echo count(array_filter($personal, fn($p) => $p['estado'] === 'inactivo')); ?></div>
                        <div class="text-sm opacity-90">Inactivos</div>
                    </div>
                </div>

                <!-- Vista de tabla para desktop -->
                <div class="personal-table bg-white rounded-xl shadow-md overflow-hidden hidden md:block">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-800">Lista de Personal Policial</h3>
                    </div>
                    <div class="p-6">
                        <div class="table-responsive">
                            <table class="w-full table-auto" id="tablaPersonal">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">DNI</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Apellido</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nombre</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rango</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Unidad</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($personal as $p): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo $p['dni']; ?></td>
                                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo $p['apellido']; ?></td>
                                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo $p['nombre']; ?></td>
                                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo $p['rango']; ?></td>
                                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo $p['unidad']; ?></td>
                                            <td class="px-4 py-4 whitespace-nowrap">
                                                <?php 
                                                $badge_class = '';
                                                switch($p['estado']) {
                                                    case 'activo':
                                                        $badge_class = 'bg-green-100 text-green-800';
                                                        break;
                                                    case 'inactivo':
                                                        $badge_class = 'bg-red-100 text-red-800';
                                                        break;
                                                    case 'licencia':
                                                        $badge_class = 'bg-yellow-100 text-yellow-800';
                                                        break;
                                                    default:
                                                        $badge_class = 'bg-gray-100 text-gray-800';
                                                }
                                                ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $badge_class; ?>">
                                                    <?php echo ucfirst($p['estado']); ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex space-x-2">
                                                    <button class="bg-blue-600 hover:bg-blue-700 text-white p-2 rounded-lg transition-colors duration-200 min-h-[44px] min-w-[44px] flex items-center justify-center" onclick="cargarHistorial(<?php echo $p['id']; ?>)">
                                                        <i class="fas fa-history"></i>
                                                    </button>
                                                    <button class="bg-yellow-600 hover:bg-yellow-700 text-white p-2 rounded-lg transition-colors duration-200 min-h-[44px] min-w-[44px] flex items-center justify-center" onclick="cargarDatosEdicion(<?php echo $p['id']; ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Vista de tarjetas para móviles -->
                <div class="personal-card grid grid-cols-1 gap-4 md:hidden">
                    <?php foreach ($personal as $p): ?>
                        <?php 
                        $badge_class = '';
                        switch($p['estado']) {
                            case 'activo':
                                $badge_class = 'bg-green-100 text-green-800 border-green-200';
                                break;
                            case 'inactivo':
                                $badge_class = 'bg-red-100 text-red-800 border-red-200';
                                break;
                            case 'licencia':
                                $badge_class = 'bg-yellow-100 text-yellow-800 border-yellow-200';
                                break;
                            default:
                                $badge_class = 'bg-gray-100 text-gray-800 border-gray-200';
                        }
                        ?>
                        <div class="bg-white rounded-xl shadow-md border border-gray-200 p-4 personal-item">
                            <div class="flex justify-between items-start mb-3">
                                <div class="flex-1">
                                    <h3 class="font-semibold text-gray-800 text-lg"><?php echo $p['apellido'] . ', ' . $p['nombre']; ?></h3>
                                    <p class="text-gray-600 text-sm">DNI: <?php echo $p['dni']; ?></p>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $badge_class; ?> border ml-2">
                                    <?php echo ucfirst($p['estado']); ?>
                                </span>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-2 mb-4">
                                <div class="text-sm">
                                    <span class="font-medium text-gray-700">Rango:</span>
                                    <p class="text-gray-600"><?php echo $p['rango']; ?></p>
                                </div>
                                <div class="text-sm">
                                    <span class="font-medium text-gray-700">Unidad:</span>
                                    <p class="text-gray-600"><?php echo $p['unidad']; ?></p>
                                </div>
                            </div>
                            
                            <div class="flex justify-between items-center pt-3 border-t border-gray-100">
                                <button class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors duration-200 flex items-center text-sm min-h-[44px]" onclick="cargarHistorial(<?php echo $p['id']; ?>)">
                                    <i class="fas fa-history mr-2"></i> Historial
                                </button>
                                <button class="bg-yellow-600 hover:bg-yellow-700 text-white px-4 py-2 rounded-lg transition-colors duration-200 flex items-center text-sm min-h-[44px]" onclick="cargarDatosEdicion(<?php echo $p['id']; ?>)">
                                    <i class="fas fa-edit mr-2"></i> Editar
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($personal)): ?>
                        <div class="bg-white rounded-xl shadow-md border border-gray-200 p-8 text-center">
                            <i class="fas fa-users text-gray-300 text-4xl mb-4"></i>
                            <h3 class="text-lg font-semibold text-gray-700 mb-2">No hay personal registrado</h3>
                            <p class="text-gray-500 mb-4">Comienza agregando nuevo personal al sistema.</p>
                            <a href="register.php" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg transition-colors duration-200 inline-flex items-center justify-center min-h-[44px]">
                                <i class="fas fa-user-plus mr-2"></i> Agregar Personal
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Ver Historial -->
    <div class="modal fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50" id="verHistorialModal">
        <div class="relative top-4 md:top-20 mx-auto p-4 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-xl bg-white max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center pb-3 border-b sticky top-0 bg-white z-10">
                <h3 class="text-xl font-bold text-gray-800">Historial de Cursos</h3>
                <button type="button" class="close-historial text-gray-400 hover:text-gray-600 text-2xl min-h-[44px] min-w-[44px] flex items-center justify-center">
                    &times;
                </button>
            </div>
            <div class="py-4">
                <div id="infoPersonal" class="mb-6"></div>
                <div class="overflow-x-auto">
                    <table class="w-full table-auto min-w-[500px]">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Curso</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fecha</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Modalidad</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Calificación</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                            </tr>
                        </thead>
                        <tbody id="tablaHistorialPersonal" class="bg-white divide-y divide-gray-200">
                            <!-- Los cursos se cargarán aquí dinámicamente -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="flex justify-end pt-4 border-t sticky bottom-0 bg-white">
                <button type="button" class="close-historial px-4 py-3 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition-colors duration-200 min-h-[44px]">
                    Cerrar
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Editar Personal -->
    <div class="modal fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50" id="editarPersonalModal">
        <div class="relative top-4 md:top-20 mx-auto p-4 border w-11/12 md:w-2/3 lg:w-1/2 shadow-lg rounded-xl bg-white max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center pb-3 border-b sticky top-0 bg-white z-10">
                <h3 class="text-xl font-bold text-gray-800">Editar Personal</h3>
                <button type="button" class="close-editar text-gray-400 hover:text-gray-600 text-2xl min-h-[44px] min-w-[44px] flex items-center justify-center">
                    &times;
                </button>
            </div>
            <form id="editarPersonalForm">
                <div class="py-4">
                    <input type="hidden" id="editPersonalId" name="personal_id">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="editDNI" class="block text-sm font-medium text-gray-700 mb-1">DNI</label>
                            <input type="text" class="w-full px-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="editDNI" name="dni" required readonly>
                        </div>
                        <div>
                            <label for="editEstado" class="block text-sm font-medium text-gray-700 mb-1">Estado</label>
                            <select class="w-full px-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="editEstado" name="estado" required>
                                <option value="activo">Activo</option>
                                <option value="inactivo">Inactivo</option>
                                <option value="licencia">En licencia</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="editApellido" class="block text-sm font-medium text-gray-700 mb-1">Apellido</label>
                            <input type="text" class="w-full px-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="editApellido" name="apellido" required>
                        </div>
                        <div>
                            <label for="editNombre" class="block text-sm font-medium text-gray-700 mb-1">Nombre</label>
                            <input type="text" class="w-full px-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="editNombre" name="nombre" required>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="editRango" class="block text-sm font-medium text-gray-700 mb-1">Rango</label>
                            <input type="text" class="w-full px-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="editRango" name="rango" required>
                        </div>
                        <div>
                            <label for="editUnidad" class="block text-sm font-medium text-gray-700 mb-1">Unidad</label>
                            <select class="w-full px-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" id="editUnidad" name="unidad" required>
                                <?php foreach ($unidades as $unidad): ?>
                                    <option value="<?php echo $unidad; ?>"><?php echo $unidad; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end pt-4 border-t sticky bottom-0 bg-white gap-3">
                    <button type="button" class="close-editar px-4 py-3 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition-colors duration-200 min-h-[44px] flex-1 md:flex-none">
                        Cancelar
                    </button>
                    <button type="submit" class="px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors duration-200 min-h-[44px] flex-1 md:flex-none">
                        Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de confirmación para cerrar sesión -->
    <div class="modal fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50" id="logoutModal">
        <div class="relative top-4 md:top-20 mx-auto p-4 border w-11/12 md:w-1/2 lg:w-1/3 shadow-lg rounded-xl bg-white">
            <div class="text-center p-4 md:p-5">
                <div class="mb-4">
                    <i class="fas fa-sign-out-alt text-yellow-500 text-5xl md:text-6xl"></i>
                </div>
                <h3 class="text-xl md:text-2xl font-bold text-gray-800 mb-3">¿Cerrar sesión?</h3>
                <p class="mb-6 text-gray-600 text-sm md:text-base">Será redirigido a la página de inicio de sesión.</p>
                <div class="flex flex-col sm:flex-row justify-center gap-3">
                    <button type="button" class="close-logout px-6 py-3 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition-colors duration-200 min-h-[44px] order-2 sm:order-1">
                        Cancelar
                    </button>
                    <a href="logout.php" class="px-6 py-3 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition-colors duration-200 min-h-[44px] flex items-center justify-center order-1 sm:order-2">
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
                    document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : '';
                });
            }
            
            if (mobileOverlay) {
                mobileOverlay.addEventListener('click', function() {
                    sidebar.classList.remove('active');
                    mobileOverlay.classList.add('hidden');
                    document.body.style.overflow = '';
                });
            }
            
            // User dropdown functionality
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
            const verHistorialModal = document.getElementById('verHistorialModal');
            const editarPersonalModal = document.getElementById('editarPersonalModal');
            const logoutModal = document.getElementById('logoutModal');
            
            // Close modals
            document.querySelectorAll('.close-historial').forEach(button => {
                button.addEventListener('click', function() {
                    verHistorialModal.classList.add('hidden');
                    document.body.style.overflow = '';
                });
            });
            
            document.querySelectorAll('.close-editar').forEach(button => {
                button.addEventListener('click', function() {
                    editarPersonalModal.classList.add('hidden');
                    document.body.style.overflow = '';
                });
            });
            
            document.querySelectorAll('.close-logout').forEach(button => {
                button.addEventListener('click', function() {
                    logoutModal.classList.add('hidden');
                });
            });
            
            // Close modals when clicking outside
            [verHistorialModal, editarPersonalModal, logoutModal].forEach(modal => {
                if (modal) {
                    modal.addEventListener('click', function(event) {
                        if (event.target === modal) {
                            modal.classList.add('hidden');
                            document.body.style.overflow = '';
                        }
                    });
                }
            });

            // Mostrar/ocultar vistas según el tamaño de pantalla
            function actualizarVista() {
                const ancho = window.innerWidth;
                const tabla = document.querySelector('.personal-table');
                const tarjetas = document.querySelector('.personal-card');
                
                if (ancho < 768) {
                    if (tabla) tabla.classList.add('hidden');
                    if (tarjetas) tarjetas.classList.remove('hidden');
                } else {
                    if (tabla) tabla.classList.remove('hidden');
                    if (tarjetas) tarjetas.classList.add('hidden');
                }
            }
            
            // Ejecutar al cargar y al redimensionar
            actualizarVista();
            window.addEventListener('resize', actualizarVista);
        });
        
        function cargarDatosEdicion(personalId) {
            // Hacer una solicitud AJAX para obtener los datos del personal
            fetch(`obtener_personal.php?id=${personalId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const personal = data.personal;
                        document.getElementById('editPersonalId').value = personal.id;
                        document.getElementById('editDNI').value = personal.dni;
                        document.getElementById('editApellido').value = personal.apellido;
                        document.getElementById('editNombre').value = personal.nombre;
                        document.getElementById('editRango').value = personal.rango;
                        document.getElementById('editUnidad').value = personal.unidad;
                        document.getElementById('editEstado').value = personal.estado;
                        
                        // Mostrar modal de edición
                        document.getElementById('editarPersonalModal').classList.remove('hidden');
                        document.body.style.overflow = 'hidden';
                    } else {
                        alert('Error al cargar los datos del personal');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los datos del personal');
                });
        }

        function cargarHistorial(personalId) {
            // Hacer una solicitud AJAX para obtener el historial del personal
            fetch(`obtener_historial_personal.php?id=${personalId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const personal = data.personal;
                        const cursos = data.cursos;
                        
                        // Mostrar información del personal
                        document.getElementById('infoPersonal').innerHTML = `
                            <div class="bg-gray-50 rounded-lg p-4">
                                <h4 class="text-lg font-semibold text-gray-800 mb-3">Información del Personal</h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div><span class="font-medium">DNI:</span> ${personal.dni}</div>
                                    <div><span class="font-medium">Nombre:</span> ${personal.apellido}, ${personal.nombre}</div>
                                    <div><span class="font-medium">Rango:</span> ${personal.rango}</div>
                                    <div><span class="font-medium">Unidad:</span> ${personal.unidad}</div>
                                </div>
                            </div>
                        `;
                        
                        // Mostrar historial de cursos
                        const tabla = document.getElementById('tablaHistorialPersonal');
                        tabla.innerHTML = '';
                        
                        if (cursos.length > 0) {
                            cursos.forEach(curso => {
                                const fila = document.createElement('tr');
                                let badgeClass = '';
                                switch(curso.estado) {
                                    case 'completado':
                                        badgeClass = 'bg-green-100 text-green-800';
                                        break;
                                    case 'inscrito':
                                        badgeClass = 'bg-blue-100 text-blue-800';
                                        break;
                                    default:
                                        badgeClass = 'bg-yellow-100 text-yellow-800';
                                }
                                
                                fila.innerHTML = `
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">${curso.titulo}</td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">${curso.fecha_inicio} - ${curso.fecha_fin}</td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">${curso.modalidad}</td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">${curso.calificacion || '-'}</td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${badgeClass}">
                                            ${curso.estado}
                                        </span>
                                    </td>
                                `;
                                tabla.appendChild(fila);
                            });
                        } else {
                            tabla.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No tiene cursos registrados</td></tr>';
                        }
                        
                        // Mostrar modal de historial
                        document.getElementById('verHistorialModal').classList.remove('hidden');
                        document.body.style.overflow = 'hidden';
                    } else {
                        alert('Error al cargar el historial del personal');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar el historial del personal');
                });
        }

        // Manejar envío del formulario de edición
        document.getElementById('editarPersonalForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('actualizar_personal.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Datos actualizados correctamente');
                    // Cerrar el modal
                    document.getElementById('editarPersonalModal').classList.add('hidden');
                    document.body.style.overflow = '';
                    // Recargar la página
                    window.location.reload();
                } else {
                    alert('Error al actualizar los datos: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al actualizar los datos');
            });
        });

        function filtrarPersonal() {
            const termino = document.getElementById('busquedaPersonal').value.toLowerCase();
            const unidad = document.getElementById('filtroUnidad').value;
            
            // Filtrar tabla desktop
            const filas = document.querySelectorAll('#tablaPersonal tbody tr');
            filas.forEach(fila => {
                const dni = fila.cells[0].textContent.toLowerCase();
                const apellido = fila.cells[1].textContent.toLowerCase();
                const nombre = fila.cells[2].textContent.toLowerCase();
                const unidadFila = fila.cells[4].textContent;
                
                const coincideBusqueda = dni.includes(termino) || apellido.includes(termino) || nombre.includes(termino);
                const coincideUnidad = unidad === 'Todas las unidades' || unidadFila === unidad;
                
                fila.style.display = (coincideBusqueda && coincideUnidad) ? '' : 'none';
            });
            
            // Filtrar tarjetas móviles
            const tarjetas = document.querySelectorAll('.personal-card .personal-item');
            tarjetas.forEach(tarjeta => {
                const texto = tarjeta.textContent.toLowerCase();
                const unidadTarjeta = tarjeta.querySelector('div:nth-child(2) div:nth-child(2) p').textContent;
                
                const coincideBusqueda = texto.includes(termino);
                const coincideUnidad = unidad === 'Todas las unidades' || unidadTarjeta === unidad;
                
                tarjeta.style.display = (coincideBusqueda && coincideUnidad) ? '' : 'none';
            });
        }

        // Mejorar usabilidad en móviles
        document.addEventListener('touchstart', function() {}, { passive: true });
    </script>
</body>

</html>