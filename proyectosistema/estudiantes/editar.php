<?php
require_once '../includes/auth.php';
requireLogin();

$conn = conectarDB();
$errores = [];
$success = false;

// Obtener ID del estudiante
$id = $_GET['id'] ?? 0;
if (empty($id) || !is_numeric($id)) {
    header('Location: consultar.php?error=id_invalido');
    exit();
}

// Verificar si el estudiante existe
$sql = "SELECT * FROM estudiantes WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    header('Location: consultar.php?error=estudiante_no_encontrado');
    exit();
}

$estudiante = $result->fetch_assoc();
$stmt->close();

// Guardar datos originales para auditoría
$datos_originales = $estudiante;

// Inicializar datos del formulario
$datos = [
    'cedula' => $estudiante['cedula'],
    'nombres' => $estudiante['nombres'],
    'apellidos' => $estudiante['apellidos'],
    'fecha_nacimiento' => $estudiante['fecha_nacimiento'],
    'genero' => $estudiante['genero'],
    'email' => $estudiante['email'],
    'telefono' => $estudiante['telefono'],
    'direccion' => $estudiante['direccion'],
    'ciudad' => $estudiante['ciudad'],
    'provincia' => $estudiante['provincia'],
    'colegio_procedencia' => $estudiante['colegio_procedencia'],
    'titulo_bachiller' => $estudiante['titulo_bachiller'],
    'fecha_ingreso' => $estudiante['fecha_ingreso'],
    'estado' => $estudiante['estado'],
    'observaciones' => $estudiante['observaciones']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitizar y validar datos
    $datos['cedula'] = trim($_POST['cedula'] ?? '');
    $datos['nombres'] = trim($_POST['nombres'] ?? '');
    $datos['apellidos'] = trim($_POST['apellidos'] ?? '');
    $datos['fecha_nacimiento'] = $_POST['fecha_nacimiento'] ?? '';
    $datos['genero'] = $_POST['genero'] ?? '';
    $datos['email'] = trim($_POST['email'] ?? '');
    $datos['telefono'] = trim($_POST['telefono'] ?? '');
    $datos['direccion'] = trim($_POST['direccion'] ?? '');
    $datos['ciudad'] = trim($_POST['ciudad'] ?? '');
    $datos['provincia'] = trim($_POST['provincia'] ?? '');
    $datos['colegio_procedencia'] = trim($_POST['colegio_procedencia'] ?? '');
    $datos['titulo_bachiller'] = trim($_POST['titulo_bachiller'] ?? '');
    $datos['fecha_ingreso'] = $_POST['fecha_ingreso'] ?? '';
    $datos['estado'] = $_POST['estado'] ?? 'activo';
    $datos['observaciones'] = trim($_POST['observaciones'] ?? '');
    
    // Validaciones
    if (empty($datos['cedula'])) {
        $errores['cedula'] = 'La cédula es requerida';
    } elseif (!preg_match('/^[0-9]{10,13}$/', $datos['cedula'])) {
        $errores['cedula'] = 'Cédula inválida (10-13 dígitos)';
    } else {
        // Verificar cédula única (excepto el mismo estudiante)
        $sql = "SELECT id FROM estudiantes WHERE cedula = ? AND id != ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $datos['cedula'], $id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errores['cedula'] = 'Esta cédula ya está registrada para otro estudiante';
        }
        $stmt->close();
    }
    
    if (empty($datos['nombres'])) {
        $errores['nombres'] = 'Los nombres son requeridos';
    }
    
    if (empty($datos['apellidos'])) {
        $errores['apellidos'] = 'Los apellidos son requeridos';
    }
    
    if (empty($datos['fecha_nacimiento'])) {
        $errores['fecha_nacimiento'] = 'La fecha de nacimiento es requerida';
    } else {
        $fecha_nac = DateTime::createFromFormat('Y-m-d', $datos['fecha_nacimiento']);
        $hoy = new DateTime();
        $edad = $hoy->diff($fecha_nac)->y;
        
        if ($edad < 15) {
            $errores['fecha_nacimiento'] = 'El estudiante debe tener al menos 15 años';
        } elseif ($edad > 100) {
            $errores['fecha_nacimiento'] = 'Fecha de nacimiento inválida';
        }
    }
    
    if (empty($datos['genero'])) {
        $errores['genero'] = 'El género es requerido';
    }
    
    if (empty($datos['email'])) {
        $errores['email'] = 'El email es requerido';
    } elseif (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
        $errores['email'] = 'Email inválido';
    } else {
        // Verificar email único (excepto el mismo estudiante)
        $sql = "SELECT id FROM estudiantes WHERE email = ? AND id != ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $datos['email'], $id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errores['email'] = 'Este email ya está registrado para otro estudiante';
        }
        $stmt->close();
    }
    
    // Si no hay errores, actualizar en base de datos
    if (empty($errores)) {
        $sql = "UPDATE estudiantes SET
                cedula = ?,
                nombres = ?,
                apellidos = ?,
                fecha_nacimiento = ?,
                genero = ?,
                email = ?,
                telefono = ?,
                direccion = ?,
                ciudad = ?,
                provincia = ?,
                colegio_procedencia = ?,
                titulo_bachiller = ?,
                fecha_ingreso = ?,
                estado = ?,
                observaciones = ?
                WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssssssssssssssi",
            $datos['cedula'],
            $datos['nombres'],
            $datos['apellidos'],
            $datos['fecha_nacimiento'],
            $datos['genero'],
            $datos['email'],
            $datos['telefono'],
            $datos['direccion'],
            $datos['ciudad'],
            $datos['provincia'],
            $datos['colegio_procedencia'],
            $datos['titulo_bachiller'],
            $datos['fecha_ingreso'],
            $datos['estado'],
            $datos['observaciones'],
            $id
        );
        
        if ($stmt->execute()) {
            // Registrar en auditoría
            $datos_nuevos = json_encode($datos);
            registrarAuditoria('estudiantes', 'UPDATE', $id, json_encode($datos_originales), $datos_nuevos);
            
            $success = true;
            $_SESSION['flash_message'] = 'Estudiante actualizado exitosamente';
            $_SESSION['flash_type'] = 'success';
            
            // Redirigir a la vista del estudiante
            header('Location: consultar.php?id=' . $id);
            exit();
        } else {
            $errores['general'] = 'Error al actualizar el estudiante: ' . $conn->error;
        }
        
        $stmt->close();
    }
}

