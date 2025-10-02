<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function checkLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function checkAdmin() {
    checkLogin();
    
    if (!isset($_SESSION['user_rol']) || $_SESSION['user_rol'] !== 'admin') {
        header('Location: cursos_usuario.php');
        exit;
    }
}

function checkCursante() {
    checkLogin();
    
    if (!isset($_SESSION['user_rol']) || $_SESSION['user_rol'] !== 'user') {
        header('Location: dashboard.php');
        exit;
    }
}

function getUserRole() {
    return isset($_SESSION['user_rol']) ? $_SESSION['user_rol'] : null;
}

// Verificar si el usuario está intentando acceder con un DNI que no es de 8 dígitos
if (isset($_SESSION['user_dni']) && $_SESSION['user_dni'] !== 'admin') {
    if (strlen($_SESSION['user_dni']) !== 8 || !is_numeric($_SESSION['user_dni'])) {
        // Forzar cierre de sesión si el DNI no tiene 8 dígitos
        session_destroy();
        header('Location: login.php?error=invalid_dni');
        exit;
    }
}

// Añadir esta función al final para verificar el rol de usuario regular
function checkUser() {
    checkLogin();
    
    if (!isset($_SESSION['user_rol']) || $_SESSION['user_rol'] !== 'user') {
        header('Location: dashboard.php');
        exit;
    }
}