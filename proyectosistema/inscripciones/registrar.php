<?php
// 1. INCLUSIÓN DE ARCHIVOS Y CONEXIÓN
require_once '../includes/auth.php';

// Intentamos cargar el archivo que contiene conectarDB(). 
// Si tu archivo se llama db.php o database.php, cambia 'config.php' por ese nombre.
if (file_exists('../config/database.php')) {
    require_once '../config/database.php';
}

requireLogin();

// Verificación de la función conectarDB
if (!function_exists('conectarDB')) {
    die("Error: La función conectarDB() no se encuentra definida. Verifica que el archivo de conexión esté incluido correctamente.");
}

$conn = conectarDB();
$errores = [];
$success = false;

// 2. CONTROL DE ESTADO DEL WIZARD (Persistencia)
$paso_actual = isset($_POST['paso_actual']) ? (int)$_POST['paso_actual'] : 1;

// Obtener datos iniciales y sanitizar
$estudiante_id = $_POST['estudiante_id'] ?? ($_GET['estudiante_id'] ?? 0);
$datos = [
    'estudiante_id' => $estudiante_id,
    'carrera_id' => $_POST['carrera_id'] ?? '',
    'semestre' => $_POST['semestre'] ?? '',
    'anio' => $_POST['anio'] ?? date('Y'),
    'fecha_inscripcion' => $_POST['fecha_inscripcion'] ?? date('Y-m-d'),
    'estado' => $_POST['estado'] ?? 'pendiente',
    'calificacion_promedio' => $_POST['calificacion_promedio'] ?? '',
    'observaciones' => trim($_POST['observaciones'] ?? '')
];

// 3. CARGA DE DATOS PARA LOS SELECTORES (Estudiantes y Carreras)
$estudiantes = [];
$sql_estudiantes = "SELECT id, cedula, nombres, apellidos, email FROM estudiantes WHERE estado = 'activo' ORDER BY apellidos ASC";
$result_est = $conn->query($sql_estudiantes);
if ($result_est) $estudiantes = $result_est->fetch_all(MYSQLI_ASSOC);

$carreras = [];
$sql_carreras = "SELECT id, codigo, nombre, cupo_disponible, cupo_maximo FROM carreras WHERE estado = 'activa' ORDER BY nombre ASC";
$result_carr = $conn->query($sql_carreras);
if ($result_carr) $carreras = $result_carr->fetch_all(MYSQLI_ASSOC);

// 4. LÓGICA DE PROCESAMIENTO (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_finalizar'])) {
    
    // Validaciones de seguridad
    if (empty($datos['estudiante_id'])) $errores['estudiante_id'] = 'Seleccione un estudiante.';
    if (empty($datos['carrera_id'])) $errores['carrera_id'] = 'Seleccione una carrera.';
    
    // Validar si ya está inscrito
    if (empty($errores)) {
        $sql_check = "SELECT id FROM inscripciones WHERE estudiante_id = ? AND carrera_id = ? AND semestre = ? AND anio = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("iiss", $datos['estudiante_id'], $datos['carrera_id'], $datos['semestre'], $datos['anio']);
        $stmt_check->execute();
        if ($stmt_check->get_result()->num_rows > 0) {
            $errores['general'] = "El alumno ya posee una inscripción para esta carrera en el período seleccionado.";
        }
        $stmt_check->close();
    }

    // Inserción
    if (empty($errores)) {
        $sql_ins = "INSERT INTO inscripciones (estudiante_id, carrera_id, semestre, anio, fecha_inscripcion, estado, calificacion_promedio, observaciones, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_ins = $conn->prepare($sql_ins);
        $stmt_ins->bind_param("iissssdii", 
            $datos['estudiante_id'], $datos['carrera_id'], $datos['semestre'], 
            $datos['anio'], $datos['fecha_inscripcion'], $datos['estado'], 
            $datos['calificacion_promedio'], $datos['observaciones'], $_SESSION['usuario_id']
        );
        
        if ($stmt_ins->execute()) {
            $nuevo_id = $stmt_ins->insert_id;
            // Actualizar cupo si se aprueba de inmediato
            if ($datos['estado'] == 'aprobada') {
                $conn->query("UPDATE carreras SET cupo_disponible = cupo_disponible - 1 WHERE id = " . $datos['carrera_id']);
            }
            header("Location: consultar.php?id=$nuevo_id&msg=ok");
            exit;
        } else {
            $errores['general'] = "Error al guardar: " . $conn->error;
        }
    }
}


