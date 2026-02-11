<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

requireAdmin(); // Solo administradores deberían poder eliminar

$conn = conectarDB();
$id = $_GET['id'] ?? 0;

if (empty($id)) {
    header('Location: gestionar.php');
    exit();
}

// 1. Verificar si la carrera existe y si tiene inscripciones asociadas
$sql_check = "SELECT c.nombre, 
             (SELECT COUNT(*) FROM inscripciones WHERE carrera_id = c.id) as total_inscritos 
             FROM carreras c WHERE c.id = ?";
$stmt = $conn->prepare($sql_check);
$stmt->bind_param("i", $id);
$stmt->execute();
$carrera = $stmt->get_result()->fetch_assoc();

if (!$carrera) {
    header('Location: gestionar.php?error=no_encontrada');
    exit();
}

// 2. Procesar la eliminación si se confirma vía POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar'])) {
    if ($carrera['total_inscritos'] > 0) {
        $error_critico = "No se puede eliminar la carrera porque tiene " . $carrera['total_inscritos'] . " alumnos inscritos. Primero debes moverlos o eliminarlos.";
    } else {
        $sql_delete = "DELETE FROM carreras WHERE id = ?";
        $stmt_del = $conn->prepare($sql_delete);
        $stmt_del->bind_param("i", $id);
        
        if ($stmt_del->execute()) {
            if (function_exists('registrarAuditoria')) {
                registrarAuditoria('carreras', 'DELETE', $id, json_encode($carrera), null);
            }
            $_SESSION['flash_message'] = "Carrera eliminada exitosamente.";
            $_SESSION['flash_type'] = "success";
            header('Location: gestionar.php');
            exit();
        } else {
            $error_critico = "Error al intentar eliminar: " . $conn->error;
        }
    }
}

include '../includes/header.php';
?>

<style>
    .delete-container {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 70vh;
        padding: 20px;
    }

    .delete-card {
        background: white;
        max-width: 500px;
        width: 100%;
        padding: 40px;
        border-radius: 15px;
        box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        text-align: center;
        border: 1px solid #eee;
    }

    .warning-icon {
        font-size: 4rem;
        color: #e71d36;
        margin-bottom: 20px;
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.1); }
        100% { transform: scale(1); }
    }

    .delete-card h2 {
        color: #2b2d42;
        margin-bottom: 10px;
    }

    .delete-card p {
        color: #6c757d;
        line-height: 1.6;
        margin-bottom: 30px;
    }

    .carrera-name {
        display: block;
        font-weight: bold;
        color: #2b2d42;
        font-size: 1.2rem;
        margin: 10px 0;
        padding: 10px;
        background: #f8f9fa;
        border-radius: 8px;
    }

    .alert-error {
        background: #fff5f5;
        color: #c53030;
        padding: 15px;
        border-radius: 8px;
        border: 1px solid #feb2b2;
        margin-bottom: 20px;
        text-align: left;
    }

    .actions {
        display: flex;
        gap: 15px;
        justify-content: center;
    }

    .btn {
        padding: 12px 25px;
        border-radius: 8px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        border: none;
        transition: 0.3s;
    }

    .btn-confirm {
        background: #e71d36;
        color: white;
    }

    .btn-confirm:hover {
        background: #c5162b;
        transform: translateY(-2px);
    }

    .btn-back {
        background: #edf2f7;
        color: #4a5568;
    }

    .btn-back:hover {
        background: #e2e8f0;
    }
</style>

<div class="delete-container">
    <div class="delete-card">
        <i class="fas fa-exclamation-triangle warning-icon"></i>
        
        <?php if (isset($error_critico)): ?>
            <div class="alert-error">
                <i class="fas fa-ban"></i> <?php echo $error_critico; ?>
            </div>
            <a href="gestionar.php" class="btn btn-back">Volver a Gestión</a>
        <?php else: ?>
            <h2>¿Estás seguro?</h2>
            <p>Estás a punto de eliminar permanentemente la carrera:</p>
            <span class="carrera-name"><?php echo htmlspecialchars($carrera['nombre']); ?></span>
            <p><small>Esta acción no se puede deshacer y el código de carrera quedará liberado.</small></p>

            <form method="POST">
                <div class="actions">
                    <a href="gestionar.php" class="btn btn-back">No, cancelar</a>
                    <button type="submit" name="confirmar" class="btn btn-confirm">
                        Sí, eliminar carrera
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php 
include '../includes/footer.php'; 
if(isset($conn)) { $conn->close(); }
?>