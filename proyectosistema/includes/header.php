<?php
// 1. GESTIÓN DE SESIÓN (Evita el aviso de sesión activa)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. CARGA DE BASE DE DATOS (Ruta absoluta para evitar errores de carpeta)
// Usamos __DIR__ para que PHP sepa exactamente dónde buscar
if (!function_exists('conectarDB')) {
    require_once __DIR__ . '/../config/database.php';
}

// 3. CONEXIÓN ÚNICA (Evita el error de "socket" y el tiempo excedido)
if (!isset($conn) || $conn === null) {
    $conn = conectarDB();
}

// 4. LÓGICA DE CONTADORES (Optimizada para no saturar el servidor)
$total_estudiantes_activos = 0;
$total_inscripciones_pendientes = 0;

if (isset($_SESSION['usuario_id'])) {
    // Consulta rápida de estudiantes
    $resEst = $conn->query("SELECT COUNT(*) as total FROM estudiantes WHERE estado = 'activo'");
    if ($resEst) $total_estudiantes_activos = $resEst->fetch_assoc()['total'];

    // Consulta rápida de inscripciones
    $resIns = $conn->query("SELECT COUNT(*) as total FROM inscripciones WHERE estado = 'pendiente'");
    if ($resIns) $total_inscripciones_pendientes = $resIns->fetch_assoc()['total'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' - Sistema' : 'Sistema de Inscripción'; ?></title>
    
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #4361ee; --primary-dark: #3a56d4; --secondary: #7209b7;
            --success: #2ecc71; --warning: #f39c12; --danger: #e74c3c;
            --light: #f8f9fa; --dark: #2c3e50; --border-radius: 12px;
            --box-shadow: 0 4px 6px rgba(0,0,0,0.1); --transition: all 0.3s ease;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f7fb; color: var(--dark); min-height: 100vh; }
        .header { background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); color: white; padding: 0 30px; position: sticky; top: 0; z-index: 1000; }
        .header-top { display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .logo { display: flex; align-items: center; gap: 12px; text-decoration: none; color: white; }
        .logo-icon { font-size: 2em; background: rgba(255,255,255,0.2); width: 45px; height: 45px; border-radius: 10px; display: flex; align-items: center; justify-content: center; }
        .user-info { display: flex; align-items: center; gap: 15px; }
        .user-profile { display: flex; align-items: center; gap: 10px; padding: 5px 15px; background: rgba(255,255,255,0.1); border-radius: 50px; }
        .user-avatar { width: 32px; height: 32px; border-radius: 50%; background: white; color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: bold; }
        .logout-btn { color: white; text-decoration: none; font-size: 0.85em; border: 1px solid white; padding: 5px 12px; border-radius: 20px; transition: 0.3s; }
        .logout-btn:hover { background: white; color: var(--primary); }
        .nav-menu { display: flex; list-style: none; padding: 10px 0; gap: 10px; }
        .nav-link { color: rgba(255,255,255,0.8); text-decoration: none; padding: 8px 15px; border-radius: 8px; font-size: 0.9em; transition: 0.3s; }
        .nav-link:hover, .nav-link.active { background: rgba(255,255,255,0.2); color: white; }
        .badge { background: var(--danger); color: white; font-size: 0.7em; padding: 2px 7px; border-radius: 10px; margin-left: 5px; }
    </style>
</head>
<body>
    <header class="header">
        <div class="container" style="max-width: 1400px; margin: 0 auto;">
            <div class="header-top">
                <a href="../dashboard.php" class="logo">
                    <div class="logo-icon">🎓</div>
                    <div>
                        <h1 style="font-size: 1.2em; margin: 0;">Sistema Académico</h1>
                        <p style="font-size: 0.7em; opacity: 0.8; margin: 0;">Panel de Gestión</p>
                    </div>
                </a>
                
                <div class="user-info">
                    <?php if (isset($_SESSION['usuario_id'])): ?>
                        <div class="user-profile">
                            <div class="user-avatar">
                                <?php echo strtoupper(substr($_SESSION['usuario_nombre'] ?? 'U', 0, 1)); ?>
                            </div>
                            <span style="font-size: 0.9em;"><?php echo htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario'); ?></span>
                        </div>
                        <a href="../logout.php" class="logout-btn">Salir</a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (isset($_SESSION['usuario_id'])): ?>
            <nav>
                <ul class="nav-menu">
                    <li><a href="../dashboard.php" class="nav-link">Dashboard</a></li>
                    <li>
                        <a href="../estudiantes/consultar.php" class="nav-link">
                            Estudiantes <?php if($total_estudiantes_activos > 0) echo "<span class='badge'>$total_estudiantes_activos</span>"; ?>
                        </a>
                    </li>
                    <li>
                        <a href="../inscripciones/consultar.php" class="nav-link">
                            Inscripciones <?php if($total_inscripciones_pendientes > 0) echo "<span class='badge'>$total_inscripciones_pendientes</span>"; ?>
                        </a>
                    </li>
                    <li><a href="../carreras/gestionar.php" class="nav-link">Carreras</a></li>
                    <?php if (($_SESSION['usuario_rol'] ?? '') == 'admin'): ?>
                        <li><a href="../usuarios/gestionar.php" class="nav-link">Usuarios</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </header>

    <main class="container" style="max-width: 1400px; margin: 0 auto; padding: 20px;">
        <?php 
        // Mostrar Mensajes de Éxito o Error (Flash Messages)
        if (isset($_SESSION['flash_message'])): ?>
            <div style="padding: 15px; border-radius: 8px; margin-bottom: 20px; 
                        background: <?php echo $_SESSION['flash_type'] == 'error' ? '#f8d7da' : '#d4edda'; ?>;
                        color: <?php echo $_SESSION['flash_type'] == 'error' ? '#721c24' : '#155724'; ?>;">
                <?php echo $_SESSION['flash_message']; unset($_SESSION['flash_message']); ?>
            </div>
        <?php endif; ?>