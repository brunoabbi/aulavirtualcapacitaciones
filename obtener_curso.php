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

$cursoId = $_GET['id'];

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("SELECT * FROM cursos WHERE id = ?");
    $stmt->execute([$cursoId]);
    $curso = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($curso) {
        echo json_encode(['success' => true, 'curso' => $curso]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Curso no encontrado']);
    }
    
} catch (PDOException $e) {
    error_log("Error al obtener curso: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error en la base de datos']);
}
?>