$page_title = "Registrar Inscripción";
include '../includes/header.php';
?>

<style>
    .wizard-container { max-width: 900px; margin: 20px auto; background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
    .step-header { display: flex; justify-content: space-between; margin-bottom: 30px; border-bottom: 2px solid #eee; padding-bottom: 20px; }
    .step-item { flex: 1; text-align: center; color: #ccc; font-weight: bold; }
    .step-item.active { color: #2563eb; border-bottom: 3px solid #2563eb; padding-bottom: 17px; }
    .step-content { display: none; }
    .step-content.active { display: block; animation: fadeIn 0.3s ease-in; }
    .selectable-card { border: 1px solid #ddd; padding: 15px; margin-bottom: 10px; border-radius: 8px; cursor: pointer; transition: 0.2s; }
    .selectable-card:hover { border-color: #2563eb; background: #f8faff; }
    .selectable-card.selected { border-color: #2563eb; background: #eff6ff; border-width: 2px; }
    .error-msg { color: #dc2626; background: #fee2e2; padding: 10px; border-radius: 5px; margin-bottom: 15px; }
    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
</style>

<div class="dashboard-container">
    <div class="wizard-container">
        <h2><i class="fas fa-edit"></i> Registro de Inscripción</h2>

        <?php if (isset($errores['general'])): ?>
            <div class="error-msg"><?php echo $errores['general']; ?></div>
        <?php endif; ?>

        <div class="step-header">
            <div class="step-item <?php echo $paso_actual >= 1 ? 'active' : ''; ?>">1. Estudiante</div>
            <div class="step-item <?php echo $paso_actual >= 2 ? 'active' : ''; ?>">2. Carrera</div>
            <div class="step-item <?php echo $paso_actual >= 3 ? 'active' : ''; ?>">3. Detalles</div>
        </div>

        <form id="formInscripcion" method="POST">
            <input type="hidden" name="paso_actual" id="paso_actual" value="<?php echo $paso_actual; ?>">
            <input type="hidden" name="estudiante_id" id="estudiante_id_val" value="<?php echo $datos['estudiante_id']; ?>">
            <input type="hidden" name="carrera_id" id="carrera_id_val" value="<?php echo $datos['carrera_id']; ?>">

            <div id="step1" class="step-content <?php echo $paso_actual == 1 ? 'active' : ''; ?>">
                <h4>Seleccione al Estudiante</h4>
                <input type="text" class="form-control mb-3" placeholder="Filtrar por nombre o cédula..." onkeyup="filtrarContenido(this, 'listaEstudiantes')">
                <div id="listaEstudiantes" style="max-height: 300px; overflow-y: auto;">
                    <?php foreach ($estudiantes as $e): ?>
                        <div class="selectable-card <?php echo ($datos['estudiante_id'] == $e['id']) ? 'selected' : ''; ?>" 
                             onclick="marcarSeleccion(this, 'estudiante_id_val', <?php echo $e['id']; ?>)">
                            <strong><?php echo $e['apellidos'] . " " . $e['nombres']; ?></strong><br>
                            <small>C.I: <?php echo $e['cedula']; ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="mt-4 text-end">
                    <button type="button" class="btn btn-primary" onclick="navegar(2)">Siguiente <i class="fas fa-arrow-right"></i></button>
                </div>
            </div>

            <div id="step2" class="step-content <?php echo $paso_actual == 2 ? 'active' : ''; ?>">
                <h4>Seleccione la Carrera</h4>
                <div id="listaCarreras" style="max-height: 300px; overflow-y: auto;">
                    <?php foreach ($carreras as $c): ?>
                        <div class="selectable-card <?php echo ($datos['carrera_id'] == $c['id']) ? 'selected' : ''; ?>" 
                             onclick="marcarSeleccion(this, 'carrera_id_val', <?php echo $c['id']; ?>)">
                            <strong><?php echo $c['nombre']; ?></strong> (<?php echo $c['codigo']; ?>)<br>
                            <small>Disponibles: <?php echo $c['cupo_disponible']; ?> cupos</small>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="mt-4 d-flex justify-content-between">
                    <button type="button" class="btn btn-secondary" onclick="navegar(1)"><i class="fas fa-arrow-left"></i> Anterior</button>
                    <button type="button" class="btn btn-primary" onclick="navegar(3)">Siguiente <i class="fas fa-arrow-right"></i></button>
                </div>
            </div>

            <div id="step3" class="step-content <?php echo $paso_actual == 3 ? 'active' : ''; ?>">
                <h4>Datos de la Inscripción</h4>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label>Año Académico</label>
                        <input type="number" name="anio" class="form-control" value="<?php echo $datos['anio']; ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Semestre</label>
                        <select name="semestre" class="form-control">
                            <option value="1" <?php if($datos['semestre'] == '1') echo 'selected'; ?>>Primero</option>
                            <option value="2" <?php if($datos['semestre'] == '2') echo 'selected'; ?>>Segundo</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Fecha de Registro</label>
                        <input type="date" name="fecha_inscripcion" class="form-control" value="<?php echo $datos['fecha_inscripcion']; ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Estado Inicial</label>
                        <select name="estado" class="form-control">
                            <option value="pendiente" <?php if($datos['estado'] == 'pendiente') echo 'selected'; ?>>Pendiente</option>
                            <option value="aprobada" <?php if($datos['estado'] == 'aprobada') echo 'selected'; ?>>Aprobada</option>
                        </select>
                    </div>
                </div>
                <div class="mt-4 d-flex justify-content-between">
                    <button type="button" class="btn btn-secondary" onclick="navegar(2)"><i class="fas fa-arrow-left"></i> Anterior</button>
                    <button type="submit" name="btn_finalizar" class="btn btn-success">Finalizar e Inscribir <i class="fas fa-check"></i></button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
// Función para marcar visualmente la selección y guardar el ID en el hidden
function marcarSeleccion(elemento, hiddenId, valor) {
    // Desmarcar otros en la misma lista
    const contenedor = elemento.parentElement;
    contenedor.querySelectorAll('.selectable-card').forEach(card => card.classList.remove('selected'));
    
    // Marcar actual
    elemento.classList.add('selected');
    document.getElementById(hiddenId).value = valor;
}

// Navegación entre pasos
function navegar(paso) {
    if (paso === 2 && !document.getElementById('estudiante_id_val').value) {
        alert("Seleccione un estudiante antes de continuar.");
        return;
    }
    if (paso === 3 && !document.getElementById('carrera_id_val').value) {
        alert("Seleccione una carrera antes de continuar.");
        return;
    }

    // Actualizar UI
    document.querySelectorAll('.step-content').forEach(c => c.classList.remove('active'));
    document.getElementById('step' + paso).classList.add('active');
    
    document.getElementById('paso_actual').value = paso;
}

// Filtro de búsqueda simple
function filtrarContenido(input, listaId) {
    const filtro = input.value.toLowerCase();
    const items = document.getElementById(listaId).querySelectorAll('.selectable-card');
    items.forEach(item => {
        item.style.display = item.innerText.toLowerCase().includes(filtro) ? 'block' : 'none';
    });
}
</script>

<?php include '../includes/footer.php'; ?>