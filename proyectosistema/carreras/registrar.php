<?php
require_once '../includes/auth.php';
// SOLUCIÓN: Importar el archivo que contiene la función conectarDB()
require_once '../config/database.php'; 

requireLogin();

$conn = conectarDB();
$errores = [];
$datos = [
    'codigo' => '',
    'nombre' => '',
    'descripcion' => '',
    'duracion_semestres' => 10,
    'creditos_totales' => 200,
    'cupo_maximo' => 50,
    'estado' => 'activa'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitizar entrada para evitar que el array se descontrole
    $datos['codigo'] = trim($_POST['codigo'] ?? '');
    $datos['nombre'] = trim($_POST['nombre'] ?? '');
    $datos['descripcion'] = trim($_POST['descripcion'] ?? '');
    $datos['duracion_semestres'] = $_POST['duracion_semestres'] ?? 10;
    $datos['creditos_totales'] = $_POST['creditos_totales'] ?? 200;
    $datos['cupo_maximo'] = $_POST['cupo_maximo'] ?? 50;
    $datos['estado'] = $_POST['estado'] ?? 'activa';
    
    // Validaciones
    if (empty($datos['codigo'])) {
        $errores['codigo'] = 'El código es requerido';
    } elseif (!preg_match('/^[A-Z0-9-]+$/', $datos['codigo'])) {
        $errores['codigo'] = 'Código inválido (solo mayúsculas, números y guiones)';
    } else {
        // Verificar código único
        $sql = "SELECT id FROM carreras WHERE codigo = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $datos['codigo']);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errores['codigo'] = 'Este código ya está registrado';
        }
        $stmt->close();
    }
    
    if (empty($datos['nombre'])) {
        $errores['nombre'] = 'El nombre es requerido';
    }
    
    if (empty($datos['duracion_semestres']) || !is_numeric($datos['duracion_semestres'])) {
        $errores['duracion_semestres'] = 'Duración inválida';
    } elseif ($datos['duracion_semestres'] < 1 || $datos['duracion_semestres'] > 20) {
        $errores['duracion_semestres'] = 'La duración debe estar entre 1 y 20 semestres';
    }
    
    if (empty($datos['cupo_maximo']) || !is_numeric($datos['cupo_maximo'])) {
        $errores['cupo_maximo'] = 'Cupo máximo inválido';
    } elseif ($datos['cupo_maximo'] < 1) {
        $errores['cupo_maximo'] = 'El cupo debe ser mayor a 0';
    }
    
    // Insertar si no hay errores
    if (empty($errores)) {
        $sql = "INSERT INTO carreras (codigo, nombre, descripcion, duracion_semestres, 
                creditos_totales, cupo_maximo, cupo_disponible, estado, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $cupo_disponible = $datos['cupo_maximo'];
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssiiissi",
            $datos['codigo'],
            $datos['nombre'],
            $datos['descripcion'],
            $datos['duracion_semestres'],
            $datos['creditos_totales'],
            $datos['cupo_maximo'],
            $cupo_disponible,
            $datos['estado'],
            $_SESSION['usuario_id']
        );
        
        if ($stmt->execute()) {
            $carrera_id = $stmt->insert_id;
            
            // Registrar en auditoría si la función existe
            if (function_exists('registrarAuditoria')) {
                registrarAuditoria('carreras', 'INSERT', $carrera_id, null, json_encode($datos));
            }
            
            $_SESSION['flash_message'] = 'Carrera registrada exitosamente';
            $_SESSION['flash_type'] = 'success';
            header('Location: gestionar.php');
            exit();
        } else {
            $errores['general'] = 'Error al guardar: ' . $conn->error;
        }
        $stmt->close();
    }
}

// IMPORTANTE: No cierres la conexión aquí si vas a usar el header.php 
// que podría necesitar la base de datos o variables de sesión activas.

$page_title = "Nueva Carrera";
include '../includes/header.php';
?>

