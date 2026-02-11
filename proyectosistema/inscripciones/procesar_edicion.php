<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = conectarDB();
    
    // 1. Forzar que mysqli lance excepciones para atraparlas en el CATCH
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $id = intval($_POST['id']);
    $carrera_id = intval($_POST['carrera_id']);
    $semestre = $_POST['semestre'];
    $anio = intval($_POST['anio']);
    $fecha_inscripcion = $_POST['fecha_inscripcion'];
    $estado_nuevo = $_POST['estado'];
    $calificacion = !empty($_POST['calificacion_promedio']) ? floatval($_POST['calificacion_promedio']) : 0;
    $observaciones = trim($_POST['observaciones']);

    try {
        // Iniciar transacción inmediatamente
        $conn->begin_transaction();

        // 2. Obtener datos anteriores (Usando la misma conexión)
        $sql_old = "SELECT estado, carrera_id FROM inscripciones WHERE id = ? FOR UPDATE";
        $stmt_old = $conn->prepare($sql_old);
        $stmt_old->bind_param("i", $id);
        $stmt_old->execute();
        $data_old = $stmt_old->get_result()->fetch_assoc();
        
        if (!$data_old) {
            throw new Exception("Registro no encontrado.");
        }
        
        $estado_anterior = $data_old['estado'];
        $carrera_anterior = $data_old['carrera_id'];

        // 3. Actualizar la inscripción
        $sql_upd = "UPDATE inscripciones SET 
                    carrera_id = ?, semestre = ?, anio = ?, 
                    fecha_inscripcion = ?, estado = ?, 
                    calificacion_promedio = ?, observaciones = ?,
                    revisado_por = ?, fecha_revision = NOW() 
                    WHERE id = ?";
        
        $stmt_upd = $conn->prepare($sql_upd);
        $user_id = $_SESSION['usuario_id'] ?? 1;
        $stmt_upd->bind_param("issssdsii", 
            $carrera_id, $semestre, $anio, $fecha_inscripcion, 
            $estado_nuevo, $calificacion, $observaciones, 
            $user_id, $id
        );
        $stmt_upd->execute();

        // 4. Lógica de Cupos - USANDO PREPARED STATEMENTS PARA EVITAR ERRORES
        // Caso: Se aprueba (restar cupo)
        if ($estado_anterior !== 'aprobada' && $estado_nuevo === 'aprobada') {
            $upd_cupo = $conn->prepare("UPDATE carreras SET cupo_disponible = cupo_disponible - 1 WHERE id = ?");
            $upd_cupo->bind_param("i", $carrera_id);
            $upd_cupo->execute();
        }
        
        // Caso: Deja de estar aprobada (devolver cupo)
        if ($estado_anterior === 'aprobada' && $estado_nuevo !== 'aprobada') {
            $upd_cupo = $conn->prepare("UPDATE carreras SET cupo_disponible = cupo_disponible + 1 WHERE id = ?");
            $upd_cupo->bind_param("i", $carrera_anterior);
            $upd_cupo->execute();
        }

        // Caso: Cambio de carrera manteniendo aprobación
        if ($estado_anterior === 'aprobada' && $estado_nuevo === 'aprobada' && $carrera_anterior != $carrera_id) {
            $upd_old = $conn->prepare("UPDATE carreras SET cupo_disponible = cupo_disponible + 1 WHERE id = ?");
            $upd_old->bind_param("i", $carrera_anterior);
            $upd_old->execute();
            
            $upd_new = $conn->prepare("UPDATE carreras SET cupo_disponible = cupo_disponible - 1 WHERE id = ?");
            $upd_new->bind_param("i", $carrera_id);
            $upd_new->execute();
        }

        // Si llegó aquí, todo está bien
        $conn->commit();
        $_SESSION['flash_message'] = "Registro actualizado correctamente.";
        $_SESSION['flash_type'] = "success";

    } catch (Exception $e) {
        // Solo intentamos rollback si la conexión no se ha muerto
        if (isset($conn) && $conn instanceof mysqli && @$conn->ping()) {
            $conn->rollback();
        }
        $_SESSION['flash_message'] = "Error: " . $e->getMessage();
        $_SESSION['flash_type'] = "danger";
    } finally {
        // Solo cerramos si el objeto existe y sigue vivo
        if (isset($conn) && $conn instanceof mysqli && @$conn->ping()) {
            $conn->close();
        }
    }

    header("Location: consultar.php?id=$id");
    exit();
}