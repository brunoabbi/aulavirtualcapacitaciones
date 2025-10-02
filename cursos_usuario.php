<?php
require_once 'auth_check.php';
checkCursante(); // Solo usuarios logueados

// Obtener cursos disponibles para el usuario
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

try {
    // Obtener cursos disponibles
    $stmt = $conn->prepare("
        SELECT c.*, m.nombre as modalidad_nombre, 
               (SELECT COUNT(*) FROM inscripciones i WHERE i.curso_id = c.id AND i.personal_id = :user_id) as inscrito
        FROM cursos c 
        LEFT JOIN modalidades m ON c.modalidad_id = m.id 
        WHERE c.estado = 'activo' OR c.estado = 'proximo'
        ORDER BY c.fecha_inicio DESC
    ");
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $cursos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener historial de cursos del usuario
    $stmt_historial = $conn->prepare("
        SELECT c.titulo, c.fecha_inicio, c.fecha_fin, m.nombre as modalidad, 
               i.calificacion, i.estado, i.fecha_inscripcion, i.fecha_completado
        FROM inscripciones i 
        JOIN cursos c ON i.curso_id = c.id 
        JOIN modalidades m ON c.modalidad_id = m.id
        WHERE i.personal_id = :user_id
        ORDER BY i.fecha_inscripcion DESC
    ");
    $stmt_historial->bindParam(':user_id', $_SESSION['user_id']);
    $stmt_historial->execute();
    $historial_cursos = $stmt_historial->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $cursos = [];
    $historial_cursos = [];
    error_log("Error al obtener cursos: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Cursos - Aula Virtual</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        .badge-aprobado {
            background-color: #28a745;
        }
        .badge-desaprobado {
            background-color: #dc3545;
        }
        .badge-en-curso {
            background-color: #17a2b8;
        }
        .nav-tabs .nav-link.active {
            font-weight: bold;
            border-bottom: 3px solid #0d6efd;
        }
        .card-curso {
            transition: transform 0.2s;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            height: 100%;
        }
        .card-curso:hover {
            transform: translateY(-5px);
        }
        .card-curso .card-img-top {
            height: 160px;
            object-fit: cover;
        }
    </style>
</head>
<body>
    <!-- Navbar simplificado para usuarios -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="cursos_usuario.php">
                <i class="fas fa-shield-alt me-2"></i>
                Aula Virtual Policial
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="cursos_usuario.php">
                            <i class="fas fa-book me-1"></i> Mis Cursos
                        </a>
                    </li>
                    <li class="nav-item">
                        <span class="nav-link">Bienvenido, <?php echo $_SESSION['user_name']; ?></span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i> Cerrar Sesión
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2 class="mb-4">Mis Cursos</h2>
        
        <ul class="nav nav-tabs mb-4" id="myTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="disponibles-tab" data-bs-toggle="tab" data-bs-target="#disponibles" type="button" role="tab">Cursos Disponibles</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="historial-tab" data-bs-toggle="tab" data-bs-target="#historial" type="button" role="tab">Mi Historial</button>
            </li>
        </ul>
        
        <div class="tab-content" id="myTabContent">
            <!-- Pestaña de Cursos Disponibles -->
            <div class="tab-pane fade show active" id="disponibles" role="tabpanel">
                <div class="row">
                    <?php if (count($cursos) > 0): ?>
                        <?php foreach ($cursos as $curso): ?>
                        <div class="col-md-4 mb-4">
                            <div class="card card-curso h-100">
                                <?php if (!empty($curso['imagen_url'])): ?>
                                    <img src="<?php echo $curso['imagen_url']; ?>" class="card-img-top" alt="<?php echo $curso['titulo']; ?>">
                                <?php else: ?>
                                    <img src="https://images.unsplash.com/photo-1581578021517-5d8ad8597852?ixlib=rb-4.0.3&ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&auto=format&fit=crop&w=1170&q=80" 
                                         class="card-img-top" alt="<?php echo $curso['titulo']; ?>">
                                <?php endif; ?>
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo $curso['titulo']; ?></h5>
                                    <p class="card-text"><?php echo substr($curso['descripcion'], 0, 100); ?>...</p>
                                    <p><strong>Modalidad:</strong> <?php echo $curso['modalidad_nombre']; ?></p>
                                    <p><strong>Fecha:</strong> <?php echo date('d/m/Y', strtotime($curso['fecha_inicio'])); ?> - <?php echo date('d/m/Y', strtotime($curso['fecha_fin'])); ?></p>
                                    <p><strong>Cupos:</strong> <?php echo $curso['cupo_maximo']; ?></p>
                                    
                                    <?php if ($curso['inscrito'] > 0): ?>
                                        <span class="badge bg-success">Ya inscrito</span>
                                    <?php else: ?>
                                        <button class="btn btn-primary btn-sm" onclick="inscribirEnCurso(<?php echo $curso['id']; ?>)">
                                            Inscribirse
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="alert alert-info">No hay cursos disponibles en este momento.</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Pestaña de Historial -->
            <div class="tab-pane fade" id="historial" role="tabpanel">
                <?php if (count($historial_cursos) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Curso</th>
                                    <th>Fecha Inicio</th>
                                    <th>Fecha Fin</th>
                                    <th>Modalidad</th>
                                    <th>Calificación</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($historial_cursos as $curso): ?>
                                    <tr>
                                        <td><?php echo $curso['titulo']; ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($curso['fecha_inicio'])); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($curso['fecha_fin'])); ?></td>
                                        <td><?php echo $curso['modalidad']; ?></td>
                                        <td>
                                            <?php if ($curso['calificacion']): ?>
                                                <?php echo $curso['calificacion']; ?>
                                                <?php if ($curso['calificacion'] >= 6): ?>
                                                    <span class="badge badge-aprobado">Aprobado</span>
                                                <?php else: ?>
                                                    <span class="badge badge-desaprobado">Desaprobado</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $badge_class = '';
                                            switch ($curso['estado']) {
                                                case 'completado':
                                                    $badge_class = 'bg-success';
                                                    break;
                                                case 'inscrito':
                                                    $badge_class = 'bg-primary';
                                                    break;
                                                case 'abandonado':
                                                    $badge_class = 'bg-danger';
                                                    break;
                                                case 'en_progreso':
                                                    $badge_class = 'bg-warning';
                                                    break;
                                                default:
                                                    $badge_class = 'bg-secondary';
                                            }
                                            ?>
                                            <span class="badge <?php echo $badge_class; ?>">
                                                <?php 
                                                $estado_text = '';
                                                switch ($curso['estado']) {
                                                    case 'completado':
                                                        $estado_text = 'Completado';
                                                        break;
                                                    case 'inscrito':
                                                        $estado_text = 'Inscrito';
                                                        break;
                                                    case 'abandonado':
                                                        $estado_text = 'Abandonado';
                                                        break;
                                                    case 'en_progreso':
                                                        $estado_text = 'En progreso';
                                                        break;
                                                    default:
                                                        $estado_text = $curso['estado'];
                                                }
                                                echo $estado_text;
                                                ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">No tienes historial de cursos aún.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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
    </script>
</body>
</html>