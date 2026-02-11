<?php
require_once '../includes/auth.php';
require_once '../config/database.php'; 

requireLogin();

$id = $_GET['id'] ?? 0;
if (empty($id)) {
    header('Location: gestionar.php');
    exit();
}

$conn = conectarDB();
$errores = [];

// Obtener datos actuales
$sql = "SELECT * FROM carreras WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$carrera = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$carrera) {
    header('Location: gestionar.php?error=no_encontrada');
    exit();
}

$datos = $carrera;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['codigo'] = trim($_POST['codigo']);
    $datos['nombre'] = trim($_POST['nombre']);
    $datos['descripcion'] = trim($_POST['descripcion']);
    $datos['duracion_semestres'] = intval($_POST['duracion_semestres']);
    $datos['creditos_totales'] = intval($_POST['creditos_totales']);
    $datos['cupo_maximo'] = intval($_POST['cupo_maximo']);
    $datos['estado'] = $_POST['estado'];
    
    if (empty($datos['codigo'])) {
        $errores['codigo'] = 'El código es requerido';
    } else {
        $sql = "SELECT id FROM carreras WHERE codigo = ? AND id != ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $datos['codigo'], $id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errores['codigo'] = 'Este código ya está registrado';
        }
        $stmt->close();
    }
    
    if (empty($errores)) {
        $cupos_ocupados = $carrera['cupo_maximo'] - $carrera['cupo_disponible'];
        $nuevo_cupo_disponible = $datos['cupo_maximo'] - $cupos_ocupados;

        $sql = "UPDATE carreras SET 
                codigo = ?, nombre = ?, descripcion = ?, 
                duracion_semestres = ?, creditos_totales = ?, 
                cupo_maximo = ?, cupo_disponible = ?, estado = ?
                WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssiiiisi",
            $datos['codigo'], $datos['nombre'], $datos['descripcion'],
            $datos['duracion_semestres'], $datos['creditos_totales'],
            $datos['cupo_maximo'], $nuevo_cupo_disponible,
            $datos['estado'], $id
        );
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = 'Carrera actualizada exitosamente';
            $_SESSION['flash_type'] = 'success';
            header('Location: gestionar.php');
            exit();
        } else {
            $errores['general'] = 'Error al actualizar: ' . $conn->error;
        }
    }
}

include '../includes/header.php';
?>

