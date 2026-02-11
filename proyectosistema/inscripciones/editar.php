<?php
require_once '../includes/auth.php';
require_once '../config/database.php'; // Vital para conectarDB()

requireLogin();

$conn = conectarDB();
$id = $_GET['id'] ?? 0;

// Lógica de obtención de datos
$sql = "SELECT i.*, 
        e.cedula, e.nombres as estudiante_nombres, e.apellidos as estudiante_apellidos,
        c.nombre as carrera_nombre, c.codigo as carrera_codigo
        FROM inscripciones i
        JOIN estudiantes e ON i.estudiante_id = e.id
        JOIN carreras c ON i.carrera_id = c.id
        WHERE i.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$inscripcion = $stmt->get_result()->fetch_assoc();

if (!$inscripcion) {
    header('Location: consultar.php?error=no_encontrada');
    exit();
}

$carreras = $conn->query("SELECT id, nombre, codigo FROM carreras WHERE estado = 'activa' OR id = " . $inscripcion['carrera_id']);

$page_title = "Editar Inscripción";
include '../includes/header.php';
?>

<style>
    :root {
        --primary: #4361ee;
        --secondary: #3f37c9;
        --success: #2ec4b6;
        --danger: #e71d36;
        --warning: #ff9f1c;
        --dark: #2b2d42;
        --gray-light: #f8f9fa;
        --border-radius: 12px;
        --box-shadow: 0 8px 30px rgba(0,0,0,0.05);
    }

    .dashboard-container {
        max-width: 1000px;
        margin: 2rem auto;
        padding: 0 1rem;
        font-family: 'Segoe UI', Roboto, sans-serif;
    }

    .form-container {
        background: white;
        border-radius: var(--border-radius);
        padding: 2.5rem;
        box-shadow: var(--box-shadow);
        border: 1px solid #edf2f7;
    }

    .page-header {
        margin-bottom: 2rem;
        border-bottom: 2px solid var(--gray-light);
        padding-bottom: 1rem;
    }

    .page-header h1 {
        color: var(--dark);
        font-size: 1.8rem;
        margin-bottom: 0.5rem;
    }

    .student-badge {
        display: inline-flex;
        align-items: center;
        background: var(--gray-light);
        padding: 0.5rem 1rem;
        border-radius: 50px;
        color: var(--secondary);
        font-weight: 600;
    }

    .form-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 1.5rem;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }

    .form-group label {
        font-weight: 600;
        color: var(--dark);
        font-size: 0.9rem;
    }

    .form-control {
        padding: 0.8rem;
        border: 1.5px solid #e2e8f0;
        border-radius: 8px;
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.15);
    }

    textarea.form-control {
        resize: vertical;
        min-height: 100px;
    }

    .form-actions {
        display: flex;
        gap: 1rem;
        margin-top: 2rem;
        padding-top: 1.5rem;
        border-top: 1px solid #edf2f7;
    }

    .btn-save {
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        color: white;
        border: none;
        padding: 0.8rem 2rem;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        transition: transform 0.2s;
    }

    .btn-save:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
    }

    .btn-cancel {
        background: white;
        color: #64748b;
        border: 1.5px solid #e2e8f0;
        padding: 0.8rem 2rem;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-cancel:hover {
        background: #f1f5f9;
        color: var(--dark);
    }

    .required::after {
        content: " *";
        color: var(--danger);
    }
</style>

<div class="dashboard-container">
    <div class="form-container">
        <header class="page-header">
            <h1><i class="fas fa-pen-nib" style="color: var(--primary);"></i> Editar Inscripción</h1>
            <div class="student-badge">
                <i class="fas fa-user-graduate" style="margin-right: 8px;"></i>
                <?php echo htmlspecialchars($inscripcion['estudiante_nombres'] . " " . $inscripcion['estudiante_apellidos']); ?>
            </div>
        </header>

        <form method="POST" action="procesar_edicion.php">
            <input type="hidden" name="id" value="<?php echo $id; ?>">
            
            <div class="form-row">
                <div class="form-group">
                    <label class="required">Carrera Destino</label>
                    <select name="carrera_id" class="form-control" required>
                        <?php while($c = $carreras->fetch_assoc()): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo ($c['id'] == $inscripcion['carrera_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['nombre'] . " (" . $c['codigo'] . ")"); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="required">Período Académico</label>
                    <div style="display: flex; gap: 0.5rem;">
                        <select name="semestre" class="form-control" style="flex: 1;">
                            <option value="1" <?php echo ($inscripcion['semestre'] == 1) ? 'selected' : ''; ?>>Semestre 1</option>
                            <option value="2" <?php echo ($inscripcion['semestre'] == 2) ? 'selected' : ''; ?>>Semestre 2</option>
                        </select>
                        <input type="number" name="anio" class="form-control" style="flex: 1;" value="<?php echo $inscripcion['anio']; ?>" placeholder="Año">
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="required">Fecha de Registro</label>
                    <input type="date" name="fecha_inscripcion" class="form-control" value="<?php echo $inscripcion['fecha_inscripcion']; ?>" required>
                </div>

                <div class="form-group">
                    <label class="required">Estado de Proceso</label>
                    <select name="estado" class="form-control" required>
                        <option value="pendiente" <?php echo ($inscripcion['estado'] == 'pendiente') ? 'selected' : ''; ?>>🟠 Pendiente</option>
                        <option value="aprobada" <?php echo ($inscripcion['estado'] == 'aprobada') ? 'selected' : ''; ?>>🟢 Aprobada</option>
                        <option value="rechazada" <?php echo ($inscripcion['estado'] == 'rechazada') ? 'selected' : ''; ?>>🔴 Rechazada</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Promedio Académico</label>
                    <input type="number" step="0.01" name="calificacion_promedio" class="form-control" value="<?php echo $inscripcion['calificacion_promedio']; ?>" placeholder="0.00">
                </div>
            </div>

            <div class="form-group">
                <label>Observaciones Internas</label>
                <textarea name="observaciones" class="form-control" placeholder="Escriba aquí notas relevantes sobre el cambio..."><?php echo htmlspecialchars($inscripcion['observaciones']); ?></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-save">
                    <i class="fas fa-check-circle"></i> Actualizar Registro
                </button>
                <a href="consultar.php?id=<?php echo $id; ?>" class="btn-cancel">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>