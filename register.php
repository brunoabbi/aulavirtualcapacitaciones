<?php
session_start();
require_once 'config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dni = trim($_POST['dni']);
    $nombre = trim($_POST['nombre']);
    $apellido = trim($_POST['apellido']);
    $rango = trim($_POST['rango']);
    $unidad = trim($_POST['unidad']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validaciones
    if (strlen($dni) !== 8 || !is_numeric($dni)) {
        $error = 'El DNI debe tener 8 dígitos numéricos';
    } elseif ($password !== $confirm_password) {
        $error = 'Las contraseñas no coinciden';
    } elseif (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } else {
        try {
            $db = new Database();
            $conn = $db->getConnection();

            // Verificar si el DNI ya existe
            $stmt = $conn->prepare("SELECT id FROM usuarios WHERE dni = :dni");
            $stmt->bindParam(':dni', $dni);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $error = 'Este DNI ya está registrado';
            } else {
                // Insertar en tabla de usuarios
                $stmt = $conn->prepare("INSERT INTO usuarios (dni, password, nombre, apellido, rol, estado) 
                                        VALUES (:dni, :password, :nombre, :apellido, 'user', 'activo')");
                $stmt->bindParam(':dni', $dni);
                $stmt->bindParam(':password', $password);
                $stmt->bindParam(':nombre', $nombre);
                $stmt->bindParam(':apellido', $apellido);
                
                if ($stmt->execute()) {
                    // Insertar en tabla de personal policial
                    $stmt = $conn->prepare("INSERT INTO personal_policial (dni, nombre, apellido, rango, unidad, estado) 
                                            VALUES (:dni, :nombre, :apellido, :rango, :unidad, 'activo')");
                    $stmt->bindParam(':dni', $dni);
                    $stmt->bindParam(':nombre', $nombre);
                    $stmt->bindParam(':apellido', $apellido);
                    $stmt->bindParam(':rango', $rango);
                    $stmt->bindParam(':unidad', $unidad);
                    $stmt->execute();

                    $_SESSION['registration_success'] = true;
                    header('Location: login.php?registered=1');
                    exit();
                } else {
                    $error = 'Error al registrar el usuario';
                }
            }
        } catch (PDOException $e) {
            $error = 'Error en el sistema: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Aula Virtual</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #1e3a8a 0%, #283253ff 100%);
            min-height: 100vh;
        }
        
        .register-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
            border: 1px solid #e5e7eb;
        }
        
        .register-logo {
            background: linear-gradient(135deg, #1e3a8a 0%, #1b2d66ff 100%);
            border-radius: 16px 16px 0 0;
            padding: 2rem 2rem;
            text-align: center;
            color: white;
        }
        
        .logo-icon {
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 16px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }
        
        .form-input {
            border: 1.5px solid #d1d5db;
            border-radius: 10px;
            padding: 12px 16px;
            transition: all 0.2s ease;
            font-size: 16px;
            background: #fafafa;
        }
        
        .form-input:focus {
            border-color: #223161ff;
            box-shadow: 0 0 0 3px rgba(30, 64, 175, 0.1);
            background: white;
            outline: none;
        }
        
        .form-input:hover {
            border-color: #9ca3af;
            background: white;
        }
        
        .btn-register {
            background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%);
            border: none;
            border-radius: 10px;
            padding: 14px;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        
        .btn-register:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(30, 64, 175, 0.25);
        }
        
        .password-strength {
            height: 4px;
            border-radius: 2px;
            margin-top: 5px;
            transition: all 0.3s ease;
        }
        
        .strength-weak { background-color: #dc2626; width: 25%; }
        .strength-medium { background-color: #d97706; width: 50%; }
        .strength-strong { background-color: #059669; width: 75%; }
        .strength-very-strong { background-color: #065f46; width: 100%; }
        
        /* Animaciones */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .animate-fade-in {
            animation: fadeIn 0.4s ease-out;
        }
        
        /* Navbar y Footer más pequeños y sobrios */
        .navbar {
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            height: 60px;
        }
        
        .footer {
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(8px);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        /* Mejoras de contraste */
        .text-primary-dark {
            color: #1e3a8a;
        }
        
        .border-primary-dark {
            border-color: #1e3a8a;
        }
        
        .bg-primary-dark {
            background-color: #1e3a8a;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col">
    <!-- Navbar más pequeño -->
    <nav class="navbar text-white">
        <div class="container mx-auto px-4 h-full">
            <div class="flex justify-between items-center h-full">
                <div class="flex items-center space-x-3">
                    <div class="flex items-center space-x-2">
                        <div>
                           
                        </div>
                    </div>
                </div>
                <div class="flex items-center space-x-3">
                    <a href="javascript:history.back()" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center text-white">
                                Volver
                            </a>


                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="flex-1 flex items-center justify-center py-6 px-4">
        <div class="register-container w-full max-w-2xl animate-fade-in">
            <!-- Header -->
            <div class="register-logo">
                <div class="logo-icon">
                    <i class="fas fa-user-plus text-2xl"></i>
                </div>
                <h2 class="text-xl font-bold mb-2">Registro de Personal</h2>
                <p class="opacity-90 text-sm">Complete sus datos para registrarse en el sistema</p>
            </div>

            <!-- Form -->
            <div class="p-6 md:p-8">
                <?php if ($error): ?>
                    <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg animate-fade-in" role="alert">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-circle mr-2"></i>
                            <span class="text-sm"><?php echo $error; ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="space-y-5">
                    <!-- DNI y Rango -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="dni" class="block text-sm font-medium text-gray-700 mb-2">
                                DNI <span class="text-red-500">*</span>
                            </label>
                            <input type="text" 
                                   class="form-input w-full" 
                                   id="dni" 
                                   name="dni" 
                                   required 
                                   pattern="[0-9]{8}" 
                                   title="Ingrese 8 dígitos numéricos"
                                   placeholder="Ej: 12345678"
                                   maxlength="8">
                            <div class="text-xs text-gray-500 mt-1">8 dígitos sin puntos ni espacios</div>
                        </div>
                        
                        <div>
                            <label for="rango" class="block text-sm font-medium text-gray-700 mb-2">
                                Jerarquía <span class="text-red-500">*</span>
                            </label>
                            <input type="text" 
                                   class="form-input w-full" 
                                   id="rango" 
                                   name="rango" 
                                   required
                                   placeholder="Ej: Oficial Principal">
                        </div>
                    </div>

                    <!-- Nombre y Apellido -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="nombre" class="block text-sm font-medium text-gray-700 mb-2">
                                Nombre <span class="text-red-500">*</span>
                            </label>
                            <input type="text" 
                                   class="form-input w-full" 
                                   id="nombre" 
                                   name="nombre" 
                                   required
                                   placeholder="Ej: Juan">
                        </div>
                        
                        <div>
                            <label for="apellido" class="block text-sm font-medium text-gray-700 mb-2">
                                Apellido <span class="text-red-500">*</span>
                            </label>
                            <input type="text" 
                                   class="form-input w-full" 
                                   id="apellido" 
                                   name="apellido" 
                                   required
                                   placeholder="Ej: Pérez">
                        </div>
                    </div>

                    <!-- Unidad -->
                    <div>
                        <label for="unidad" class="block text-sm font-medium text-gray-700 mb-2">
                            Unidad <span class="text-red-500">*</span>
                        </label>
                        <select class="form-input w-full" id="unidad" name="unidad" required>
                            <option value="">Seleccione una unidad</option>
                            <option value="URC">URC</option>
                            <option value="URS">URS</option>
                            <option value="URN">URN</option>
                            <option value="URE">URE</option>
                            <option value="URO">URO</option>
                        </select>
                    </div>

                    <!-- Contraseñas -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                                Contraseña <span class="text-red-500">*</span>
                            </label>
                            <input type="password" 
                                   class="form-input w-full" 
                                   id="password" 
                                   name="password" 
                                   required 
                                   minlength="6" 
                                   placeholder="Mínimo 6 caracteres">
                            <div id="password-strength" class="password-strength"></div>
                            <div class="text-xs text-gray-500 mt-1" id="password-hint"></div>
                        </div>
                        
                        <div>
                            <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">
                                Confirmar Contraseña <span class="text-red-500">*</span>
                            </label>
                            <input type="password" 
                                   class="form-input w-full" 
                                   id="confirm_password" 
                                   name="confirm_password" 
                                   required
                                   placeholder="Repita su contraseña">
                            <div class="text-xs text-gray-500 mt-1" id="password-match"></div>
                        </div>
                    </div>

                    <!-- Botón de Registro -->
                    <button type="submit" class="btn-register text-white w-full py-3 text-base font-semibold mt-2">
                        <i class="fas fa-user-plus mr-2"></i>
                        Registrar Cuenta
                    </button>
                </form>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer más pequeño -->
    <footer class="footer text-white py-4">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-sm">
                <div>
                    <h3 class="font-semibold mb-2">Aula Virtual Capacitaciones</h3>
                    <p class="opacity-80 text-xs">
                        Plataforma de capacitación profesional para el personal policial.
                    </p>
                </div>
                
            </div>
            <div class="border-t border-white/20 mt-4 pt-4 text-center text-xs opacity-70">
                <p>&copy; 2024 Aula Virtual Capacitaciones. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>

    <script>
        // Validación en tiempo real de contraseñas coincidentes
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const passwordMatch = document.getElementById('password-match');
        const passwordStrength = document.getElementById('password-strength');
        const passwordHint = document.getElementById('password-hint');

        function checkPasswordMatch() {
            const password = passwordInput.value;
            const confirmPassword = confirmPasswordInput.value;
            
            if (confirmPassword === '') {
                passwordMatch.textContent = '';
                confirmPasswordInput.classList.remove('border-red-500', 'border-green-500');
            } else if (password !== confirmPassword) {
                passwordMatch.innerHTML = '<i class="fas fa-times text-red-500 mr-1"></i> Las contraseñas no coinciden';
                confirmPasswordInput.classList.add('border-red-500');
                confirmPasswordInput.classList.remove('border-green-500');
            } else {
                passwordMatch.innerHTML = '<i class="fas fa-check text-green-500 mr-1"></i> Las contraseñas coinciden';
                confirmPasswordInput.classList.add('border-green-500');
                confirmPasswordInput.classList.remove('border-red-500');
            }
        }

        function checkPasswordStrength() {
            const password = passwordInput.value;
            let strength = 0;
            let hint = '';

            if (password.length >= 6) strength++;
            if (password.match(/[a-z]+/)) strength++;
            if (password.match(/[A-Z]+/)) strength++;
            if (password.match(/[0-9]+/)) strength++;
            if (password.match(/[!@#$%^&*(),.?":{}|<>]+/)) strength++;

            // Actualizar barra de fuerza
            passwordStrength.className = 'password-strength';
            if (password.length > 0) {
                if (strength <= 2) {
                    passwordStrength.classList.add('strength-weak');
                    hint = 'Contraseña débil';
                } else if (strength === 3) {
                    passwordStrength.classList.add('strength-medium');
                    hint = 'Contraseña media';
                } else if (strength === 4) {
                    passwordStrength.classList.add('strength-strong');
                    hint = 'Contraseña fuerte';
                } else {
                    passwordStrength.classList.add('strength-very-strong');
                    hint = 'Contraseña muy fuerte';
                }
            }

            passwordHint.textContent = hint;
        }

        // Validación de DNI
        document.getElementById('dni').addEventListener('input', function() {
            const dni = this.value;
            if (dni.length !== 8 || !/^\d+$/.test(dni)) {
                this.setCustomValidity('El DNI debe tener exactamente 8 dígitos numéricos');
                this.classList.add('border-red-500');
            } else {
                this.setCustomValidity('');
                this.classList.remove('border-red-500');
                this.classList.add('border-green-500');
            }
        });

        // Event listeners
        passwordInput.addEventListener('input', checkPasswordStrength);
        confirmPasswordInput.addEventListener('input', checkPasswordMatch);
        passwordInput.addEventListener('input', checkPasswordMatch);

        // Animación de entrada para los campos
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('.form-input');
            inputs.forEach((input, index) => {
                input.style.animationDelay = `${index * 0.1}s`;
                input.classList.add('animate-fade-in');
            });
        });
    </script>
</body>
</html>