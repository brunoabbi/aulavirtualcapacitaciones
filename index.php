<?php
session_start();
// Si el usuario ya está logueado, redirigir según su rol
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_rol'] === 'admin') {
        header('Location: dashboard.php');
    } else {
        header('Location: cursos_usuario.php');
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aula Virtual - Capacitaciones Policiales</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --navy-blue: #0a1931;
            --dark-blue: #1a365d;
            --royal-blue: #2d3748;
            --steel-blue: #4a5568;
            --light-blue: #edf2f7;
            --accent-gold: #d4af37;
            --white: #ffffff;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, var(--navy-blue) 0%, var(--dark-blue) 100%);
            min-height: 100vh;
            color: var(--royal-blue);
            line-height: 1.6;
        }
        
        /* Navbar Moderna */
        .navbar {
            background: rgba(10, 25, 49, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1rem 0;
            transition: all 0.3s ease;
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.4rem;
            color: var(--white) !important;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .logo-img {
            height: 45px;
        }
        
        .nav-link {
            color: var(--white) !important;
            font-weight: 500;
            padding: 0.5rem 1rem !important;
            border-radius: 8px;
            transition: all 0.3s ease;
            margin: 0 0.25rem;
        }
        
        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-1px);
        }

        /* Botón Volver Personalizado */
        .btn-volver {
            background: rgba(255, 255, 255, 0.1);
            color: var(--white);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            padding: 0.5rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-volver:hover {
            background: rgba(255, 255, 255, 0.2);
            color: var(--white);
            transform: translateY(-1px);
            border-color: rgba(255, 255, 255, 0.3);
        }
        
        /* Hero Section Moderna */
        .hero-section {
            min-height: 80vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 80%, rgba(45, 55, 72, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(26, 54, 93, 0.2) 0%, transparent 50%);
            z-index: 1;
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
            color: var(--white);
        }
        
        .hero-badge {
            background: rgba(21, 25, 83, 0.1);
            color: #60a5fa;
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
            border: 1px solid rgba(25, 24, 90, 0.3);
            display: inline-block;
            margin-bottom: 1.5rem;
        }
        
        .hero-title {
            font-size: 3.5rem;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 1.5rem;
            background: linear-gradient(135deg, var(--white) 0%, #0a3266 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .hero-subtitle {
            font-size: 1.3rem;
            color: #cbd5e0;
            margin-bottom: 2.5rem;
            max-width: 600px;
        }
        
        /* Botones Modernos */
        .btn-modern {
            padding: 1rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            border: none;
            position: relative;
            overflow: hidden;
        }
        
        .btn-primary-modern {
            background: linear-gradient(135deg, #1e40af 0%, #1c2d66 100%);
            color: var(--white);
            box-shadow: 0 8px 25px rgba(46, 48, 167, 0.3);
        }
        
        .btn-primary-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(26, 29, 167, 0.4);
            background: linear-gradient(135deg, #1c2d66 0%, #1e40af 100%);
            color: var(--white);
        }
        
        .btn-outline-modern {
            background: transparent;
            color: var(--white);
            border: 2px solid rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(10px);
        }
        
        .btn-outline-modern:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: var(--white);
            transform: translateY(-2px);
            color: var(--white);
        }
        
        /* Sección de Características */
        .features-section {
            background: var(--white);
            padding: 5rem 0;
            position: relative;
        }
        
        .section-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--navy-blue);
            text-align: center;
            margin-bottom: 1rem;
        }
        
        .section-subtitle {
            font-size: 1.2rem;
            color: var(--steel-blue);
            text-align: center;
            margin-bottom: 4rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .feature-card {
            background: var(--white);
            border-radius: 16px;
            padding: 2.5rem 2rem;
            text-align: center;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            height: 100%;
            position: relative;
            overflow: hidden;
        }
        
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, var(--navy-blue) 0%, var(--dark-blue) 100%);
        }
        
        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(10, 25, 49, 0.1);
            border-color: var(--navy-blue);
        }
        
        .feature-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--navy-blue) 0%, var(--dark-blue) 100%);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: var(--white);
            font-size: 2rem;
        }
        
        .feature-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--navy-blue);
            margin-bottom: 1rem;
        }
        
        .feature-description {
            color: var(--steel-blue);
            line-height: 1.7;
        }
        
        /* Sección de Estadísticas */
        .stats-section {
            background: linear-gradient(135deg, var(--navy-blue) 0%, var(--dark-blue) 100%);
            padding: 4rem 0;
            color: var(--white);
        }
        
        .stat-item {
            text-align: center;
            padding: 1.5rem;
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            color: var(--accent-gold);
            line-height: 1;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 1.1rem;
            color: #cbd5e0;
            font-weight: 500;
        }
        
        /* Sección CTA */
        .cta-section {
            background: var(--light-blue);
            padding: 5rem 0;
        }
        
        .cta-card {
            background: var(--white);
            border-radius: 20px;
            padding: 4rem 3rem;
            text-align: center;
            box-shadow: 0 20px 40px rgba(10, 25, 49, 0.1);
            border: 1px solid #e2e8f0;
        }
        
        .cta-title {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--navy-blue);
            margin-bottom: 1rem;
        }
        
        .cta-description {
            font-size: 1.2rem;
            color: var(--steel-blue);
            margin-bottom: 2.5rem;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* Footer */
        .footer {
            background: var(--navy-blue);
            color: var(--white);
            padding: 3rem 0 2rem;
        }
        
        .footer-brand {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 1rem;
            display: block;
        }
        
        .footer-text {
            color: #a0aec0;
            line-height: 1.7;
        }
        
        .footer-bottom {
            border-top: 1px solid #2d3748;
            padding-top: 2rem;
            margin-top: 2rem;
            text-align: center;
            color: #a0aec0;
        }
        
        /* Modal Moderno */
        .modal-content {
            border-radius: 16px;
            border: none;
            box-shadow: 0 25px 50px rgba(10, 25, 49, 0.2);
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--navy-blue) 0%, var(--dark-blue) 100%);
            color: var(--white);
            border-radius: 16px 16px 0 0;
            border-bottom: none;
            padding: 1.5rem 2rem;
        }
        
        .modal-title {
            font-weight: 700;
            font-size: 1.4rem;
        }
        
        .modal-body {
            padding: 2rem;
        }
        
        .form-control {
            border-radius: 10px;
            padding: 1rem 1.25rem;
            border: 2px solid #e2e8f0;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: var(--navy-blue);
            box-shadow: 0 0 0 3px rgba(10, 25, 49, 0.1);
        }
        
        /* Alertas */
        .alert-container {
            position: fixed;
            top: 100px;
            right: 2rem;
            z-index: 9999;
            max-width: 400px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .hero-subtitle {
                font-size: 1.1rem;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .btn-modern {
                padding: 0.875rem 1.5rem;
                font-size: 0.95rem;
            }
            
            .feature-card {
                padding: 2rem 1.5rem;
                margin-bottom: 1.5rem;
            }
            
            .cta-card {
                padding: 3rem 2rem;
            }
            
            .stat-number {
                font-size: 2.5rem;
            }

            .navbar-collapse {
                background: rgba(10, 25, 49, 0.98);
                backdrop-filter: blur(20px);
                border-radius: 0 0 12px 12px;
                padding: 1rem;
                margin-top: 0.5rem;
            }

            .btn-volver {
                margin-top: 1rem;
                width: 100%;
                justify-content: center;
            }
        }
        
        @media (max-width: 576px) {
            .hero-title {
                font-size: 2rem;
            }
            
            .hero-badge {
                font-size: 0.8rem;
                padding: 0.4rem 1rem;
            }
            
            .btn-group-modern {
                flex-direction: column;
                gap: 1rem;
            }
            
            .btn-group-modern .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#">
                <img src="assets/logo.png" alt="Logo" class="logo-img">
                Aula Virtual
            </a>
            
            <!-- Hamburguesa para móviles -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#loginModal">
                            <i class="fas fa-sign-in-alt me-2"></i>Iniciar Sesión
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php">
                        </a>
                    </li>
                    <!-- Botón Volver en el menú para móviles -->
                    <li class="nav-item d-lg-none">
                        <a href="javascript:history.back()" class="btn-volver">
                            <i class="fas fa-arrow-left me-2"></i>Volver
                        </a>
                    </li>
                </ul>
                
                <!-- Botón Volver para desktop (derecha del navbar) -->
                <div class="ms-3 d-none d-lg-block">
                    <a href="javascript:history.back()" class="btn-volver">
                        <i class="fas fa-arrow-left me-2"></i>Volver
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Contenedor para alertas -->
    <div class="alert-container"></div>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="hero-content">
                        <span class="hero-badge">
                            <i class="fas fa-shield-alt me-2"></i>Sistema Certificado
                        </span>
                        <h1 class="hero-title">
                            Capacitación Policial<br>
                            <span style="background: linear-gradient(135deg, #60a5fa 0%, #1e40af 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">
                                De Excelencia
                            </span>
                        </h1>
                        <p class="hero-subtitle">
                            Una plataforma tecnológica integral para la administración y el desarrollo de la formación continua del personal.
                        </p>
                        <div class="d-flex flex-wrap gap-3 btn-group-modern">
                            <a href="#" class="btn btn-primary-modern btn-modern" data-bs-toggle="modal" data-bs-target="#loginModal">
                                <i class="fas fa-sign-in-alt me-2"></i>Acceder al Sistema
                            </a>
                        
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="text-center">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Sección de Características -->
    <section class="features-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                    <h2 class="section-title">Plataforma Integral de Formación</h2>
                    <p class="section-subtitle">
                        Herramientas especializadas diseñadas para optimizar la capacitación 
                        y el desarrollo profesional del personal policial.
                    </p>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-book-open"></i>
                        </div>
                        <h4 class="feature-title">Catálogo de Cursos</h4>
                        <p class="feature-description">
                            Acceso completo a todos los programas de capacitación disponibles, 
                            con modalidades presenciales, virtuales y mixtas adaptadas a las 
                            necesidades operativas.
                        </p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h4 class="feature-title">Seguimiento Avanzado</h4>
                        <p class="feature-description">
                            Sistema de monitoreo en tiempo real del progreso académico, 
                            con reportes detallados y métricas de desempeño para cada 
                            miembro del personal.
                        </p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-database"></i>
                        </div>
                        <h4 class="feature-title">Gestión Centralizada</h4>
                        <p class="feature-description">
                            Administración unificada de la base de datos del personal 
                            con integración de sistemas y actualizaciones automatizadas 
                            mediante procesos seguros.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Sección de Estadísticas -->
    <section class="stats-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6">
                    <div class="stat-item">
                        <div class="stat-number">250+</div>
                        <div class="stat-label">Cursos Especializados</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-item">
                        <div class="stat-number">1.2K</div>
                        <div class="stat-label">Agentes Capacitados</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-item">
                        <div class="stat-number">98.7%</div>
                        <div class="stat-label">Tasa de Satisfacción</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-item">
                        <div class="stat-number">24/7</div>
                        <div class="stat-label">Soporte Técnico</div>
                    </div>
                </div>
            </div>
        </div>
    </section>



    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-6 mb-4">
                    <span class="footer-brand">Aula Virtual - División Capacitación</span>
                    <p class="footer-text">
                        Plataforma oficial de capacitación y desarrollo profesional 
                        para el personal policial. Comprometidos con la excelencia 
                        en la formación continua.
                    </p>
                </div>
                <div class="col-lg-6 mb-4">
                    <div class="row">
                        <div class="col-sm-6">
                            <p class="footer-text mb-1">
                                <i class="fas fa-envelope me-2"></i>correoinstitucional.pol.tuc@gmail.com
                            </p>
                        </div>
                        <div class="col-sm-6">
                            <p class="footer-text mb-1">
                                <i class="fas fa-map-marker-alt me-2"></i>Italia 2601, San Miguel de Tucumán
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p class="mb-0">
                    Escuela de Suboficiales y Agentes "Agente Juan José Vides" &copy; <?php echo date('Y'); ?> 
                    - Todos los derechos reservados
                </p>
            </div>
        </div>
    </footer>

    <!-- Modal de Login -->
    <div class="modal fade" id="loginModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Acceso al Sistema</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="loginForm" action="login.php" method="POST">
                        <div class="mb-3">
                            <label for="dni" class="form-label fw-semibold">Número de DNI</label>
                            <input type="text" class="form-control" id="dni" name="dni" 
                                   placeholder="Ingrese su DNI (8 dígitos)" pattern="[0-9]{8}" required>
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label fw-semibold">Contraseña</label>
                            <input type="password" class="form-control" id="password" name="password" 
                                   placeholder="Ingrese su contraseña" required>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary-modern btn-modern">
                                Ingresar al Sistema
                            </button>
                        </div>
                    </form>
                </div>
                <div class="modal-footer justify-content-center border-0 pt-0">
                    <p class="mb-0 text-muted">
                        ¿No tiene cuenta? 
                        <a href="register.php" class="text-decoration-none fw-semibold">Regístrese aquí</a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mostrar mensajes de error si existen
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const error = urlParams.get('error');
            
            if (error) {
                showAlert(error, 'danger');
            }
            
            // Mostrar mensaje de registro exitoso
            const registered = urlParams.get('registered');
            if (registered) {
                showAlert('Registro completado exitosamente. Ahora puede iniciar sesión.', 'success');
            }
            
            // Efecto de parallax suave en el hero
            window.addEventListener('scroll', function() {
                const scrolled = window.pageYOffset;
                const hero = document.querySelector('.hero-section');
                if (hero) {
                    hero.style.transform = `translateY(${scrolled * 0.5}px)`;
                }
            });
        });

        function showAlert(message, type = 'success') {
            const alertContainer = document.querySelector('.alert-container');
            const alert = document.createElement('div');
            alert.className = `alert alert-${type} alert-dismissible fade show`;
            alert.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            alertContainer.appendChild(alert);
            
            // Auto-eliminarse después de 5 segundos
            setTimeout(() => {
                if (alert.parentNode) {
                    alert.remove();
                }
            }, 5000);
        }
    </script>
</body>
</html>