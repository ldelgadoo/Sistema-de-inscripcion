<?php
// 1. SEGURIDAD: Validar sesión
require_once '../includes/auth.php';
requireLogin();

// 2. CONFIGURACIÓN DE PÁGINA Y CONEXIÓN
// El header usualmente carga database.php y crea la variable $conn
$page_title = "Gestión de Carreras";
include '../includes/header.php'; 

// Si por alguna razón tu header NO carga la conexión, descomenta la siguiente línea:
// require_once '../config/database.php'; 

// 3. MANEJAR BÚSQUEDA Y FILTROS
$search = $_GET['search'] ?? '';
$estado = $_GET['estado'] ?? 'activa';

// 4. CONSULTA DE CARRERAS (Usando $conn que viene del header)
$sql = "SELECT c.*, 
        (SELECT COUNT(*) FROM inscripciones i WHERE i.carrera_id = c.id AND i.estado = 'aprobada') as estudiantes_inscritos,
        (SELECT COUNT(*) FROM inscripciones i WHERE i.carrera_id = c.id AND i.estado = 'pendiente') as pendientes,
        u.nombre as creador_nombre
        FROM carreras c
        LEFT JOIN usuarios u ON c.created_by = u.id
        WHERE 1=1";

$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND (c.nombre LIKE ? OR c.codigo LIKE ? OR c.descripcion LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
    $types .= "sss";
}

if (!empty($estado) && $estado != 'todas') {
    $sql .= " AND c.estado = ?";
    $params[] = $estado;
    $types .= "s";
}