$conn->close();

// Obtener estadísticas del estudiante para mostrar
$conn2 = conectarDB();
$sql_stats = "SELECT 
    (SELECT COUNT(*) FROM inscripciones WHERE estudiante_id = ?) as total_inscripciones,
    (SELECT COUNT(*) FROM inscripciones WHERE estudiante_id = ? AND estado = 'aprobada') as aprobadas,
    (SELECT COUNT(*) FROM inscripciones WHERE estudiante_id = ? AND estado = 'pendiente') as pendientes,
    (SELECT COUNT(*) FROM documentos WHERE estudiante_id = ?) as total_documentos";

$stmt_stats = $conn2->prepare($sql_stats);
$stmt_stats->bind_param("iiii", $id, $id, $id, $id);
$stmt_stats->execute();
$stats = $stmt_stats->get_result()->fetch_assoc();
$stmt_stats->close();
$conn2->close();

$page_title = "Editar Estudiante";
include '../includes/header.php';
?>

<style>
    .page-header {
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 2px solid var(--gray-light);
    }
    
    .student-header {
        display: flex;
        align-items: center;
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .student-avatar-large {
        width: 80px;
        height: 80px;
        border-radius: 20px;
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2em;
        color: white;
        font-weight: 700;
    }
    
    .student-info-header h1 {
        font-size: 1.8em;
        color: var(--dark);
        margin-bottom: 5px;
    }
    
    .student-meta {
        display: flex;
        gap: 20px;
        color: var(--gray);
        font-size: 0.95em;
    }
    
    .student-meta span {
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .student-stats-banner {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .stat-badge {
        background: white;
        border-radius: 12px;
        padding: 20px;
        text-align: center;
        box-shadow: var(--box-shadow);
        border: 2px solid var(--gray-light);
    }
    
    .stat-number {
        font-size: 1.8em;
        font-weight: 700;
        color: var(--primary);
        display: block;
    }
    
    .stat-label {
        font-size: 0.9em;
        color: var(--gray);
        margin-top: 5px;
    }
    
    .tabs-container {
        background: white;
        border-radius: var(--border-radius);
        box-shadow: var(--box-shadow);
        overflow: hidden;
        margin-bottom: 30px;
    }
    
    .tabs-header {
        display: flex;
        border-bottom: 2px solid var(--gray-light);
        background: #f8f9fa;
    }
    
    .tab {
        padding: 20px 30px;
        background: none;
        border: none;
        font-weight: 600;
        color: var(--gray);
        cursor: pointer;
        transition: var(--transition);
        position: relative;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .tab:hover {
        color: var(--primary);
        background: rgba(67, 97, 238, 0.05);
    }
    
    .tab.active {
        color: var(--primary);
    }
    
    .tab.active:after {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 0;
        right: 0;
        height: 3px;
        background: var(--primary);
    }
    
    .tab-content {
        display: none;
        padding: 30px;
    }
    
    .tab-content.active {
        display: block;
        animation: fadeIn 0.3s ease;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    
    .form-actions-fixed {
        position: sticky;
        bottom: 0;
        background: white;
        padding: 20px 0;
        border-top: 2px solid var(--gray-light);
        margin-top: 30px;
        z-index: 100;
    }
    
    .form-actions-fixed .container {
        display: flex;
        justify-content: flex-end;
        gap: 15px;
    }
    
    .btn-back {
        background: white;
        color: var(--dark);
        border: 2px solid var(--gray-light);
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .btn-back:hover {
        background: var(--gray-light);
    }
    
    .timeline {
        position: relative;
        padding-left: 30px;
    }
    
    .timeline:before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 2px;
        background: var(--gray-light);
    }
    
    .timeline-item {
        position: relative;
        margin-bottom: 25px;
        padding-bottom: 25px;
        border-bottom: 1px solid var(--gray-light);
    }
    
    .timeline-item:last-child {
        margin-bottom: 0;
        border-bottom: none;
    }
    
    .timeline-item:before {
        content: '';
        position: absolute;
        left: -36px;
        top: 5px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: var(--primary);
        border: 3px solid white;
        box-shadow: 0 0 0 2px var(--primary);
    }
    
    .timeline-date {
        font-size: 0.9em;
        color: var(--gray);
        margin-bottom: 5px;
    }
    
    .timeline-content h4 {
        color: var(--dark);
        margin-bottom: 5px;
    }
    
    .timeline-content p {
        color: var(--gray);
        font-size: 0.95em;
    }
    
    .document-list {
        display: grid;
        gap: 15px;
    }
    
    .document-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 15px;
        background: var(--gray-light);
        border-radius: 10px;
        transition: var(--transition);
    }
    
    .document-item:hover {
        background: #e9ecef;
    }
    
    .document-icon {
        width: 50px;
        height: 50px;
        background: var(--primary);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.2em;
    }
    
    .document-info {
        flex: 1;
    }
    
    .document-name {
        font-weight: 600;
        color: var(--dark);
        margin-bottom: 5px;
    }
    
    .document-meta {
        font-size: 0.85em;
        color: var(--gray);
    }
    
    .document-status {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.85em;
        font-weight: 600;
    }
    
    .status-approved {
        background: rgba(46, 204, 113, 0.1);
        color: #27ae60;
    }
    
    .status-pending {
        background: rgba(243, 156, 18, 0.1);
        color: #e67e22;
    }
    
    .status-rejected {
        background: rgba(231, 76, 60, 0.1);
        color: #c0392b;
    }
    
    .empty-state-small {
        text-align: center;
        padding: 40px 20px;
        color: var(--gray);
    }
    
    .empty-state-small-icon {
        font-size: 2.5em;
        margin-bottom: 15px;
        opacity: 0.5;
    }
</style>

<div class="dashboard-container">
    <!-- Encabezado del estudiante -->
    <div class="page-header">
        <div class="student-header">
            <div class="student-avatar-large">
                <?php 
                $iniciales = strtoupper(
                    substr($estudiante['nombres'], 0, 1) . 
                    substr($estudiante['apellidos'], 0, 1)
                );
                echo $iniciales;
                ?>
            </div>
            <div class="student-info-header">
                <h1>Editar Estudiante</h1>
                <div class="student-meta">
                    <span>
                        <i class="fas fa-id-card"></i>
                        <?php echo htmlspecialchars($estudiante['cedula']); ?>
                    </span>
                    <span>
                        <i class="fas fa-envelope"></i>
                        <?php echo htmlspecialchars($estudiante['email']); ?>
                    </span>
                    <span>
                        <i class="fas fa-phone"></i>
                        <?php echo htmlspecialchars($estudiante['telefono'] ?: 'No registrado'); ?>
                    </span>
                    <span>
                        <i class="fas fa-calendar"></i>
                        Registrado: <?php echo date('d/m/Y', strtotime($estudiante['fecha_registro'])); ?>
                    </span>
                </div>
            </div>
        </div>
        
        <!-- Estadísticas del estudiante -->
        <div class="student-stats-banner">
            <div class="stat-badge">
                <span class="stat-number"><?php echo $stats['total_inscripciones']; ?></span>
                <span class="stat-label">Total Inscripciones</span>
            </div>
            <div class="stat-badge">
                <span class="stat-number"><?php echo $stats['aprobadas']; ?></span>
                <span class="stat-label">Aprobadas</span>
            </div>
            <div class="stat-badge">
                <span class="stat-number"><?php echo $stats['pendientes']; ?></span>
                <span class="stat-label">Pendientes</span>
            </div>
            <div class="stat-badge">
                <span class="stat-number"><?php echo $stats['total_documentos']; ?></span>
                <span class="stat-label">Documentos</span>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <div class="tabs-container">
        <div class="tabs-header">
            <button class="tab active" onclick="openTab(event, 'tab-info')">
                <i class="fas fa-user-edit"></i> Información
            </button>
            <button class="tab" onclick="openTab(event, 'tab-inscripciones')">
                <i class="fas fa-file-signature"></i> Inscripciones
            </button>
            <button class="tab" onclick="openTab(event, 'tab-documentos')">
                <i class="fas fa-file-alt"></i> Documentos
            </button>
            <button class="tab" onclick="openTab(event, 'tab-historial')">
                <i class="fas fa-history"></i> Historial
            </button>
        </div>
        
        <!-- Tab: Información -->
        <div id="tab-info" class="tab-content active">
            <?php if (!empty($errores['general'])): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($errores['general']); ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="editarForm">
                <div class="form-sections">
                    
                    <!-- Información Personal -->
                    <div class="form-section">
                        <div class="section-header">
                            <div class="section-icon">
                                <i class="fas fa-user"></i>
                            </div>
                            <h2 class="section-title">Información Personal</h2>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="cedula" class="required">Cédula</label>
                                <input type="text" 
                                       id="cedula" 
                                       name="cedula" 
                                       class="form-control <?php echo isset($errores['cedula']) ? 'error' : ''; ?>" 
                                       value="<?php echo htmlspecialchars($datos['cedula']); ?>"
                                       maxlength="13"
                                       required>
                                <?php if (isset($errores['cedula'])): ?>
                                <div class="error-message">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <?php echo htmlspecialchars($errores['cedula']); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group">
                                <label for="nombres" class="required">Nombres</label>
                                <input type="text" 
                                       id="nombres" 
                                       name="nombres" 
                                       class="form-control <?php echo isset($errores['nombres']) ? 'error' : ''; ?>" 
                                       value="<?php echo htmlspecialchars($datos['nombres']); ?>"
                                       required>
                                <?php if (isset($errores['nombres'])): ?>
                                <div class="error-message">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <?php echo htmlspecialchars($errores['nombres']); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group">
                                <label for="apellidos" class="required">Apellidos</label>
                                <input type="text" 
                                       id="apellidos" 
                                       name="apellidos" 
                                       class="form-control <?php echo isset($errores['apellidos']) ? 'error' : ''; ?>" 
                                       value="<?php echo htmlspecialchars($datos['apellidos']); ?>"
                                       required>
                                <?php if (isset($errores['apellidos'])): ?>
                                <div class="error-message">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <?php echo htmlspecialchars($errores['apellidos']); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group">
                                <label for="fecha_nacimiento" class="required">Fecha de Nacimiento</label>
                                <input type="date" 
                                       id="fecha_nacimiento" 
                                       name="fecha_nacimiento" 
                                       class="form-control <?php echo isset($errores['fecha_nacimiento']) ? 'error' : ''; ?>" 
                                       value="<?php echo htmlspecialchars($datos['fecha_nacimiento']); ?>"
                                       max="<?php echo date('Y-m-d', strtotime('-15 years')); ?>"
                                       required>
                                <?php if (isset($errores['fecha_nacimiento'])): ?>
                                <div class="error-message">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <?php echo htmlspecialchars($errores['fecha_nacimiento']); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group">
                                <label class="required">Género</label>
                                <div class="radio-group">
                                    <label class="radio-label">
                                        <input type="radio" 
                                               name="genero" 
                                               value="M" 
                                               <?php echo $datos['genero'] == 'M' ? 'checked' : ''; ?>
                                               required>
                                        <span>Masculino</span>
                                    </label>
                                    <label class="radio-label">
                                        <input type="radio" 
                                               name="genero" 
                                               value="F" 
                                               <?php echo $datos['genero'] == 'F' ? 'checked' : ''; ?>
                                               required>
                                        <span>Femenino</span>
                                    </label>
                                    <label class="radio-label">
                                        <input type="radio" 
                                               name="genero" 
                                               value="Otro" 
                                               <?php echo $datos['genero'] == 'Otro' ? 'checked' : ''; ?>
                                               required>
                                        <span>Otro</span>
                                    </label>
                                </div>
                                <?php if (isset($errores['genero'])): ?>
                                <div class="error-message">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <?php echo htmlspecialchars($errores['genero']); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Información de Contacto -->
                    <div class="form-section">
                        <div class="section-header">
                            <div class="section-icon">
                                <i class="fas fa-address-book"></i>
                            </div>
                            <h2 class="section-title">Información de Contacto</h2>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="email" class="required">Correo Electrónico</label>
                                <input type="email" 
                                       id="email" 
                                       name="email" 
                                       class="form-control <?php echo isset($errores['email']) ? 'error' : ''; ?>" 
                                       value="<?php echo htmlspecialchars($datos['email']); ?>"
                                       required>
                                <?php if (isset($errores['email'])): ?>
                                <div class="error-message">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <?php echo htmlspecialchars($errores['email']); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group">
                                <label for="telefono">Teléfono</label>
                                <input type="tel" 
                                       id="telefono" 
                                       name="telefono" 
                                       class="form-control" 
                                       value="<?php echo htmlspecialchars($datos['telefono']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="direccion">Dirección</label>
                                <textarea id="direccion" 
                                          name="direccion" 
                                          class="form-control textarea-control"><?php echo htmlspecialchars($datos['direccion']); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="ciudad">Ciudad</label>
                                <input type="text" 
                                       id="ciudad" 
                                       name="ciudad" 
                                       class="form-control" 
                                       value="<?php echo htmlspecialchars($datos['ciudad']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="provincia">Provincia</label>
                                <input type="text" 
                                       id="provincia" 
                                       name="provincia" 
                                       class="form-control" 
                                       value="<?php echo htmlspecialchars($datos['provincia']); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Información Académica -->
                    <div class="form-section">
                        <div class="section-header">
                            <div class="section-icon">
                                <i class="fas fa-graduation-cap"></i>
                            </div>
                            <h2 class="section-title">Información Académica</h2>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="colegio_procedencia">Colegio de Procedencia</label>
                                <input type="text" 
                                       id="colegio_procedencia" 
                                       name="colegio_procedencia" 
                                       class="form-control" 
                                       value="<?php echo htmlspecialchars($datos['colegio_procedencia']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="titulo_bachiller">Título de Bachiller</label>
                                <input type="text" 
                                       id="titulo_bachiller" 
                                       name="titulo_bachiller" 
                                       class="form-control" 
                                       value="<?php echo htmlspecialchars($datos['titulo_bachiller']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="fecha_ingreso">Fecha de Ingreso</label>
                                <input type="date" 
                                       id="fecha_ingreso" 
                                       name="fecha_ingreso" 
                                       class="form-control" 
                                       value="<?php echo htmlspecialchars($datos['fecha_ingreso']); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Estado y Observaciones -->
                    <div class="form-section">
                        <div class="section-header">
                            <div class="section-icon">
                                <i class="fas fa-cog"></i>
                            </div>
                            <h2 class="section-title">Estado y Observaciones</h2>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="estado" class="required">Estado</label>
                                <select id="estado" 
                                        name="estado" 
                                        class="form-control select-control" 
                                        required>
                                    <option value="activo" <?php echo $datos['estado'] == 'activo' ? 'selected' : ''; ?>>Activo</option>
                                    <option value="inactivo" <?php echo $datos['estado'] == 'inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                                    <option value="graduado" <?php echo $datos['estado'] == 'graduado' ? 'selected' : ''; ?>>Graduado</option>
                                    <option value="retirado" <?php echo $datos['estado'] == 'retirado' ? 'selected' : ''; ?>>Retirado</option>
                                </select>
                            </div>
                            
                            <div class="form-group" style="grid-column: span 2;">
                                <label for="observaciones">Observaciones</label>
                                <textarea id="observaciones" 
                                          name="observaciones" 
                                          class="form-control textarea-control"><?php echo htmlspecialchars($datos['observaciones']); ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Tab: Inscripciones -->
        <div id="tab-inscripciones" class="tab-content">
            <?php
            // Obtener inscripciones del estudiante
            $conn3 = conectarDB();
            $sql_inscripciones = "SELECT i.*, c.nombre as carrera_nombre, c.codigo as carrera_codigo,
                                 u.nombre as revisado_por_nombre
                                 FROM inscripciones i
                                 JOIN carreras c ON i.carrera_id = c.id
                                 LEFT JOIN usuarios u ON i.revisado_por = u.id
                                 WHERE i.estudiante_id = ?
                                 ORDER BY i.fecha_registro DESC";
            
            $stmt_insc = $conn3->prepare($sql_inscripciones);
            $stmt_insc->bind_param("i", $id);
            $stmt_insc->execute();
            $inscripciones = $stmt_insc->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt_insc->close();
            $conn3->close();
            ?>
            
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                <h3 style="color: var(--dark);">Historial de Inscripciones</h3>
                <a href="../inscripciones/registrar.php?estudiante_id=<?php echo $id; ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Nueva Inscripción
                </a>
            </div>
            
            <?php if (!empty($inscripciones)): ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Carrera</th>
                            <th>Semestre</th>
                            <th>Año</th>
                            <th>Fecha</th>
                            <th>Estado</th>
                            <th>Revisado por</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inscripciones as $insc): 
                            $status_class = 'status-' . $insc['estado'];
                            $status_labels = [
                                'pendiente' => 'Pendiente',
                                'aprobada' => 'Aprobada',
                                'rechazada' => 'Rechazada',
                                'cancelada' => 'Cancelada'
                            ];
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($insc['carrera_nombre']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($insc['carrera_codigo']); ?></small>
                            </td>
                            <td><?php echo $insc['semestre']; ?>°</td>
                            <td><?php echo $insc['anio']; ?></td>
                            <td><?php echo date('d/m/Y', strtotime($insc['fecha_inscripcion'])); ?></td>
                            <td>
                                <span class="status-badge <?php echo $status_class; ?>">
                                    <?php echo $status_labels[$insc['estado']]; ?>
                                </span>
                            </td>
                            <td>
                                <?php echo $insc['revisado_por_nombre'] ? htmlspecialchars($insc['revisado_por_nombre']) : '—'; ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="../inscripciones/editar.php?id=<?php echo $insc['id']; ?>" class="btn-icon" title="Ver/Editar">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="../inscripciones/consultar.php?id=<?php echo $insc['id']; ?>" class="btn-icon" title="Ver detalles">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state-small">
                <div class="empty-state-small-icon">
                    <i class="fas fa-file-signature"></i>
                </div>
                <h4>No hay inscripciones</h4>
                <p>Este estudiante aún no tiene inscripciones registradas.</p>
                <a href="../inscripciones/registrar.php?estudiante_id=<?php echo $id; ?>" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Crear primera inscripción
                </a>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Tab: Documentos -->
        <div id="tab-documentos" class="tab-content">
            <?php
            // Obtener documentos del estudiante
            $conn4 = conectarDB();
            $sql_docs = "SELECT d.*, u.nombre as revisado_por_nombre
                        FROM documentos d
                        LEFT JOIN usuarios u ON d.revisado_por = u.id
                        WHERE d.estudiante_id = ?
                        ORDER BY d.fecha_subida DESC";
            
            $stmt_docs = $conn4->prepare($sql_docs);
            $stmt_docs->bind_param("i", $id);
            $stmt_docs->execute();
            $documentos = $stmt_docs->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt_docs->close();
            $conn4->close();
            ?>
            
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                <h3 style="color: var(--dark);">Documentos del Estudiante</h3>
                <button class="btn btn-primary btn-sm" onclick="mostrarModalSubirDocumento()">
                    <i class="fas fa-upload"></i> Subir Documento
                </button>
            </div>
            
            <?php if (!empty($documentos)): ?>
            <div class="document-list">
                <?php foreach ($documentos as $doc): 
                    $iconos = [
                        'cedula' => 'fa-id-card',
                        'titulo' => 'fa-graduation-cap',
                        'certificado' => 'fa-certificate',
                        'foto' => 'fa-camera',
                        'otros' => 'fa-file'
                    ];
                    
                    $status_class = 'status-' . $doc['estado'];
                    $status_labels = [
                        'pendiente' => 'Pendiente',
                        'aprobado' => 'Aprobado',
                        'rechazado' => 'Rechazado'
                    ];
                ?>
                <div class="document-item">
                    <div class="document-icon">
                        <i class="fas <?php echo $iconos[$doc['tipo_documento']]; ?>"></i>
                    </div>
                    <div class="document-info">
                        <div class="document-name"><?php echo htmlspecialchars($doc['nombre_archivo']); ?></div>
                        <div class="document-meta">
                            <?php echo ucfirst($doc['tipo_documento']); ?> • 
                            Subido: <?php echo date('d/m/Y H:i', strtotime($doc['fecha_subida'])); ?>
                            <?php if ($doc['revisado_por_nombre']): ?>
                            • Revisado por: <?php echo htmlspecialchars($doc['revisado_por_nombre']); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <span class="document-status <?php echo $status_class; ?>">
                        <?php echo $status_labels[$doc['estado']]; ?>
                    </span>
                    <a href="<?php echo htmlspecialchars($doc['ruta_archivo']); ?>" 
                       target="_blank" 
                       class="btn-icon"
                       title="Ver documento">
                        <i class="fas fa-external-link-alt"></i>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state-small">
                <div class="empty-state-small-icon">
                    <i class="fas fa-folder-open"></i>
                </div>
                <h4>No hay documentos</h4>
                <p>Este estudiante aún no tiene documentos subidos al sistema.</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Tab: Historial -->
        <div id="tab-historial" class="tab-content">
            <?php
            // Obtener historial de auditoría del estudiante
            $conn5 = conectarDB();
            $sql_historial = "SELECT a.*, u.nombre as usuario_nombre
                             FROM auditoria a
                             LEFT JOIN usuarios u ON a.usuario_id = u.id
                             WHERE a.tabla_afectada = 'estudiantes' AND a.registro_id = ?
                             ORDER BY a.fecha DESC
                             LIMIT 20";
            
            $stmt_hist = $conn5->prepare($sql_historial);
            $stmt_hist->bind_param("i", $id);
            $stmt_hist->execute();
            $historial = $stmt_hist->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt_hist->close();
            $conn5->close();
            ?>
            
            <h3 style="color: var(--dark); margin-bottom: 25px;">Historial de Cambios</h3>
            
            <?php if (!empty($historial)): ?>
            <div class="timeline">
                <?php foreach ($historial as $hist): 
                    $accion_iconos = [
                        'INSERT' => 'fa-plus-circle',
                        'UPDATE' => 'fa-edit',
                        'DELETE' => 'fa-trash-alt',
                        'LOGIN' => 'fa-sign-in-alt',
                        'LOGOUT' => 'fa-sign-out-alt'
                    ];
                    
                    $accion_colores = [
                        'INSERT' => 'var(--success)',
                        'UPDATE' => 'var(--warning)',
                        'DELETE' => 'var(--danger)',
                        'LOGIN' => 'var(--primary)',
                        'LOGOUT' => 'var(--gray)'
                    ];
                    
                    $accion_textos = [
                        'INSERT' => 'Registro creado',
                        'UPDATE' => 'Registro actualizado',
                        'DELETE' => 'Registro eliminado',
                        'LOGIN' => 'Inicio de sesión',
                        'LOGOUT' => 'Cierre de sesión'
                    ];
                ?>
                <div class="timeline-item">
                    <div class="timeline-date">
                        <i class="far fa-clock"></i>
                        <?php echo date('d/m/Y H:i:s', strtotime($hist['fecha'])); ?>
                    </div>
                    <div class="timeline-content">
                        <h4 style="color: <?php echo $accion_colores[$hist['accion']]; ?>;">
                            <i class="fas <?php echo $accion_iconos[$hist['accion']]; ?>"></i>
                            <?php echo $accion_textos[$hist['accion']]; ?>
                        </h4>
                        <p>
                            <?php if ($hist['usuario_nombre']): ?>
                            Realizado por: <strong><?php echo htmlspecialchars($hist['usuario_nombre']); ?></strong><br>
                            <?php endif; ?>
                            
                            <?php if ($hist['ip_address']): ?>
                            IP: <?php echo htmlspecialchars($hist['ip_address']); ?>
                            <?php endif; ?>
                        </p>
                        
                        <?php if ($hist['accion'] == 'UPDATE' && $hist['datos_anteriores'] && $hist['datos_nuevos']): ?>
                        <button class="btn btn-sm btn-outline" 
                                onclick="mostrarCambios(<?php echo htmlspecialchars(json_encode([
                                    'anteriores' => json_decode($hist['datos_anteriores'], true),
                                    'nuevos' => json_decode($hist['datos_nuevos'], true)
                                ])); ?>)">
                            <i class="fas fa-code-compare"></i> Ver cambios
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state-small">
                <div class="empty-state-small-icon">
                    <i class="fas fa-history"></i>
                </div>
                <h4>No hay historial</h4>
                <p>No se encontraron registros de cambios para este estudiante.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Acciones fijas -->
