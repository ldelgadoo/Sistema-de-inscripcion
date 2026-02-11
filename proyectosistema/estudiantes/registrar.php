<?php
require_once '../includes/auth.php';
// Asegúrate de que este archivo exista y contenga la función conectarDB()
require_once '../config/database.php'; 

requireLogin();

$conn = conectarDB();
$errores = [];
$success = false;
$datos = [
    'cedula' => '',
    'nombres' => '',
    'apellidos' => '',
    'fecha_nacimiento' => '',
    'genero' => '',
    'email' => '',
    'telefono' => '',
    'direccion' => '',
    'ciudad' => '',
    'provincia' => '',
    'colegio_procedencia' => '',
    'titulo_bachiller' => '',
    'fecha_ingreso' => date('Y-m-d'),
    'estado' => 'activo',
    'observaciones' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitizar datos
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
    $datos['fecha_ingreso'] = $_POST['fecha_ingreso'] ?? date('Y-m-d');
    $datos['estado'] = $_POST['estado'] ?? 'activo';
    $datos['observaciones'] = trim($_POST['observaciones'] ?? '');
    
    // --- VALIDACIÓN DE CÉDULA (Modificada a 0-8 dígitos) ---
    if (empty($datos['cedula']) && $datos['cedula'] !== "0") {
        $errores['cedula'] = 'La cédula es requerida';
    } elseif (!preg_match('/^[0-9]{1,8}$/', $datos['cedula'])) {
        $errores['cedula'] = 'Cédula inválida (máximo 8 dígitos)';
    } else {
        $sql = "SELECT id FROM estudiantes WHERE cedula = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $datos['cedula']);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errores['cedula'] = 'Esta cédula ya está registrada';
        }
        $stmt->close();
    }
    
    // Validaciones generales
    if (empty($datos['nombres'])) $errores['nombres'] = 'Los nombres son requeridos';
    if (empty($datos['apellidos'])) $errores['apellidos'] = 'Los apellidos son requeridos';
    if (empty($datos['email'])) $errores['email'] = 'El email es requerido';

    if (empty($errores)) {
        $sql = "INSERT INTO estudiantes (
            cedula, nombres, apellidos, fecha_nacimiento, genero, 
            email, telefono, direccion, ciudad, provincia, 
            colegio_procedencia, titulo_bachiller, fecha_ingreso, 
            estado, observaciones, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssssssssssssssi",
            $datos['cedula'], $datos['nombres'], $datos['apellidos'],
            $datos['fecha_nacimiento'], $datos['genero'], $datos['email'],
            $datos['telefono'], $datos['direccion'], $datos['ciudad'],
            $datos['provincia'], $datos['colegio_procedencia'], $datos['titulo_bachiller'],
            $datos['fecha_ingreso'], $datos['estado'], $datos['observaciones'],
            $_SESSION['usuario_id']
        );
        
        if ($stmt->execute()) {
            $estudiante_id = $stmt->insert_id;
            header('Location: consultar.php?id=' . $estudiante_id);
            exit();
        } else {
            $errores['general'] = 'Error en la base de datos: ' . $conn->error;
        }
    }
}

$page_title = "Registrar Estudiante";
include '../includes/header.php';
?>

<style>
    .form-container { background: white; border-radius: 15px; padding: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); max-width: 1000px; margin: 20px auto; }
    .form-section { background: #f8f9fa; border-radius: 12px; padding: 25px; margin-bottom: 25px; }
    .section-header { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; border-bottom: 2px solid #eee; padding-bottom: 10px; }
    .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; }
    .form-group { margin-bottom: 15px; }
    .form-control { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box; }
    .error-message { color: #d93025; font-size: 0.85em; margin-top: 5px; }
    .required:after { content: " *"; color: red; }
    .btn-submit { background: #4361ee; color: white; border: none; padding: 15px 35px; border-radius: 8px; cursor: pointer; font-weight: bold; }
    .btn-cancel { background: #6c757d; color: white; padding: 15px 35px; border-radius: 8px; text-decoration: none; }
</style>

<div class="dashboard-container">
    <div class="form-container">
        <h1>Registrar Nuevo Estudiante</h1>
        
        <form method="POST" id="registroForm">
            <div class="form-section">
                <div class="section-header">
                    <i class="fas fa-id-card"></i> <h2>Datos Principales</h2>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="required">Cédula (Máx 8 dígitos)</label>
                        <input type="text" name="cedula" id="cedula" 
                               class="form-control" 
                               maxlength="8" 
                               value="<?php echo htmlspecialchars($datos['cedula']); ?>" required>
                        <?php if (isset($errores['cedula'])): ?>
                            <div class="error-message"><?php echo $errores['cedula']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label class="required">Nombres</label>
                        <input type="text" name="nombres" class="form-control" value="<?php echo htmlspecialchars($datos['nombres']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="required">Apellidos</label>
                        <input type="text" name="apellidos" class="form-control" value="<?php echo htmlspecialchars($datos['apellidos']); ?>" required>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="section-header">
                    <i class="fas fa-info-circle"></i> <h2>Información Adicional</h2>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="required">Email</label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($datos['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="required">Género</label>
                        <select name="genero" class="form-control" required>
                            <option value="">Seleccione...</option>
                            <option value="M" <?php echo $datos['genero']=='M'?'selected':''; ?>>Masculino</option>
                            <option value="F" <?php echo $datos['genero']=='F'?'selected':''; ?>>Femenino</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="required">Fecha Nacimiento</label>
                        <input type="date" name="fecha_nacimiento" class="form-control" value="<?php echo htmlspecialchars($datos['fecha_nacimiento']); ?>" required>
                    </div>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 15px;">
                <a href="consultar.php" class="btn-cancel">Cancelar</a>
                <button type="submit" class="btn-submit">Guardar Estudiante</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Restringir entrada a solo números y máximo 8 dígitos
    document.getElementById('cedula').addEventListener('input', function (e) {
        this.value = this.value.replace(/[^0-9]/g, '');
        if (this.value.length > 8) {
            this.value = this.value.slice(0, 8);
        }
    });
</script>

<?php 
include '../includes/footer.php'; 
// El cierre de la conexión siempre después de incluir el footer
if (isset($conn)) { $conn->close(); } 
?>