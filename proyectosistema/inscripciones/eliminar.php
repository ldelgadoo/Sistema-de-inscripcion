<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

requireLogin(); 

$conn = conectarDB();
$id = $_GET['id'] ?? 0;

if (empty($id)) {
    header('Location: consultar.php');
    exit();
}

// 1. Obtener datos antes de cualquier acción
$sql = "SELECT i.*, e.nombres, e.apellidos, c.nombre as carrera_nombre 
        FROM inscripciones i
        JOIN estudiantes e ON i.estudiante_id = e.id
        JOIN carreras c ON i.carrera_id = c.id
        WHERE i.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$inscripcion = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$inscripcion) {
    header('Location: consultar.php?error=no_encontrada');
    exit();
}

$error_critico = null;

// 2. PROCESAMIENTO (Antes de cualquier HTML o Header)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar_eliminacion'])) {
    
    // Iniciamos la transacción
    $conn->begin_transaction();

    try {
        // A. Devolver cupo si estaba aprobada
        if ($inscripcion['estado'] === 'aprobada') {
            $sql_cupo = "UPDATE carreras SET cupo_disponible = cupo_disponible + 1 WHERE id = ?";
            $st_cupo = $conn->prepare($sql_cupo);
            $st_cupo->bind_param("i", $inscripcion['carrera_id']);
            $st_cupo->execute();
            $st_cupo->close();
        }

        // B. Borrar inscripción
        $sql_del = "DELETE FROM inscripciones WHERE id = ?";
        $st_del = $conn->prepare($sql_del);
        $st_del->bind_param("i", $id);
        $st_del->execute();
        $st_del->close();

        // C. EJECUTAR EL COMMIT AQUÍ (Antes de la auditoría por si acaso)
        $conn->commit();

        // D. Auditoría (la hacemos DESPUÉS del commit para que no afecte la transacción)
        if (function_exists('registrarAuditoria')) {
            registrarAuditoria('inscripciones', 'DELETE', $id, json_encode($inscripcion), null);
        }

        $_SESSION['flash_message'] = "Inscripción eliminada correctamente.";
        $_SESSION['flash_type'] = "success";
        header('Location: consultar.php');
        exit();

    } catch (Exception $e) {
        // Verificamos que la conexión siga abierta antes de intentar el rollback
        if (isset($conn) && $conn->ping()) {
            $conn->rollback();
        }
        $error_critico = "Error en el sistema: " . $e->getMessage();
    }
}

// 3. CARGA VISUAL (Solo llegamos aquí si no se redirigió antes)
include '../includes/header.php'; 
?>

<style>
    .delete-wrapper { display: flex; justify-content: center; align-items: center; min-height: 70vh; padding: 20px; }
    .delete-card { background: white; max-width: 500px; width: 100%; padding: 40px; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); text-align: center; border-top: 6px solid #e71d36; }
    .info-panel { background: #f8f9fa; border-radius: 10px; padding: 15px; margin: 20px 0; text-align: left; border: 1px solid #eee; }
    .btn-group { display: flex; gap: 10px; margin-top: 20px; }
    .btn { flex: 1; padding: 12px; border-radius: 8px; font-weight: bold; cursor: pointer; border: none; text-decoration: none; }
    .btn-delete { background: #e71d36; color: white; }
    .btn-cancel { background: #eee; color: #333; }
</style>

<div class="delete-wrapper">
    <div class="delete-card">
        <h2 style="color: #2d3748;">¿Confirmar Eliminación?</h2>
        
        <?php if ($error_critico): ?>
            <div style="background: #fff5f5; color: #c53030; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
                <?php echo $error_critico; ?>
            </div>
        <?php endif; ?>

        <div class="info-panel">
            <p><strong>Estudiante:</strong> <?php echo htmlspecialchars($inscripcion['nombres'] . ' ' . $inscripcion['apellidos']); ?></p>
            <p><strong>Carrera:</strong> <?php echo htmlspecialchars($inscripcion['carrera_nombre']); ?></p>
            <p><strong>Estado:</strong> <?php echo ucfirst($inscripcion['estado']); ?></p>
        </div>

        <p style="color: #718096; font-size: 0.9rem;">Esta acción eliminará el registro de forma permanente.</p>

        <form method="POST">
            <div class="btn-group">
                <a href="consultar.php" class="btn btn-cancel">Cancelar</a>
                <button type="submit" name="confirmar_eliminacion" class="btn btn-delete">Eliminar Ahora</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>