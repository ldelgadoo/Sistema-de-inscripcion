<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// ... resto del código
// Verificar si el usuario está logueado
function requireLogin() {
    if (!isset($_SESSION['usuario_id'])) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header('Location: ../login.php?error=no_auth');
        exit();
    }
}

// Verificar si el usuario es administrador
function requireAdmin() {
    requireLogin();
    if (!isset($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] != 'admin') {
        header('Location: ../dashboard.php?error=no_permission');
        exit();
    }
}

// Verificar roles específicos
function requireRole($roles) {
    requireLogin();
    if (!isset($_SESSION['usuario_rol']) || !in_array($_SESSION['usuario_rol'], (array)$roles)) {
        header('Location: ../dashboard.php?error=no_permission');
        exit();
    }
}

// Obtener información del usuario actual
function getCurrentUser() {
    if (isset($_SESSION['usuario_id'])) {
        return [
            'id' => $_SESSION['usuario_id'],
            'nombre' => $_SESSION['usuario_nombre'],
            'email' => $_SESSION['usuario_email'],
            'rol' => $_SESSION['usuario_rol']
        ];
    }
    return null;
}

// Registrar actividad en auditoría
function registrarAuditoria($tabla, $accion, $registro_id, $datos_anteriores = null, $datos_nuevos = null) {
    require_once '../config/database.php';
    $conn = conectarDB();
    
    $usuario_id = $_SESSION['usuario_id'] ?? null;
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $sql = "INSERT INTO auditoria (usuario_id, tabla_afectada, accion, registro_id, datos_anteriores, datos_nuevos, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ississss", 
        $usuario_id, 
        $tabla, 
        $accion, 
        $registro_id,
        $datos_anteriores,
        $datos_nuevos,
        $ip_address,
        $user_agent
    );
    
    $stmt->execute();
    $stmt->close();
    $conn->close();
}

// Función para formatear fecha
function formatDate($date, $format = 'd/m/Y') {
    if (empty($date)) return '';
    $timestamp = strtotime($date);
    return date($format, $timestamp);
}

// Función para sanitizar entrada
function sanitizeInput($input) {
    if (is_array($input)) {
        return array_map('sanitizeInput', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}
?>