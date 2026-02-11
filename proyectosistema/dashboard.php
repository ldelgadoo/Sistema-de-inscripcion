<?php
// dashboard.php - VERSIÓN COMPLETA Y FUNCIONAL
session_start();

// Verificar si está logueado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

// Conectar a la base de datos
require_once 'config/database.php';

// Función segura para ejecutar consultas
function ejecutarConsultaSegura($sql) {
    global $conn;
    $result = $conn->query($sql);
    if ($result && $result !== false) {
        if (stripos($sql, 'SELECT') === 0) {
            $row = $result->fetch_assoc();
            return $row['total'] ?? 0;
        }
        return $result;
    }
    return 0;
}

$conn = conectarDB();

// Obtener estadísticas
$estudiantes_activos = 0;
$total_inscripciones = 0;
$carreras_activas = 0;
$inscripciones_pendientes = 0;
$usuarios_activos = 0;
$inscripciones_hoy = 0;

// Verificar tablas y obtener estadísticas
try {
    // Verificar tabla estudiantes
    $result = $conn->query("SHOW TABLES LIKE 'estudiantes'");
    if ($result && $result->num_rows > 0) {
        $estudiantes_activos = ejecutarConsultaSegura("SELECT COUNT(*) as total FROM estudiantes WHERE estado = 'activo'");
    }
    
    // Verificar tabla inscripciones
    $result = $conn->query("SHOW TABLES LIKE 'inscripciones'");
    if ($result && $result->num_rows > 0) {
        $total_inscripciones = ejecutarConsultaSegura("SELECT COUNT(*) as total FROM inscripciones");
        $inscripciones_pendientes = ejecutarConsultaSegura("SELECT COUNT(*) as total FROM inscripciones WHERE estado = 'pendiente'");
        $inscripciones_hoy = ejecutarConsultaSegura("SELECT COUNT(*) as total FROM inscripciones WHERE DATE(fecha_registro) = CURDATE()");
    }
    
    // Verificar tabla carreras
    $result = $conn->query("SHOW TABLES LIKE 'carreras'");
    if ($result && $result->num_rows > 0) {
        $carreras_activas = ejecutarConsultaSegura("SELECT COUNT(*) as total FROM carreras WHERE estado = 'activa'");
    }
    
    // Verificar tabla usuarios
    $result = $conn->query("SHOW TABLES LIKE 'usuarios'");
    if ($result && $result->num_rows > 0) {
        $usuarios_activos = ejecutarConsultaSegura("SELECT COUNT(*) as total FROM usuarios WHERE estado = 'activo'");
    }
    
} catch (Exception $e) {
    error_log("Error en dashboard: " . $e->getMessage());
}