$sql .= " ORDER BY c.nombre";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$carreras = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<style>
    /* Estilos mejorados para las tarjetas */
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
    .stat-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-left: 5px solid #4361ee; }
    .stat-number { font-size: 2.2em; font-weight: 700; color: #333; display: block; }
    .stat-label { color: #666; font-size: 0.95em; }
    .carrera-card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: 2px solid transparent; transition: 0.3s; }
    .carrera-card:hover { border-color: #4361ee; transform: translateY(-5px); }
    .carrera-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; }
    .carrera-title { font-size: 1.4em; font-weight: 700; color: #333; display: flex; align-items: center; gap: 10px; }
    .carrera-codigo { background: #f1f5f9; padding: 5px 15px; border-radius: 20px; font-family: monospace; font-weight: 600; font-size: 0.8em; }
    .carrera-estado { padding: 6px 15px; border-radius: 20px; font-size: 0.9em; font-weight: 600; }
    .estado-activa { background: #dcfce7; color: #166534; }
    .estado-inactiva { background: #f1f5f9; color: #475569; }
    .estado-cerrada { background: #fee2e2; color: #991b1b; }
    .carrera-info { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px; margin-bottom: 25px; }
    .info-label { color: #666; font-size: 0.85em; display: block; }
    .info-value { font-weight: 600; color: #333; }
    .progress-bar { height: 10px; background: #e2e8f0; border-radius: 5px; overflow: hidden; margin: 15px 0; }
    .progress-fill { height: 100%; background: linear-gradient(90deg, #4361ee, #3f37c9); transition: width 0.5s ease; }
    .carrera-actions { display: flex; gap: 10px; margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee; }
    .btn-action { padding: 8px 16px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 0.9em; transition: 0.2s; }
    .btn-edit { background: #4361ee; color: white; }
    .btn-view { background: #f8fafc; color: #333; border: 1px solid #ddd; }
    .btn-delete { background: #fff; color: #dc3545; border: 1px solid #dc3545; }
    .btn-delete:hover { background: #dc3545; color: white; }
</style>

<div class="dashboard-container" style="padding: 20px;">
    <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <div class="page-title">
            <h2 style="margin:0;"><i class="fas fa-graduation-cap"></i> Gestión de Carreras</h2>
            <p style="color: #666; margin: 5px 0 0 0;">Administra la oferta académica del sistema</p>
        </div>
        <a href="registrar.php" class="btn-edit btn-action">
            <i class="fas fa-plus"></i> Nueva Carrera
        </a>
    </div>

    <?php
    $total_carreras = count($carreras);
    $carreras_activas = array_filter($carreras, fn($c) => $c['estado'] == 'activa');
    $total_estudiantes = array_sum(array_column($carreras, 'estudiantes_inscritos'));
    ?>
    
    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-number"><?= $total_carreras ?></span>
            <span class="stat-label">Total Carreras</span>
        </div>
        <div class="stat-card">
            <span class="stat-number"><?= count($carreras_activas) ?></span>
            <span class="stat-label">Activas</span>
        </div>
        <div class="stat-card">
            <span class="stat-number"><?= $total_estudiantes ?></span>
            <span class="stat-label">Estudiantes Inscritos</span>
        </div>
    </div>

    <div style="background: white; padding: 20px; border-radius: 12px; margin-bottom: 30px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
        <form method="GET" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end;">
            <div style="flex: 1; min-width: 250px;">
                <label style="display:block; margin-bottom:5px; font-size:0.9em;">Buscar</label>
                <input type="text" name="search" class="form-control" placeholder="Nombre o código..." value="<?= htmlspecialchars($search) ?>" style="width:100%; padding:8px; border:1px solid #ddd; border-radius:6px;">
            </div>
            <div style="width: 150px;">
                <label style="display:block; margin-bottom:5px; font-size:0.9em;">Estado</label>
                <select name="estado" style="width:100%; padding:8px; border:1px solid #ddd; border-radius:6px;">
                    <option value="todas" <?= $estado == 'todas' ? 'selected' : '' ?>>Todas</option>
                    <option value="activa" <?= $estado == 'activa' ? 'selected' : '' ?>>Activas</option>
                    <option value="inactiva" <?= $estado == 'inactiva' ? 'selected' : '' ?>>Inactivas</option>
                </select>
            </div>
            <button type="submit" class="btn-edit btn-action" style="border:none; cursor:pointer;">Filtrar</button>
            <a href="gestionar.php" class="btn-view btn-action">Limpiar</a>
        </form>
    </div>

    <?php if (empty($carreras)): ?>
        <div style="text-align:center; padding: 50px; background:white; border-radius:15px;">
            <i class="fas fa-search" style="font-size: 3em; color: #ddd; margin-bottom: 15px;"></i>
            <h3>No se encontraron carreras</h3>
        </div>
    <?php else: ?>
        <?php foreach ($carreras as $carrera): 
            $ocupacion = $carrera['cupo_maximo'] > 0 ? 
                round(($carrera['estudiantes_inscritos']) / $carrera['cupo_maximo'] * 100, 1) : 0;
        ?>
        <div class="carrera-card">
            <div class="carrera-header">
                <div>
                    <div class="carrera-title">
                        <?= htmlspecialchars($carrera['nombre']) ?>
                        <span class="carrera-codigo"><?= htmlspecialchars($carrera['codigo']) ?></span>
                    </div>
                    <small style="color: #888;">Creado por: <?= htmlspecialchars($carrera['creador_nombre'] ?? 'Sistema') ?></small>
                </div>
                <span class="carrera-estado estado-<?= $carrera['estado'] ?>">
                    <?= ucfirst($carrera['estado']) ?>
                </span>
            </div>
            
            <div class="carrera-info">
                <div class="info-item">
                    <span class="info-label">Duración</span>
                    <span class="info-value"><?= $carrera['duracion_semestres'] ?> Semestres</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Inscritos</span>
                    <span class="info-value"><?= $carrera['estudiantes_inscritos'] ?> / <?= $carrera['cupo_maximo'] ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Pendientes</span>
                    <span class="info-value" style="color: #f59e0b;"><?= $carrera['pendientes'] ?> solicitudes</span>
                </div>
            </div>
            
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?= min($ocupacion, 100) ?>%"></div>
            </div>
            <div style="display:flex; justify-content:space-between; font-size:0.85em; color:#666;">
                <span><?= $ocupacion ?>% de capacidad</span>
                <span><?= max(0, $carrera['cupo_maximo'] - $carrera['estudiantes_inscritos']) ?> cupos libres</span>
            </div>
            
            <div class="carrera-actions">
                <a href="editar.php?id=<?= $carrera['id'] ?>" class="btn-action btn-edit">Editar</a>
                <a href="../inscripciones/consultar.php?carrera_id=<?= $carrera['id'] ?>" class="btn-action btn-view">Ver Alumnos</a>
                <?php if ($_SESSION['usuario_rol'] == 'admin'): ?>
                <button onclick="confirmarEliminacion(<?= $carrera['id'] ?>, '<?= addslashes($carrera['nombre']) ?>')" class="btn-action btn-delete">Eliminar</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
function confirmarEliminacion(id, nombre) {
    if (confirm(`¿Estás seguro de eliminar la carrera "${nombre}"?\nEsta acción es irreversible.`)) {
        window.location.href = `eliminar.php?id=${id}`;
    }
}
</script>

<?php include '../includes/footer.php'; ?>