<div class="dashboard-container">
    <div class="form-container" style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
        <div class="form-header" style="text-align: center; margin-bottom: 30px;">
            <h1><i class="fas fa-graduation-cap"></i> Nueva Carrera</h1>
            <p>Registra una nueva carrera universitaria</p>
        </div>
        
        <?php if (!empty($errores['general'])): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
            <?php echo $errores['general']; ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div class="form-group">
                    <label for="codigo" style="font-weight: bold;">Código <span style="color:red">*</span></label>
                    <input type="text" id="codigo" name="codigo" class="form-control" 
                           value="<?php echo htmlspecialchars($datos['codigo']); ?>"
                           placeholder="Ej: ING-SIS" maxlength="20" required 
                           style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                    <?php if (isset($errores['codigo'])): ?>
                    <div style="color: red; font-size: 12px;"><?php echo $errores['codigo']; ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label for="nombre" style="font-weight: bold;">Nombre <span style="color:red">*</span></label>
                    <input type="text" id="nombre" name="nombre" class="form-control" 
                           value="<?php echo htmlspecialchars($datos['nombre']); ?>"
                           placeholder="Ej: Ingeniería en Sistemas" required
                           style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                    <?php if (isset($errores['nombre'])): ?>
                    <div style="color: red; font-size: 12px;"><?php echo $errores['nombre']; ?></div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="form-group" style="margin-top: 20px;">
                <label for="descripcion" style="font-weight: bold;">Descripción</label>
                <textarea id="descripcion" name="descripcion" class="form-control" 
                          rows="3" placeholder="Descripción de la carrera..."
                          style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;"><?php echo htmlspecialchars($datos['descripcion']); ?></textarea>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 20px; margin-top: 20px;">
                <div class="form-group">
                    <label for="duracion_semestres" style="font-weight: bold;">Semestres</label>
                    <input type="number" id="duracion_semestres" name="duracion_semestres" 
                           class="form-control" min="1" max="20"
                           value="<?php echo htmlspecialchars($datos['duracion_semestres']); ?>" required
                           style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                </div>
                
                <div class="form-group">
                    <label for="creditos_totales" style="font-weight: bold;">Créditos</label>
                    <input type="number" id="creditos_totales" name="creditos_totales" 
                           class="form-control" min="1" max="500"
                           value="<?php echo htmlspecialchars($datos['creditos_totales']); ?>" required
                           style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                </div>
                
                <div class="form-group">
                    <label for="cupo_maximo" style="font-weight: bold;">Cupo Máx.</label>
                    <input type="number" id="cupo_maximo" name="cupo_maximo" 
                           class="form-control" min="1" max="1000"
                           value="<?php echo htmlspecialchars($datos['cupo_maximo']); ?>" required
                           style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                </div>
                
                <div class="form-group">
                    <label for="estado" style="font-weight: bold;">Estado</label>
                    <select id="estado" name="estado" class="form-control" required
                            style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                        <option value="activa" <?php echo $datos['estado'] == 'activa' ? 'selected' : ''; ?>>Activa</option>
                        <option value="inactiva" <?php echo $datos['estado'] == 'inactiva' ? 'selected' : ''; ?>>Inactiva</option>
                    </select>
                </div>
            </div>
            
            <div style="margin-top: 30px; display: flex; justify-content: flex-end; gap: 15px;">
                <a href="gestionar.php" style="padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 5px;">Cancelar</a>
                <button type="submit" style="padding: 10px 20px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer;">Guardar Carrera</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('cupo_maximo').addEventListener('input', function() {
    const cupo = parseInt(this.value) || 0;
    if (cupo > 1000) {
        this.value = 1000;
        alert('El cupo máximo no puede exceder 1000 estudiantes');
    }
});
</script>

<?php 
include '../includes/footer.php'; 
// Cierre de conexión al final
if (isset($conn)) { $conn->close(); }
?>