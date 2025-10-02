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
    
    $stmt = $conn->prepare("SELECT * FROM personal_policial WHERE id = ?");
    $stmt->execute([$personalId]);
    $personal = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($personal) {
        echo json_encode(['success' => true, 'personal' => $personal]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Personal no encontrado']);
    }
    
} catch (PDOException $e) {
    error_log("Error al obtener personal: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error en la base de datos']);
}
?>