<?php
// sidebar.php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!-- Sidebar Modernizado -->
<div class="sidebar w-64 bg-gradient-to-b from-slate-900 to-slate-800 text-white h-full shadow-2xl">
    <div class="p-6">
        <!-- Logo y título -->
        <div class="flex items-center space-x-3 mb-8 pb-6 border-b border-slate-700">
            <div class="w-12 h-12  items-center justify-center shadow-lg">
            </div>
            <div>
                <h2 class="text-lg font-bold  bg-clip-text text-white">División</h2>
                <p class="text-slate-400 text-xs">Capacitaciones</p>
            </div>
        </div>

        <!-- Menú de navegación -->
        <nav class="space-y-1">
            <?php if ($_SESSION['user_rol'] === 'admin'): ?>
                <!-- Dashboard -->
                <a href="dashboard.php" 
                   class="flex items-center space-x-3 px-4 py-3 rounded-xl transition-all duration-300 hover:bg-white/10 hover:translate-x-2 group <?php echo $currentPage == 'dashboard.php' ? 'bg-blue-600/20 border-l-4 border-blue-400' : ''; ?>">
                    <div class="w-8 h-8 flex items-center justify-center bg-blue-500/20 rounded-lg group-hover:bg-blue-500/30">
                        <i class="fas fa-analytics text-blue-400 group-hover:text-blue-300 <?php echo $currentPage == 'dashboard.php' ? 'text-blue-300' : ''; ?>"></i>
                    </div>
                    <span class="font-medium group-hover:text-white <?php echo $currentPage == 'dashboard.php' ? 'text-blue-300' : 'text-slate-300'; ?>">Panel</span>
                </a>

                <!-- Gestión de Cursos -->
                <a href="cursos.php" 
                   class="flex items-center space-x-3 px-4 py-3 rounded-xl transition-all duration-300 hover:bg-white/10 hover:translate-x-2 group <?php echo $currentPage == 'cursos.php' ? 'bg-green-600/20 border-l-4 border-green-400' : ''; ?>">
                    <div class="w-8 h-8 flex items-center justify-center bg-green-500/20 rounded-lg group-hover:bg-green-500/30">
                        <i class="fas fa-graduation-cap text-green-400 group-hover:text-green-300 <?php echo $currentPage == 'cursos.php' ? 'text-green-300' : ''; ?>"></i>
                    </div>
                    <span class="font-medium group-hover:text-white <?php echo $currentPage == 'cursos.php' ? 'text-green-300' : 'text-slate-300'; ?>">Cursos</span>
                </a>

                <!-- Gestión de Personal -->
                <a href="personal.php" 
                   class="flex items-center space-x-3 px-4 py-3 rounded-xl transition-all duration-300 hover:bg-white/10 hover:translate-x-2 group <?php echo $currentPage == 'personal.php' ? 'bg-purple-600/20 border-l-4 border-purple-400' : ''; ?>">
                    <div class="w-8 h-8 flex items-center justify-center bg-purple-500/20 rounded-lg group-hover:bg-purple-500/30">
                        <i class="fas fa-user-shield text-purple-400 group-hover:text-purple-300 <?php echo $currentPage == 'personal.php' ? 'text-purple-300' : ''; ?>"></i>
                    </div>
                    <span class="font-medium group-hover:text-white <?php echo $currentPage == 'personal.php' ? 'text-purple-300' : 'text-slate-300'; ?>">Personal</span>
                </a>

                <!-- Historial -->
                <a href="historial.php" 
                   class="flex items-center space-x-3 px-4 py-3 rounded-xl transition-all duration-300 hover:bg-white/10 hover:translate-x-2 group <?php echo $currentPage == 'historial.php' ? 'bg-amber-600/20 border-l-4 border-amber-400' : ''; ?>">
                    <div class="w-8 h-8 flex items-center justify-center bg-amber-500/20 rounded-lg group-hover:bg-amber-500/30">
                        <i class="fas fa-clipboard-check text-amber-400 group-hover:text-amber-300 <?php echo $currentPage == 'historial.php' ? 'text-amber-300' : ''; ?>"></i>
                    </div>
                    <span class="font-medium group-hover:text-white <?php echo $currentPage == 'historial.php' ? 'text-amber-300' : 'text-slate-300'; ?>">Historial</span>
                </a>

                <!-- Registrar Personal -->
                <a href="register.php" 
                   class="flex items-center space-x-3 px-4 py-3 rounded-xl transition-all duration-300 hover:bg-white/10 hover:translate-x-2 group <?php echo $currentPage == 'register.php' ? 'bg-cyan-600/20 border-l-4 border-cyan-400' : ''; ?>">
                    <div class="w-8 h-8 flex items-center justify-center bg-cyan-500/20 rounded-lg group-hover:bg-cyan-500/30">
                        <i class="fas fa-user-plus text-cyan-400 group-hover:text-cyan-300 <?php echo $currentPage == 'register.php' ? 'text-cyan-300' : ''; ?>"></i>
                    </div>
                    <span class="font-medium group-hover:text-white <?php echo $currentPage == 'register.php' ? 'text-cyan-300' : 'text-slate-300'; ?>">Registrar Personal</span>
                </a>

            <?php else: ?>
                <!-- Mis Cursos para usuarios normales -->
                <a href="cursos_usuario.php" 
                   class="flex items-center space-x-3 px-4 py-3 rounded-xl transition-all duration-300 hover:bg-white/10 hover:translate-x-2 group <?php echo $currentPage == 'cursos_usuario.php' ? 'bg-blue-600/20 border-l-4 border-blue-400' : ''; ?>">
                    <div class="w-8 h-8 flex items-center justify-center bg-blue-500/20 rounded-lg group-hover:bg-blue-500/30">
                        <i class="fas fa-book-open text-blue-400 group-hover:text-blue-300 <?php echo $currentPage == 'cursos_usuario.php' ? 'text-blue-300' : ''; ?>"></i>
                    </div>
                    <span class="font-medium group-hover:text-white <?php echo $currentPage == 'cursos_usuario.php' ? 'text-blue-300' : 'text-slate-300'; ?>">Mis Cursos</span>
                </a>
            <?php endif; ?>
        </nav>

        <!-- Información del usuario -->
        
    </div>
</div>

<style>
.sidebar {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.sidebar .active {
    position: relative;
}

.sidebar .active::before {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 4px;
    height: 70%;
    background: linear-gradient(to bottom, currentColor, transparent);
    border-radius: 0 4px 4px 0;
}

/* Efectos de hover mejorados */
.group:hover .group-hover\:scale-110 {
    transform: scale(1.1);
}

/* Animación suave para todos los elementos */
.sidebar * {
    transition: all 0.3s ease;
}

/* Scroll personalizado para el sidebar */
.sidebar::-webkit-scrollbar {
    width: 4px;
}

.sidebar::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.1);
    border-radius: 10px;
}

.sidebar::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.3);
    border-radius: 10px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.5);
}
</style>