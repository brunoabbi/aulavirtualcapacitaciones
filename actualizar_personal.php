<?php
require_once 'config/database.php';
require_once 'auth_check.php';

// Verificar que el usuario sea administrador
checkAdmin();

// Establecer header JSON primero
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

if (!isset($_POST['personal_id']) || empty($_POST['personal_id'])) {
    echo json_encode(['success' => false, 'message' => 'ID no proporcionado']);
    exit;
}

$personalId = $_POST['personal_id'];
$apellido = $_POST['apellido'];
$nombre = $_POST['nombre'];
$rango = $_POST['rango'];
$unidad = $_POST['unidad'];
$estado = $_POST['estado'];

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("UPDATE personal_policial SET apellido = ?, nombre = ?, rango = ?, unidad = ?, estado = ? WHERE id = ?");
    $resultado = $stmt->execute([$apellido, $nombre, $rango, $unidad, $estado, $personalId]);
    
    if ($resultado) {
        echo json_encode(['success' => true, 'message' => 'Datos actualizados correctamente']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al actualizar los datos']);
    }
    
} catch (PDOException $e) {
    error_log("Error al actualizar personal: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error en la base de datos']);
}
?>