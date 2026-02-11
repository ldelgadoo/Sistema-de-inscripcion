<?php
session_start();

// Registrar cierre de sesión en auditoría
if (isset($_SESSION['usuario_id'])) {
    require_once 'config/database.php';
    $conn = conectarDB();
    
    $usuario_id = $_SESSION['usuario_id'];
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    // Registrar logout en auditoría
    $sql = "INSERT INTO auditoria (usuario_id, tabla_afectada, accion, registro_id, ip_address, user_agent) 
            VALUES (?, 'usuarios', 'LOGOUT', ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiss", $usuario_id, $usuario_id, $ip_address, $user_agent);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}

// Destruir todas las variables de sesión
$_SESSION = array();

// Si se desea destruir la sesión completamente, borra también la cookie de sesión
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], 
        $params["domain"],
        $params["secure"], 
        $params["httponly"]
    );
}

// Finalmente, destruir la sesión
session_destroy();

// Redirigir al login con mensaje
header('Location: login.php?msg=logout');
exit();
?>