<?php
require_once '../includes/auth.php';
requireAdmin();

$id = $_GET['id'] ?? 0;
if (empty($id)) {
    header('Location: gestionar.php');
    exit();
}

$conn = conectarDB();
$errores = [];

// Obtener datos actuales
$sql = "SELECT id, nombre, email, telefono, rol, estado FROM usuarios WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$usuario) {
    $conn->close();
    header('Location: gestionar.php?error=no_encontrado');
    exit();
}

$datos = $usuario;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = array_merge($datos, $_POST);
    
    // Validaciones
    if (empty($datos['nombre'])) {
        $errores['nombre'] = 'El nombre es requerido';
    }
    
    if (empty($datos['email'])) {
        $errores['email'] = 'El email es requerido';
    } elseif (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
        $errores['email'] = 'Email inválido';
    } else {
        // Verificar email único (excluyendo este usuario)
        $sql = "SELECT id FROM usuarios WHERE email = ? AND id != ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $datos['email'], $id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errores['email'] = 'Este email ya está registrado';
        }
        $stmt->close();
    }
    
    // Si se cambia la contraseña
    if (!empty($datos['password'])) {
        if (strlen($datos['password']) < 8) {
            $errores['password'] = 'Mínimo 8 caracteres';
        } elseif ($datos['password'] != $datos['confirm_password']) {
            $errores['confirm_password'] = 'Las contraseñas no coinciden';
        }
    }
    
    // Actualizar si no hay errores
    if (empty($errores)) {
        if (!empty($datos['password'])) {
            $password_hash = password_hash($datos['password'], PASSWORD_DEFAULT);
            $sql = "UPDATE usuarios SET nombre = ?, email = ?, telefono = ?, 
                    password = ?, rol = ?, estado = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssi",
                $datos['nombre'],
                $datos['email'],
                $datos['telefono'],
                $password_hash,
                $datos['rol'],
                $datos['estado'],
                $id
            );
        } else {
            $sql = "UPDATE usuarios SET nombre = ?, email = ?, telefono = ?, 
                    rol = ?, estado = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssi",
                $datos['nombre'],
                $datos['email'],
                $datos['telefono'],
                $datos['rol'],
                $datos['estado'],
                $id
            );
        }
        
        if ($stmt->execute()) {
            // Registrar auditoría
            unset($datos['password'], $datos['confirm_password']);
            registrarAuditoria('usuarios', 'UPDATE', $id, json_encode($usuario), json_encode($datos));
            
            $_SESSION['flash_message'] = 'Usuario actualizado exitosamente';
            $_SESSION['flash_type'] = 'success';
            header('Location: gestionar.php');
            exit();
        } else {
            $errores['general'] = 'Error al actualizar: ' . $conn->error;
        }
        $stmt->close();
    }
}

$conn->close();
include '../includes/header.php';
?>

<div class="dashboard-container">
    <div class="form-container">
        <div class="form-header">
            <h1><i class="fas fa-edit"></i> Editar Usuario</h1>
            <p>Modifica los datos del usuario</p>
        </div>
        
        <form method="POST" action="">
            <div class="form-row">
                <div class="form-group">
                    <label for="nombre" class="required">Nombre completo</label>
                    <input type="text" id="nombre" name="nombre" class="form-control" 
                           value="<?php echo htmlspecialchars($datos['nombre']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email" class="required">Email</label>
                    <input type="email" id="email" name="email" class="form-control" 
                           value="<?php echo htmlspecialchars($datos['email']); ?>" required>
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
            
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i>
                Deja los campos de contraseña vacíos si no deseas cambiarla.
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="password">Nueva Contraseña</label>
                    <input type="password" id="password" name="password" class="form-control">
                    <div class="form-text">Mínimo 8 caracteres</div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirmar Contraseña</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control">
                </div>
            </div>
            
            <div class="form-actions">
                <a href="gestionar.php" class="btn btn-cancel">Cancelar</a>
                <button type="submit" class="btn btn-submit">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>