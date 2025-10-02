<?php
require_once 'config/database.php';
require_once 'auth_check.php';

// Verificar que el usuario sea administrador
checkAdmin();

// Establecer header JSON primero
header('Content-Type: application/json');

if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID no proporcionado']);
    exit;
}

$personalId = $_GET['id'];

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Obtener información del personal
    $stmt = $conn->prepare("SELECT * FROM personal_policial WHERE id = ?");
    $stmt->execute([$personalId]);
    $personal = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$personal) {
        echo json_encode(['success' => false, 'message' => 'Personal no encontrado']);
        exit;
    }
    
    // Obtener historial de cursos
    $stmt = $conn->prepare("
        SELECT c.titulo, c.fecha_inicio, c.fecha_fin, m.nombre as modalidad, 
               i.calificacion, i.estado, i.fecha_inscripcion, i.fecha_completado
        FROM inscripciones i 
        JOIN cursos c ON i.curso_id = c.id 
        JOIN modalidades m ON c.modalidad_id = m.id
        WHERE i.personal_id = ?
        ORDER BY i.fecha_inscripcion DESC
    ");
    $stmt->execute([$personalId]);
    $cursos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true, 
        'personal' => $personal,
        'cursos' => $cursos
    ]);
    
} catch (PDOException $e) {
    error_log("Error al obtener historial: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error en la base de datos']);
}
?>