// Obtener últimas inscripciones pendientes
$ultimas_inscripciones = [];
try {
    $sql = "SELECT i.*, e.nombres, e.apellidos, e.cedula, c.nombre as carrera_nombre
            FROM inscripciones i
            JOIN estudiantes e ON i.estudiante_id = e.id
            JOIN carreras c ON i.carrera_id = c.id
            WHERE i.estado = 'pendiente'
            ORDER BY i.fecha_registro DESC
            LIMIT 5";
    
    $result = $conn->query($sql);
    if ($result) {
        $ultimas_inscripciones = $result->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    error_log("Error al obtener últimas inscripciones: " . $e->getMessage());
}

// Obtener carreras más populares
$carreras_populares = [];
try {
    $sql = "SELECT c.nombre, c.codigo, COUNT(i.id) as total_inscripciones,
            c.cupo_maximo, c.cupo_disponible
            FROM carreras c
            LEFT JOIN inscripciones i ON c.id = i.carrera_id
            WHERE c.estado = 'activa'
            GROUP BY c.id
            ORDER BY total_inscripciones DESC
            LIMIT 5";
    
    $result = $conn->query($sql);
    if ($result) {
        $carreras_populares = $result->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    error_log("Error al obtener carreras populares: " . $e->getMessage());
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema de Inscripción</title>
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #7209b7;
            --success: #2ecc71;
            --warning: #f39c12;
            --danger: #e74c3c;
            --light: #f8f9fa;
            --dark: #2c3e50;
            --gray: #6c757d;
            --gray-light: #e9ecef;
            --border-radius: 12px;
            --box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #f5f7fb;
            color: var(--dark);
            min-height: 100vh;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* Header */
        .header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 30px;
            border-radius: var(--border-radius);
            margin-bottom: 30px;
            box-shadow: var(--box-shadow);
        }
        
        .header h1 {
            font-size: 2.2em;
            margin-bottom: 10px;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 1.1em;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--box-shadow);
            border-left: 5px solid var(--primary);
            transition: var(--transition);
            text-align: center;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        .stat-icon {
            font-size: 2.5em;
            margin-bottom: 15px;
        }
        
        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            color: var(--dark);
            margin: 10px 0;
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 0.95em;
            margin-bottom: 15px;
        }
        
        .stat-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9em;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .stat-link:hover {
            text-decoration: underline;
        }
        
        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        
        @media (max-width: 1200px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .card {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--gray-light);
        }
        
        .card-title {
            font-size: 1.4em;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
            border: none;
            cursor: pointer;
            font-size: 0.95em;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .btn-warning {
            background: var(--warning);
            color: white;
        }
        
        .btn-warning:hover {
            background: #e67e22;
            transform: translateY(-2px);
        }
        
        .btn-outline {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }
        
        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }
        
        .btn-sm {
            padding: 8px 16px;
            font-size: 0.9em;
        }
        
        /* Tables */
        .table-responsive {
            overflow-x: auto;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th {
            background: var(--gray-light);
            color: var(--dark);
            font-weight: 600;
            text-align: left;
            padding: 15px;
            font-size: 0.95em;
            border-bottom: 2px solid #dee2e6;
        }
        
        .data-table td {
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
            color: var(--dark);
        }
        
        .data-table tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-pending {
            background: rgba(243, 156, 18, 0.1);
            color: #e67e22;
        }
        
        .status-approved {
            background: rgba(46, 204, 113, 0.1);
            color: #27ae60;
        }
        
        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .action-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            text-decoration: none;
            color: var(--dark);
            border: 2px solid var(--gray-light);
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }
        
        .action-card:hover {
            border-color: var(--primary);
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .action-icon {
            width: 70px;
            height: 70px;
            border-radius: 20px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2em;
            color: white;
            margin-bottom: 20px;
        }
        
        .action-title {
            font-size: 1.2em;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--dark);
        }
        
        .action-desc {
            color: var(--gray);
            font-size: 0.95em;
            line-height: 1.5;
        }
        
        /* Progress Bar */
        .progress-bar {
            height: 10px;
            background: var(--gray-light);
            border-radius: 5px;
            overflow: hidden;
            margin: 10px 0;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            border-radius: 5px;
            transition: width 0.5s ease;
        }
        
        /* Alerts */
        .alert {
            padding: 20px;
            border-radius: var(--border-radius);
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .alert-warning {
            background: rgba(243, 156, 18, 0.1);
            color: #e67e22;
            border-left: 5px solid var(--warning);
        }
        
        .alert-info {
            background: rgba(52, 152, 219, 0.1);
            color: #2980b9;
            border-left: 5px solid #3498db;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: var(--gray);
        }
        
        .empty-state-icon {
            font-size: 3em;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        /* Navigation */
        .nav-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 20px;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2em;
        }
        
        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            border: 2px solid white;
            padding: 10px 25px;
            border-radius: 50px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: var(--transition);
        }
        
        .logout-btn:hover {
            background: white;
            color: var(--primary);
        }
    </style>
</head>
<body>
    <!-- Navigation Header -->
    <div class="nav-header">
        <div style="display: flex; align-items: center; gap: 20px;">
            <div style="font-size: 2em;">🎓</div>
            <div>
                <h2 style="color: var(--dark);">Sistema de Inscripción</h2>
                <p style="color: var(--gray); font-size: 0.9em;">Panel de Administración</p>
            </div>
        </div>
        
        <div class="user-info">
            <div class="user-avatar">
                <?php 
                $nombre = $_SESSION['usuario_nombre'] ?? 'U';
                echo strtoupper(substr($nombre, 0, 1)); 
                ?>
            </div>
            <div>
                <div style="font-weight: 600; color: var(--dark);">
                    <?php echo htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario'); ?>
                </div>
                <div style="font-size: 0.85em; color: var(--gray);">
                    <?php echo $_SESSION['usuario_rol'] ?? 'Usuario'; ?>
                </div>
            </div>
            <a href="logout.php" class="logout-btn" onclick="return confirm('¿Cerrar sesión?')">
                <span>🚪</span> Salir
            </a>
        </div>
    </div>

    <div class="container">
        <!-- Bienvenida -->
        <div class="header">
            <h1>¡Bienvenido, <?php echo htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario'); ?>!</h1>
            <p>Panel de control del sistema de gestión de inscripciones universitarias</p>
        </div>

        <!-- Estadísticas -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-number"><?php echo $estudiantes_activos; ?></div>
                <div class="stat-label">Estudiantes Activos</div>
                <a href="estudiantes/consultar.php" class="stat-link">
                    Ver todos →
                </a>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📝</div>
                <div class="stat-number"><?php echo $total_inscripciones; ?></div>
                <div class="stat-label">Total Inscripciones</div>
                <a href="inscripciones/consultar.php" class="stat-link">
                    Ver todas →
                </a>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">🎓</div>
                <div class="stat-number"><?php echo $carreras_activas; ?></div>
                <div class="stat-label">Carreras Activas</div>
                <a href="carreras/gestionar.php" class="stat-link">
                    Ver carreras →
                </a>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-number"><?php echo $inscripciones_pendientes; ?></div>
                <div class="stat-label">Pendientes de Revisión</div>
                <a href="inscripciones/consultar.php?estado=pendiente" class="stat-link">
                    Revisar ahora →
                </a>
            </div>
        </div>

        <!-- Alertas importantes -->
        <?php if ($inscripciones_pendientes > 0): ?>
        <div class="alert alert-warning">
            <span style="font-size: 1.5em;">⚠️</span>
            <div>
                <strong>Tienes <?php echo $inscripciones_pendientes; ?> inscripción(es) pendientes de revisión.</strong>
                <br>Por favor, revisa y procesa las solicitudes lo antes posible.
            </div>
            <a href="inscripciones/consultar.php?estado=pendiente" class="btn btn-warning btn-sm" style="margin-left: auto;">
                Revisar ahora
            </a>
        </div>
        <?php endif; ?>

        <!-- Acciones rápidas -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <span>⚡</span> Acciones Rápidas
                </h2>
            </div>
            <div class="quick-actions">
                <a href="inscripciones/registrar.php" class="action-card">
                    <div class="action-icon">
                        <span>📝</span>
                    </div>
                    <div class="action-title">Nueva Inscripción</div>
                    <div class="action-desc">Registrar una nueva inscripción de estudiante</div>
                </a>
                
                <a href="estudiantes/registrar.php" class="action-card">
                    <div class="action-icon">
                        <span>👤</span>
                    </div>
                    <div class="action-title">Registrar Estudiante</div>
                    <div class="action-desc">Agregar nuevo estudiante al sistema</div>
                </a>
                
                <a href="carreras/registrar.php" class="action-card">
                    <div class="action-icon">
                        <span>🎓</span>
                    </div>
                    <div class="action-title">Nueva Carrera</div>
                    <div class="action-desc">Crear nueva carrera universitaria</div>
                </a>
                
                <?php if (($_SESSION['usuario_rol'] ?? '') == 'admin'): ?>
                <a href="usuarios/registrar.php" class="action-card">
                    <div class="action-icon">
                        <span>⚙️</span>
                    </div>
                    <div class="action-title">Nuevo Usuario</div>
                    <div class="action-desc">Crear cuenta de usuario del sistema</div>
                </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="dashboard-grid">
            <!-- Últimas inscripciones pendientes -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <span>⏰</span> Últimas Inscripciones Pendientes
                    </h2>
                    <a href="inscripciones/consultar.php?estado=pendiente" class="btn btn-outline btn-sm">
                        Ver todas
                    </a>
                </div>
                
                <?php if (!empty($ultimas_inscripciones)): ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th>Carrera</th>
                                <th>Fecha</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ultimas_inscripciones as $inscripcion): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($inscripcion['nombres'] . ' ' . $inscripcion['apellidos']); ?></strong><br>
                                    <small style="color: var(--gray);"><?php echo htmlspecialchars($inscripcion['cedula']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($inscripcion['carrera_nombre']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($inscripcion['fecha_inscripcion'])); ?></td>
                                <td>
                                    <span class="status-badge status-pending">Pendiente</span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">🎉</div>
                    <h3>¡Todo al día!</h3>
                    <p>No hay inscripciones pendientes de revisión.</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Carreras más populares -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <span>📊</span> Carreras más Solicitadas
                    </h2>
                    <a href="carreras/gestionar.php" class="btn btn-outline btn-sm">
                        Ver todas
                    </a>
                </div>
                
                <?php if (!empty($carreras_populares)): ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Carrera</th>
                                <th>Código</th>
                                <th>Inscripciones</th>
                                <th>Cupo</th>
                                <th>Ocupación</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($carreras_populares as $carrera): 
                                $ocupacion = $carrera['cupo_maximo'] > 0 ? 
                                    round(($carrera['cupo_maximo'] - $carrera['cupo_disponible']) / $carrera['cupo_maximo'] * 100, 1) : 0;
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($carrera['nombre']); ?></td>
                                <td><code><?php echo htmlspecialchars($carrera['codigo']); ?></code></td>
                                <td><strong><?php echo $carrera['total_inscripciones']; ?></strong></td>
                                <td>
                                    <?php echo $carrera['cupo_disponible']; ?> / <?php echo $carrera['cupo_maximo']; ?>
                                </td>
                                <td>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo min($ocupacion, 100); ?>%"></div>
                                    </div>
                                    <small><?php echo $ocupacion; ?>%</small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📊</div>
                    <h3>Sin datos</h3>
                    <p>No hay suficientes datos para mostrar las carreras populares.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Información del sistema -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <span>ℹ️</span> Información del Sistema
                </h2>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 25px;">
                <div>
                    <h4 style="color: var(--dark); margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                        <span>🖥️</span> Estado del Sistema
                    </h4>
                    <div style="background: var(--gray-light); padding: 20px; border-radius: 10px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                            <span>Sistema:</span>
                            <span style="color: var(--success); font-weight: 600;">🟢 Operativo</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                            <span>Base de datos:</span>
                            <span style="color: var(--success); font-weight: 600;">🟢 Conectada</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                            <span>PHP:</span>
                            <span style="font-weight: 600;"><?php echo PHP_VERSION; ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span>Fecha:</span>
                            <span style="font-weight: 600;"><?php echo date('d/m/Y H:i:s'); ?></span>
                        </div>
                    </div>
                </div>
                
                <div>
                    <h4 style="color: var(--dark); margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                        <span>📅</span> Próximas Actividades
                    </h4>
                    <div style="background: var(--gray-light); padding: 20px; border-radius: 10px;">
                        <div style="margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid rgba(0,0,0,0.1);">
                            <strong>Revisar inscripciones:</strong> Diario
                        </div>
                        <div style="margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid rgba(0,0,0,0.1);">
                            <strong>Actualizar cupos:</strong> Semanal
                        </div>
                        <div style="margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid rgba(0,0,0,0.1);">
                            <strong>Reportes mensuales:</strong> <?php echo date('d/m/Y', strtotime('last day of this month')); ?>
                        </div>
                        <div>
                            <strong>Backup:</strong> Cada domingo
                        </div>
                    </div>
                </div>
                
                <div>
                    <h4 style="color: var(--dark); margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                        <span>👤</span> Tu Información
                    </h4>
                    <div style="background: var(--gray-light); padding: 20px; border-radius: 10px;">
                        <div style="margin-bottom: 10px;">
                            <small style="color: var(--gray);">Nombre:</small>
                            <div style="font-weight: 600;"><?php echo htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario'); ?></div>
                        </div>
                        <div style="margin-bottom: 10px;">
                            <small style="color: var(--gray);">Correo:</small>
                            <div style="font-weight: 600;"><?php echo htmlspecialchars($_SESSION['usuario_email'] ?? 'No disponible'); ?></div>
                        </div>
                        <div style="margin-bottom: 10px;">
                            <small style="color: var(--gray);">Rol:</small>
                            <div>
                                <span class="status-badge status-approved" style="background: var(--primary); color: white;">
                                    <?php echo ucfirst($_SESSION['usuario_rol'] ?? 'Usuario'); ?>
                                </span>
                            </div>
                        </div>
                        <div>
                            <small style="color: var(--gray);">Sesión iniciada:</small>
                            <div style="font-weight: 600;"><?php echo date('H:i'); ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Animación de contadores
        document.addEventListener('DOMContentLoaded', function() {
            const statNumbers = document.querySelectorAll('.stat-number');
            statNumbers.forEach(stat => {
                const finalValue = parseInt(stat.textContent);
                let currentValue = 0;
                const increment = finalValue / 50;
                const timer = setInterval(() => {
                    currentValue += increment;
                    if (currentValue >= finalValue) {
                        currentValue = finalValue;
                        clearInterval(timer);
                    }
                    stat.textContent = Math.round(currentValue).toLocaleString();
                }, 30);
            });
            
            // Auto-refresh cada 60 segundos
            setInterval(() => {
                const timeElement = document.querySelector('.header p');
                if (timeElement) {
                    const now = new Date();
                    timeElement.innerHTML = `Última actualización: ${now.toLocaleTimeString()}`;
                }
            }, 60000);
            
            // Tooltips simples
            document.querySelectorAll('[title]').forEach(element => {
                element.addEventListener('mouseenter', function(e) {
                    const tooltip = document.createElement('div');
                    tooltip.textContent = this.getAttribute('title');
                    tooltip.style.cssText = `
                        position: absolute;
                        background: var(--dark);
                        color: white;
                        padding: 8px 12px;
                        border-radius: 6px;
                        font-size: 0.85em;
                        z-index: 1000;
                        white-space: nowrap;
                        pointer-events: none;
                        transform: translateY(-100%);
                        margin-top: -10px;
                    `;
                    
                    document.body.appendChild(tooltip);
                    
                    const rect = this.getBoundingClientRect();
                    tooltip.style.left = rect.left + rect.width / 2 - tooltip.offsetWidth / 2 + 'px';
                    tooltip.style.top = rect.top + 'px';
                    
                    this._tooltip = tooltip;
                });
                
                element.addEventListener('mouseleave', function() {
                    if (this._tooltip) {
                        this._tooltip.remove();
                        delete this._tooltip;
                    }
                });
            });
        });
        
        // Confirmar antes de salir
        window.addEventListener('beforeunload', function(e) {
            const forms = document.querySelectorAll('form');
            let hasChanges = false;
            
            forms.forEach(form => {
                if (form.checkValidity && !form.checkValidity()) {
                    hasChanges = true;
                }
            });
            
            if (hasChanges) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    </script>
</body>
</html>