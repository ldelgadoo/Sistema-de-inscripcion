<?php
require_once 'includes/auth.php';
requireLogin();

$conn = conectarDB();
$usuario_id = $_SESSION['usuario_id'];
$errores = [];
$success = false;

// Obtener datos del usuario
$sql = "SELECT * FROM usuarios WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Actualizar perfil
    if (isset($_POST['actualizar_perfil'])) {
        $nombre = trim($_POST['nombre'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');
        
        if (empty($nombre)) {
            $errores['nombre'] = 'El nombre es requerido';
        }
        
        if (empty($errores)) {
            $sql = "UPDATE usuarios SET nombre = ?, telefono = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $nombre, $telefono, $usuario_id);
            
            if ($stmt->execute()) {
                // Actualizar sesión
                $_SESSION['usuario_nombre'] = $nombre;
                $success = true;
                $_SESSION['flash_message'] = 'Perfil actualizado exitosamente';
                $_SESSION['flash_type'] = 'success';
                
                // Refrescar datos
                $usuario['nombre'] = $nombre;
                $usuario['telefono'] = $telefono;
            }
            $stmt->close();
        }
    }
    
    // Cambiar contraseña
    if (isset($_POST['cambiar_password'])) {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Verificar contraseña actual
        if (!password_verify($current_password, $usuario['password'])) {
            $errores['current_password'] = 'Contraseña actual incorrecta';
        }
        
        if (empty($new_password)) {
            $errores['new_password'] = 'La nueva contraseña es requerida';
        } elseif (strlen($new_password) < 8) {
            $errores['new_password'] = 'Mínimo 8 caracteres';
        } elseif ($new_password != $confirm_password) {
            $errores['confirm_password'] = 'Las contraseñas no coinciden';
        }
        
        if (empty($errores)) {
            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $sql = "UPDATE usuarios SET password = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $new_password_hash, $usuario_id);
            
            if ($stmt->execute()) {
                $success = true;
                $_SESSION['flash_message'] = 'Contraseña cambiada exitosamente';
                $_SESSION['flash_type'] = 'success';
            }
            $stmt->close();
        }
    }
}

$conn->close();
$page_title = "Mi Perfil";
include 'includes/header.php';
?>

<style>
    .profile-header {
        text-align: center;
        margin-bottom: 40px;
    }
    
    .profile-avatar {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        margin: 0 auto 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3em;
        color: white;
        font-weight: 700;
        border: 5px solid white;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
    
    .profile-name {
        font-size: 1.8em;
        font-weight: 700;
        color: var(--dark);
        margin-bottom: 10px;
    }
    
    .profile-email {
        color: var(--gray);
        font-size: 1.1em;
        margin-bottom: 20px;
    }
    
    .profile-badge {
        display: inline-block;
        padding: 8px 20px;
        background: var(--primary);
        color: white;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.9em;
    }
    
    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 30px;
        margin-bottom: 40px;
    }
    
    .info-card {
        background: white;
        border-radius: 15px;
        padding: 30px;
        box-shadow: var(--box-shadow);
    }
    
    .info-card h3 {
        color: var(--dark);
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .info-item {
        display: flex;
        justify-content: space-between;
        padding: 15px 0;
        border-bottom: 1px solid var(--gray-light);
    }
    
    .info-item:last-child {
        border-bottom: none;
    }
    
    .info-label {
        color: var(--gray);
        font-weight: 500;
    }
    
    .info-value {
        font-weight: 600;
        color: var(--dark);
    }
    
    .tab-container {
        background: white;
        border-radius: 15px;
        overflow: hidden;
        box-shadow: var(--box-shadow);
    }
    
    .tab-buttons {
        display: flex;
        border-bottom: 2px solid var(--gray-light);
    }
    
    .tab-button {
        flex: 1;
        padding: 20px;
        background: none;
        border: none;
        font-weight: 600;
        color: var(--gray);
        cursor: pointer;
        transition: var(--transition);
        border-bottom: 3px solid transparent;
    }
    
    .tab-button:hover {
        background: rgba(67, 97, 238, 0.05);
        color: var(--primary);
    }
    
    .tab-button.active {
        color: var(--primary);
        border-bottom-color: var(--primary);
    }
    
    .tab-content {
        padding: 30px;
        display: none;
    }
    
    .tab-content.active {
        display: block;
        animation: fadeIn 0.3s ease;
    }
    
    .form-compact .form-row {
        grid-template-columns: 1fr;
        gap: 20px;
    }
</style>

<div class="dashboard-container">
    <!-- Encabezado del perfil -->
    <div class="profile-header">
        <div class="profile-avatar">
            <?php 
            $iniciales = strtoupper(substr($usuario['nombre'], 0, 2));
            echo $iniciales;
            ?>
        </div>
        <div class="profile-name"><?php echo htmlspecialchars($usuario['nombre']); ?></div>
        <div class="profile-email">
            <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($usuario['email']); ?>
        </div>
        <div class="profile-badge">
            <?php 
            $roles = [
                'admin' => 'Administrador',
                'secretaria' => 'Secretaría',
                'coordinador' => 'Coordinador'
            ];
            echo $roles[$usuario['rol']];
            ?>
        </div>
    </div>

    <!-- Información del usuario -->
    <div class="info-grid">
        <div class="info-card">
            <h3><i class="fas fa-info-circle"></i> Información Personal</h3>
            <div class="info-item">
                <span class="info-label">Nombre completo</span>
                <span class="info-value"><?php echo htmlspecialchars($usuario['nombre']); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Email</span>
                <span class="info-value"><?php echo htmlspecialchars($usuario['email']); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Teléfono</span>
                <span class="info-value"><?php echo htmlspecialchars($usuario['telefono'] ?: 'No registrado'); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Estado</span>
                <span class="info-value" style="color: <?php echo $usuario['estado'] == 'activo' ? 'var(--success)' : 'var(--danger)'; ?>">
                    <?php echo ucfirst($usuario['estado']); ?>
                </span>
            </div>
        </div>
        
        <div class="info-card">
            <h3><i class="fas fa-chart-line"></i> Estadísticas</h3>
            <div class="info-item">
                <span class="info-label">Miembro desde</span>
                <span class="info-value"><?php echo date('d/m/Y', strtotime($usuario['fecha_creacion'])); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Último acceso</span>
                <span class="info-value">
                    <?php echo $usuario['ultimo_acceso'] ? date('d/m/Y H:i', strtotime($usuario['ultimo_acceso'])) : 'Nunca'; ?>
                </span>
            </div>
            <div class="info-item">
                <span class="info-label">Sesión actual</span>
                <span class="info-value" style="color: var(--success);">
                    <i class="fas fa-circle" style="font-size: 0.8em;"></i> Activa
                </span>
            </div>
            <div class="info-item">
                <span class="info-label">Dirección IP</span>
                <span class="info-value"><?php echo $_SERVER['REMOTE_ADDR']; ?></span>
            </div>
        </div>
    </div>

    <!-- Pestañas de configuración -->
    <div class="tab-container">
        <div class="tab-buttons">
            <button class="tab-button active" onclick="openTab('perfil')">
                <i class="fas fa-user-edit"></i> Editar Perfil
            </button>
            <button class="tab-button" onclick="openTab('password')">
                <i class="fas fa-key"></i> Cambiar Contraseña
            </button>
        </div>
        
        <!-- Pestaña: Editar Perfil -->
        <div id="tab-perfil" class="tab-content active">
            <form method="POST" action="" class="form-compact">
                <input type="hidden" name="actualizar_perfil" value="1">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="nombre" class="required">Nombre completo</label>
                        <input type="text" id="nombre" name="nombre" class="form-control" 
                               value="<?php echo htmlspecialchars($usuario['nombre']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="telefono">Teléfono</label>
                        <input type="tel" id="telefono" name="telefono" class="form-control" 
                               value="<?php echo htmlspecialchars($usuario['telefono'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-submit">
                        <i class="fas fa-save"></i> Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Pestaña: Cambiar Contraseña -->
        <div id="tab-password" class="tab-content">
            <form method="POST" action="" class="form-compact">
                <input type="hidden" name="cambiar_password" value="1">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="current_password" class="required">Contraseña Actual</label>
                        <input type="password" id="current_password" name="current_password" class="form-control" required>
                        <?php if (isset($errores['current_password'])): ?>
                        <div class="error-message"><?php echo $errores['current_password']; ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password" class="required">Nueva Contraseña</label>
                        <input type="password" id="new_password" name="new_password" class="form-control" required>
                        <?php if (isset($errores['new_password'])): ?>
                        <div class="error-message"><?php echo $errores['new_password']; ?></div>
                        <?php endif; ?>
                        <div class="form-text">Mínimo 8 caracteres</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password" class="required">Confirmar Nueva Contraseña</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                        <?php if (isset($errores['confirm_password'])): ?>
                        <div class="error-message"><?php echo $errores['confirm_password']; ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-submit">
                        <i class="fas fa-key"></i> Cambiar Contraseña
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openTab(tabName) {
    // Ocultar todas las pestañas
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Desactivar todos los botones
    document.querySelectorAll('.tab-button').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Mostrar pestaña seleccionada
    document.getElementById(`tab-${tabName}`).classList.add('active');
    
    // Activar botón seleccionado
    event.currentTarget.classList.add('active');
}
</script>

<?php include 'includes/footer.php'; ?>