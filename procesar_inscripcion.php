<?php
require_once 'config/database.php';
require_once 'auth_check.php';
checkCursante();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

if (!isset($_POST['accion']) || !isset($_POST['curso_id'])) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit;
}

$accion = $_POST['accion'];
$curso_id = $_POST['curso_id'];
$user_id = $_SESSION['user_id'];

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    if ($accion === 'inscribir') {
        // Verificar si ya está inscrito
        $stmt = $conn->prepare("SELECT id FROM inscripciones WHERE personal_id = ? AND curso_id = ?");
        $stmt->execute([$user_id, $curso_id]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => false, 'message' => 'Ya estás inscrito en este curso']);
            exit;
        }
        
        // Verificar cupos disponibles
        $stmt = $conn->prepare("SELECT cupo_maximo, (SELECT COUNT(*) FROM inscripciones WHERE curso_id = ?) as inscritos FROM cursos WHERE id = ?");
        $stmt->execute([$curso_id, $curso_id]);
        $curso = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($curso['inscritos'] >= $curso['cupo_maximo']) {
            echo json_encode(['success' => false, 'message' => 'No hay cupos disponibles para este curso']);
            exit;
        }
        
        // Inscribir al usuario
        $stmt = $conn->prepare("INSERT INTO inscripciones (personal_id, curso_id, estado, fecha_inscripcion) VALUES (?, ?, 'inscrito', NOW())");
        $resultado = $stmt->execute([$user_id, $curso_id]);
        
        if ($resultado) {
            echo json_encode(['success' => true, 'message' => 'Inscripción realizada correctamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al realizar la inscripción']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
    
} catch (PDOException $e) {
    error_log("Error al procesar inscripción: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error en la base de datos']);
}
?>