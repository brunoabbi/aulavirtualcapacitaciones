<?php
require_once 'config/database.php';
require_once 'auth_check.php';

// Verificar que el usuario sea administrador
checkAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php?error=metodo_no_permitido');
    exit;
}

if (!isset($_POST['accion'])) {
    header('Location: dashboard.php?error=accion_no_especificada');
    exit;
}

$accion = $_POST['accion'];

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    if ($accion === 'crear') {
        // Validar campos obligatorios
        $campos_obligatorios = ['titulo', 'fecha_inicio', 'fecha_fin', 'modalidad_id', 'descripcion', 'cupo_maximo'];
        foreach ($campos_obligatorios as $campo) {
            if (!isset($_POST[$campo]) || empty($_POST[$campo])) {
                header('Location: dashboard.php?error=campo_obligatorio&campo=' . $campo);
                exit;
            }
        }
        
        // Procesar imagen si se subió
        $imagen_url = NULL;
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $directorio_imagenes = 'uploads/cursos/';
            
            // Crear directorio si no existe
            if (!file_exists($directorio_imagenes)) {
                mkdir($directorio_imagenes, 0777, true);
            }
            
            // Validar tipo de archivo
            $tipos_permitidos = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            $tipo_archivo = $_FILES['imagen']['type'];
            
            if (!in_array($tipo_archivo, $tipos_permitidos)) {
                header('Location: dashboard.php?error=tipo_imagen_no_valido');
                exit;
            }
            
            // Generar nombre único para la imagen
            $extension = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
            $nombre_imagen = uniqid() . '_' . time() . '.' . $extension;
            $ruta_imagen = $directorio_imagenes . $nombre_imagen;
            
            // Mover archivo al directorio de uploads
            if (move_uploaded_file($_FILES['imagen']['tmp_name'], $ruta_imagen)) {
                $imagen_url = $ruta_imagen;
            } else {
                header('Location: dashboard.php?error=error_subir_imagen');
                exit;
            }
        }
        
        // Insertar nuevo curso
        $stmt = $conn->prepare("INSERT INTO cursos (titulo, fecha_inicio, fecha_fin, modalidad_id, descripcion, cupo_maximo, instructor, lugar, estado, imagen_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $resultado = $stmt->execute([
            $_POST['titulo'],
            $_POST['fecha_inicio'],
            $_POST['fecha_fin'],
            $_POST['modalidad_id'],
            $_POST['descripcion'],
            $_POST['cupo_maximo'],
            $_POST['instructor'] ?? NULL,
            $_POST['lugar'] ?? NULL,
            'proximo', // Estado por defecto
            $imagen_url
        ]);
        
        if ($resultado) {
            header('Location: dashboard.php?success=curso_creado&id=' . $conn->lastInsertId());
            exit;
        } else {
            header('Location: dashboard.php?error=error_crear_curso');
            exit;
        }
        
    } elseif ($accion === 'editar') {
        // Validar campos obligatorios
        if (!isset($_POST['curso_id']) || empty($_POST['curso_id'])) {
            header('Location: cursos.php?error=id_no_proporcionado');
            exit;
        }
        
        $campos_obligatorios = ['titulo', 'fecha_inicio', 'fecha_fin', 'modalidad_id', 'descripcion', 'cupo_maximo', 'estado'];
        foreach ($campos_obligatorios as $campo) {
            if (!isset($_POST[$campo]) || empty($_POST[$campo])) {
                header('Location: cursos.php?error=campo_obligatorio&campo=' . $campo);
                exit;
            }
        }
        
        // Procesar imagen si se subió
        $imagen_url = NULL;
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $directorio_imagenes = 'uploads/cursos/';
            
            // Crear directorio si no existe
            if (!file_exists($directorio_imagenes)) {
                mkdir($directorio_imagenes, 0777, true);
            }
            
            // Validar tipo de archivo
            $tipos_permitidos = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            $tipo_archivo = $_FILES['imagen']['type'];
            
            if (!in_array($tipo_archivo, $tipos_permitidos)) {
                header('Location: cursos.php?error=tipo_imagen_no_valido');
                exit;
            }
            
            // Generar nombre único para la imagen
            $extension = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
            $nombre_imagen = uniqid() . '_' . time() . '.' . $extension;
            $ruta_imagen = $directorio_imagenes . $nombre_imagen;
            
            // Mover archivo al directorio de uploads
            if (move_uploaded_file($_FILES['imagen']['tmp_name'], $ruta_imagen)) {
                $imagen_url = $ruta_imagen;
                
                // Actualizar solo si la imagen se subió correctamente
                $stmt = $conn->prepare("UPDATE cursos SET titulo = ?, fecha_inicio = ?, fecha_fin = ?, modalidad_id = ?, descripcion = ?, cupo_maximo = ?, instructor = ?, lugar = ?, estado = ?, imagen_url = ? WHERE id = ?");
                $resultado = $stmt->execute([
                    $_POST['titulo'],
                    $_POST['fecha_inicio'],
                    $_POST['fecha_fin'],
                    $_POST['modalidad_id'],
                    $_POST['descripcion'],
                    $_POST['cupo_maximo'],
                    $_POST['instructor'] ?? NULL,
                    $_POST['lugar'] ?? NULL,
                    $_POST['estado'],
                    $imagen_url,
                    $_POST['curso_id']
                ]);
            } else {
                header('Location: cursos.php?error=error_subir_imagen');
                exit;
            }
        } else {
            // No actualizar la imagen si no se subió una nueva
            $stmt = $conn->prepare("UPDATE cursos SET titulo = ?, fecha_inicio = ?, fecha_fin = ?, modalidad_id = ?, descripcion = ?, cupo_maximo = ?, instructor = ?, lugar = ?, estado = ? WHERE id = ?");
            $resultado = $stmt->execute([
                $_POST['titulo'],
                $_POST['fecha_inicio'],
                $_POST['fecha_fin'],
                $_POST['modalidad_id'],
                $_POST['descripcion'],
                $_POST['cupo_maximo'],
                $_POST['instructor'] ?? NULL,
                $_POST['lugar'] ?? NULL,
                $_POST['estado'],
                $_POST['curso_id']
            ]);
        }
        
        if ($resultado) {
            header('Location: cursos.php?success=curso_actualizado&id=' . $_POST['curso_id']);
            exit;
        } else {
            header('Location: cursos.php?error=error_actualizar_curso');
            exit;
        }
        
    } elseif ($accion === 'eliminar') {
        // Validar que se proporcionó un ID de curso
        if (!isset($_POST['curso_id']) || empty($_POST['curso_id'])) {
            header('Location: cursos.php?error=id_no_proporcionado');
            exit;
        }
        
        $curso_id = $_POST['curso_id'];
        
        // Primero, obtener la información del curso para eliminar la imagen
        $stmt = $conn->prepare("SELECT imagen_url FROM cursos WHERE id = ?");
        $stmt->execute([$curso_id]);
        $curso = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Eliminar la imagen si existe
        if ($curso && !empty($curso['imagen_url']) && file_exists($curso['imagen_url'])) {
            unlink($curso['imagen_url']);
        }
        
        // Eliminar inscripciones relacionadas al curso
        $stmt = $conn->prepare("DELETE FROM inscripciones WHERE curso_id = ?");
        $stmt->execute([$curso_id]);
        
        // Eliminar materiales del curso
        $stmt = $conn->prepare("DELETE FROM materiales_curso WHERE curso_id = ?");
        $stmt->execute([$curso_id]);
        
        // Finalmente, eliminar el curso
        $stmt = $conn->prepare("DELETE FROM cursos WHERE id = ?");
        $resultado = $stmt->execute([$curso_id]);
        
        if ($resultado) {
            header('Location: cursos.php?success=curso_eliminado');
            exit;
        } else {
            header('Location: cursos.php?error=error_eliminar_curso');
            exit;
        }
        
    } else {
        header('Location: dashboard.php?error=accion_no_valida');
        exit;
    }
    
} catch (PDOException $e) {
    error_log("Error al procesar curso: " . $e->getMessage());
    header('Location: dashboard.php?error=error_basedatos');
    exit;
}
?>