<div class="form-actions-fixed">
    <div class="container">
        <a href="consultar.php" class="btn btn-back">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
        <button type="submit" form="editarForm" class="btn btn-submit">
            <i class="fas fa-save"></i> Guardar Cambios
        </button>
    </div>
</div>

<!-- Modal para ver cambios -->
<div id="modalCambios" class="modal-overlay">
    <div class="modal" style="max-width: 800px;">
        <div class="modal-header">
            <h3 class="modal-title">
                <i class="fas fa-code-compare"></i>
                Comparación de Cambios
            </h3>
            <button class="modal-close" onclick="cerrarModal('modalCambios')">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div>
                    <h4 style="color: var(--danger); margin-bottom: 15px;">Valores Anteriores</h4>
                    <div id="valoresAnteriores" style="
                        background: #f8f9fa;
                        padding: 20px;
                        border-radius: 10px;
                        max-height: 400px;
                        overflow-y: auto;
                        font-family: monospace;
                        font-size: 0.9em;
                    "></div>
                </div>
                <div>
                    <h4 style="color: var(--success); margin-bottom: 15px;">Valores Nuevos</h4>
                    <div id="valoresNuevos" style="
                        background: #f8f9fa;
                        padding: 20px;
                        border-radius: 10px;
                        max-height: 400px;
                        overflow-y: auto;
                        font-family: monospace;
                        font-size: 0.9em;
                    "></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Funciones para tabs
    function openTab(evt, tabName) {
        // Ocultar todos los tabs
        const tabcontents = document.getElementsByClassName("tab-content");
        for (let i = 0; i < tabcontents.length; i++) {
            tabcontents[i].classList.remove("active");
        }
        
        // Desactivar todos los botones
        const tablinks = document.getElementsByClassName("tab");
        for (let i = 0; i < tablinks.length; i++) {
            tablinks[i].classList.remove("active");
        }
        
        // Mostrar el tab actual
        document.getElementById(tabName).classList.add("active");
        evt.currentTarget.classList.add("active");
    }
    
    // Función para mostrar cambios en modal
    function mostrarCambios(datos) {
        const modal = document.getElementById('modalCambios');
        const anterioresDiv = document.getElementById('valoresAnteriores');
        const nuevosDiv = document.getElementById('valoresNuevos');
        
        // Formatear y mostrar datos anteriores
        let htmlAnteriores = '';
        for (const key in datos.anteriores) {
            if (datos.anteriores.hasOwnProperty(key)) {
                const valor = datos.anteriores[key];
                htmlAnteriores += `<div style="margin-bottom: 8px;">
                    <strong>${key}:</strong> ${valor ? valor : '<em>vacío</em>'}
                </div>`;
            }
        }
        anterioresDiv.innerHTML = htmlAnteriores;
        
        // Formatear y mostrar datos nuevos
        let htmlNuevos = '';
        for (const key in datos.nuevos) {
            if (datos.nuevos.hasOwnProperty(key)) {
                const valor = datos.nuevos[key];
                htmlNuevos += `<div style="margin-bottom: 8px;">
                    <strong>${key}:</strong> ${valor ? valor : '<em>vacío</em>'}
                </div>`;
            }
        }
        nuevosDiv.innerHTML = htmlNuevos;
        
        modal.classList.add('show');
    }
    
    function cerrarModal(modalId) {
        const modal = document.getElementById(modalId || 'modalCambios');
        modal.classList.remove('show');
    }
    
    // Función para subir documentos (placeholder)
    function mostrarModalSubirDocumento() {
        alert('Funcionalidad de subir documentos será implementada próximamente');
        // En una implementación completa, aquí se abriría un modal
        // para seleccionar archivos y subirlos al servidor
    }
    
    // Validación del formulario
    document.getElementById('editarForm').addEventListener('submit', function(e) {
        const submitBtn = this.querySelector('.btn-submit');
        const cedula = document.getElementById('cedula').value.trim();
        
        // Validar cédula
        if (!/^\d{10,13}$/.test(cedula)) {
            e.preventDefault();
            alert('La cédula debe contener solo números (10-13 dígitos)');
            return false;
        }
        
        // Cambiar texto del botón
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
        submitBtn.disabled = true;
    });
    
    // Cerrar modales al hacer clic fuera
    document.querySelectorAll('.modal-overlay').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('show');
            }
        });
    });
    
    // Manejar tecla Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay').forEach(modal => {
                modal.classList.remove('show');
            });
        }
    });
</script>

<?php include '../includes/footer.php'; ?>