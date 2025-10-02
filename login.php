<?php
session_start();
require_once 'config/database.php';

// Mostrar mensaje de registro exitoso si existe
if (isset($_GET['registered']) && $_GET['registered'] == 1) {
    $success_message = 'Registro completado. Ahora puede iniciar sesión.';
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dni = trim($_POST['dni']);
    $password = $_POST['password'];

    try {
        $db = new Database();
        $conn = $db->getConnection();

        $stmt = $conn->prepare("SELECT * FROM usuarios WHERE dni = :dni AND estado = 'activo'");
        $stmt->bindParam(':dni', $dni);
        $stmt->execute();

        if ($stmt->rowCount() === 1) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($password === $user['password']) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_dni'] = $user['dni'];
                $_SESSION['user_name'] = $user['nombre'] . ' ' . $user['apellido'];
                $_SESSION['user_rol'] = $user['rol'];

                if ($user['rol'] === 'admin') {
                    header('Location: dashboard.php');
                } else {
                    header('Location: cursos_usuario.php');
                }
                exit();
            } else {
                $error = 'Credenciales incorrectas';
            }
        } else {
            $error = 'Credenciales incorrectas';
        }
    } catch (PDOException $e) {
        $error = 'Error en el sistema: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Aula Virtual</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
        }

        .login-container {
            background-color: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 400px;
            padding: 2rem;
            margin: 20px;
        }

        .login-logo {
            text-align: center;
            margin-bottom: 2rem;
        }

        .login-logo img {
            height: 80px;
            margin-bottom: 15px;
        }
        
        .form-label {
            font-weight: 500;
        }
        
        .btn-primary {
            background-color: #0d6efd;
            border-color: #0d6efd;
            padding: 10px;
            font-weight: 500;
        }
        
        .btn-primary:hover {
            background-color: #0a58ca;
            border-color: #0a58ca;
        }
    </style>
</head>

<body>
    <div class="login-container">
        <div class="login-logo">
            <img src="assets/logo.png" alt="Logo" class="img-fluid">
            <h3 class="mt-2">Aula Virtual </h3>
            <p class="text-muted">Ingrese sus credenciales para continuar</p>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label for="dni" class="form-label">DNI <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="dni" name="dni" required autofocus
                    pattern="[0-9]{8}" title="Ingrese 8 dígitos numéricos"
                    placeholder="Ej: 12345678">
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Contraseña <span class="text-danger">*</span></label>
                <input type="password" class="form-control" id="password" name="password" required
                    placeholder="Ingrese su contraseña">
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2">Iniciar Sesión</button>
        </form>

        <div class="mt-3 text-center">
            <small class="text-muted">¿No tienes cuenta? <a href="register.php">Regístrate aquí</a></small>
            <br>
            <small class="text-muted">Sistema de Capacitación Policial</small>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validación de DNI en tiempo real
        document.getElementById('dni').addEventListener('input', function() {
            if (this.value.length !== 8 || !/^\d+$/.test(this.value)) {
                this.setCustomValidity('El DNI debe tener exactamente 8 dígitos numéricos');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>

</html>