<style>
    :root {
        --primary-color: #4361ee;
        --secondary-color: #6c757d;
        --success-color: #2ec4b6;
        --danger-color: #e71d36;
        --bg-color: #f8f9fa;
        --card-bg: #ffffff;
        --text-color: #2b2d42;
        --border-color: #e2e8f0;
    }

    .dashboard-container {
        padding: 2rem;
        background-color: var(--bg-color);
        min-height: 80vh;
        display: flex;
        justify-content: center;
    }

    .form-container {
        background: var(--card-bg);
        width: 100%;
        max-width: 800px;
        padding: 2.5rem;
        border-radius: 15px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        border: 1px solid var(--border-color);
    }

    .form-header {
        margin-bottom: 2rem;
        border-bottom: 2px solid var(--bg-color);
        padding-bottom: 1rem;
    }

    .form-header h1 {
        color: var(--text-color);
        font-size: 1.75rem;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .form-header p {
        color: var(--secondary-color);
        margin-top: 5px;
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 15px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        margin-bottom: 1rem;
    }

    .form-group label {
        font-weight: 600;
        margin-bottom: 8px;
        color: var(--text-color);
        font-size: 0.9rem;
    }

    .required::after {
        content: " *";
        color: var(--danger-color);
    }

    .form-control {
        padding: 12px 15px;
        border: 1px solid var(--border-color);
        border-radius: 8px;
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.15);
    }

    .error-message {
        color: var(--danger-color);
        font-size: 0.8rem;
        margin-top: 5px;
    }

    .form-text {
        color: var(--secondary-color);
        font-size: 0.85rem;
        margin-top: 5px;
    }

    .form-actions {
        display: flex;
        gap: 15px;
        margin-top: 2rem;
        padding-top: 1.5rem;
        border-top: 1px solid var(--bg-color);
    }

    .btn {
        padding: 12px 25px;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        transition: transform 0.2s, background 0.3s;
        border: none;
    }

    .btn:active {
        transform: scale(0.98);
    }

    .btn-submit {
        background-color: var(--primary-color);
        color: white;
    }

    .btn-submit:hover {
        background-color: #3046bc;
    }

    .btn-cancel {
        background-color: #edf2f7;
        color: var(--secondary-color);
    }

    .btn-cancel:hover {
        background-color: #e2e8f0;
        color: var(--text-color);
    }

    @media (max-width: 600px) {
        .form-row {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="dashboard-container">
    <div class="form-container">
        <div class="form-header">
            <h1><i class="fas fa-edit"></i> Editar Carrera</h1>
            <p>Estás editando: <strong><?php echo htmlspecialchars($carrera['nombre']); ?></strong></p>
        </div>
        
        <?php if (!empty($errores['general'])): ?>
            <div style="background: #fff5f5; color: #c53030; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #feb2b2;">
                <?php echo $errores['general']; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-row">
                <div class="form-group">
                    <label for="codigo" class="required">Código de Carrera</label>
                    <input type="text" id="codigo" name="codigo" class="form-control" 
                           value="<?php echo htmlspecialchars($datos['codigo']); ?>" required>
                    <?php if (isset($errores['codigo'])): ?>
                        <span class="error-message"><?php echo $errores['codigo']; ?></span>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label for="nombre" class="required">Nombre Completo</label>
                    <input type="text" id="nombre" name="nombre" class="form-control" 
                           value="<?php echo htmlspecialchars($datos['nombre']); ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="descripcion">Descripción de la Carrera</label>
                <textarea id="descripcion" name="descripcion" class="form-control" rows="3"><?php echo htmlspecialchars($datos['descripcion']); ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="duracion_semestres">Duración (Semestres)</label>
                    <input type="number" id="duracion_semestres" name="duracion_semestres" 
                           class="form-control" min="1"
                           value="<?php echo htmlspecialchars($datos['duracion_semestres']); ?>">
                </div>
                
                <div class="form-group">
                    <label for="creditos_totales">Créditos Totales</label>
                    <input type="number" id="creditos_totales" name="creditos_totales" 
                           class="form-control" min="1"
                           value="<?php echo htmlspecialchars($datos['creditos_totales']); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="cupo_maximo">Cupo Máximo</label>
                    <input type="number" id="cupo_maximo" name="cupo_maximo" 
                           class="form-control" 
                           value="<?php echo htmlspecialchars($datos['cupo_maximo']); ?>">
                    <small class="form-text">
                        Cupos libres actuales: <strong><?php echo $carrera['cupo_disponible']; ?></strong>
                    </small>
                </div>
                
                <div class="form-group">
                    <label for="estado">Estado Administrativo</label>
                    <select id="estado" name="estado" class="form-control">
                        <option value="activa" <?php echo $datos['estado'] == 'activa' ? 'selected' : ''; ?>>Activa</option>
                        <option value="inactiva" <?php echo $datos['estado'] == 'inactiva' ? 'selected' : ''; ?>>Inactiva</option>
                        <option value="cerrada" <?php echo $datos['estado'] == 'cerrada' ? 'selected' : ''; ?>>Cerrada</option>
                    </select>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-submit">
                    <i class="fas fa-save"></i> Actualizar Carrera
                </button>
                <a href="gestionar.php" class="btn btn-cancel">
                    <i class="fas fa-times"></i> Cancelar
                </a>
            </div>
        </form>
    </div>
</div>

<?php 
include '../includes/footer.php'; 
if(isset($conn)) { $conn->close(); }
?>