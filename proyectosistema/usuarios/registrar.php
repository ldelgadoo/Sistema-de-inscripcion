<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

requireAdmin();

$conn = conectarDB();
$errores = [];
$datos = [
    'nombre' => '',
    'email' => '',
    'telefono' => '',
    'rol' => 'secretaria',
    'estado' => 'activo'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = $_POST;
    
    // 1. Validaciones
    if (empty($datos['nombre'])) {
        $errores['nombre'] = 'El nombre es requerido';
    }
    
    if (empty($datos['email'])) {
        $errores['email'] = 'El email es requerido';
    } elseif (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
        $errores['email'] = 'Email inválido';
    } else {
        // Verificar email único
        $sql = "SELECT id FROM usuarios WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $datos['email']);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errores['email'] = 'Este email ya está registrado';
        }
        $stmt->close();
    }
    
    if (empty($datos['password'])) {
        $errores['password'] = 'La contraseña es requerida';
    } elseif (strlen($datos['password']) < 8) {
        $errores['password'] = 'Mínimo 8 caracteres';
    } elseif ($datos['password'] != $datos['confirm_password']) {
        $errores['confirm_password'] = 'Las contraseñas no coinciden';
    }
    
    // 2. Insertar si no hay errores
    if (empty($errores)) {
        $password_hash = password_hash($datos['password'], PASSWORD_DEFAULT);
        
        $sql = "INSERT INTO usuarios (nombre, email, telefono, password, rol, estado, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssi",
            $datos['nombre'],
            $datos['email'],
            $datos['telefono'],
            $password_hash,
            $datos['rol'],
            $datos['estado'],
            $_SESSION['usuario_id']
        );
        
        if ($stmt->execute()) {
            $usuario_id = $stmt->insert_id;
            
            // Registrar auditoría
            unset($datos['password'], $datos['confirm_password']);
            if (function_exists('registrarAuditoria')) {
                registrarAuditoria('usuarios', 'INSERT', $usuario_id, null, json_encode($datos));
            }
            
            $_SESSION['flash_message'] = 'Usuario registrado exitosamente';
            $_SESSION['flash_type'] = 'success';
            header('Location: gestionar.php');
            exit();
        } else {
            $errores['general'] = 'Error al guardar: ' . $conn->error;
        }
        $stmt->close();
    }
}

// ELIMINADO: $conn->close() de aquí. 
// La conexión debe permanecer abierta para que header.php pueda usarla.

$page_title = "Nuevo Usuario";
include '../includes/header.php';
?>

<div class="dashboard-container">
    <div class="form-container">
        <div class="form-header">
            <h1><i class="fas fa-user-plus"></i> Nuevo Usuario</h1>
            <p>Registra un nuevo usuario del sistema</p>
        </div>
        
        <?php if (!empty($errores['general'])): ?>
        <div class="alert alert-danger">
            <?php echo $errores['general']; ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-row">
                <div class="form-group">
                    <label for="nombre" class="required">Nombre completo</label>
                    <input type="text" id="nombre" name="nombre" class="form-control" 
                           value="<?php echo htmlspecialchars($datos['nombre']); ?>" required>
                    <?php if (isset($errores['nombre'])): ?>
                    <div class="error-message" style="color:red; font-size:0.8rem;"><?php echo $errores['nombre']; ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label for="email" class="required">Email</label>
                    <input type="email" id="email" name="email" class="form-control" 
                           value="<?php echo htmlspecialchars($datos['email']); ?>" required>
                    <?php if (isset($errores['email'])): ?>
                    <div class="error-message" style="color:red; font-size:0.8rem;"><?php echo $errores['email']; ?></div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="telefono">Teléfono</label>
                    <input type="tel" id="telefono" name="telefono" class="form-control" 
                           value="<?php echo htmlspecialchars($datos['telefono']); ?>">
                </div>
                
                <div class="form-group">
                    <label for="rol" class="required">Rol</label>
                    <select id="rol" name="rol" class="form-control select-control" required>
                        <option value="secretaria" <?php echo $datos['rol'] == 'secretaria' ? 'selected' : ''; ?>>Secretaría</option>
                        <option value="coordinador" <?php echo $datos['rol'] == 'coordinador' ? 'selected' : ''; ?>>Coordinador</option>
                        <option value="admin" <?php echo $datos['rol'] == 'admin' ? 'selected' : ''; ?>>Administrador</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="estado" class="required">Estado</label>
                    <select id="estado" name="estado" class="form-control select-control" required>
                        <option value="activo" <?php echo $datos['estado'] == 'activo' ? 'selected' : ''; ?>>Activo</option>
                        <option value="inactivo" <?php echo $datos['estado'] == 'inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="password" class="required">Contraseña</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                    <?php if (isset($errores['password'])): ?>
                    <div class="error-message" style="color:red; font-size:0.8rem;"><?php echo $errores['password']; ?></div>
                    <?php endif; ?>
                    <small class="form-text text-muted">Mínimo 8 caracteres</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password" class="required">Confirmar Contraseña</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                    <?php if (isset($errores['confirm_password'])): ?>
                    <div class="error-message" style="color:red; font-size:0.8rem;"><?php echo $errores['confirm_password']; ?></div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="form-actions" style="margin-top: 20px; display: flex; gap: 10px;">
                <button type="submit" class="btn btn-submit" style="background: #4361ee; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;">
                    <i class="fas fa-save"></i> Guardar Usuario
                </button>
                <a href="gestionar.php" class="btn btn-cancel" style="background: #f8f9fa; color: #333; padding: 10px 20px; border: 1px solid #ddd; border-radius: 5px; text-decoration: none;">
                    Cancelar
                </a>
            </div>
        </form>
    </div>
</div>

<script>
// Validación visual rápida de contraseñas
document.getElementById('confirm_password').addEventListener('input', function() {
    const password = document.getElementById('password').value;
    if (this.value !== password) {
        this.style.borderColor = '#e71d36';
    } else {
        this.style.borderColor = '#2ec4b6';
    }
});
</script>

<?php 
include '../includes/footer.php'; 
// La conexión se cerrará automáticamente al final del archivo o puedes hacerlo aquí:
if(isset($conn)) { $conn->close(); }
?>