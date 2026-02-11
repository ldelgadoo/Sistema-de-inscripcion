<?php
// 1. SEGURIDAD: Validar sesión antes de cargar cualquier otra cosa
require_once '../includes/auth.php';
requireLogin();

// 2. CARGA DE DEPENDENCIAS: El header ya carga database.php y crea $conn
$page_title = "Gestión de Inscripciones";
include '../includes/header.php'; 

// 3. VARIABLES DE SESIÓN
$usuario_id = $_SESSION['usuario_id'];
$usuario_rol = $_SESSION['usuario_rol'];

// 4. MANEJO DE BÚSQUEDA Y FILTROS
$search = $_GET['search'] ?? '';
$estado = $_GET['estado'] ?? '';
$carrera_id = $_GET['carrera_id'] ?? '';
$page = (int)($_GET['page'] ?? 1);
$limit = 15;
$offset = ($page - 1) * $limit;

// 5. OBTENER CARRERAS PARA EL FILTRO
$carreras = [];
$sql_carreras = "SELECT id, nombre, codigo FROM carreras WHERE estado = 'activa' ORDER BY nombre";
$result_carreras = $conn->query($sql_carreras);
if ($result_carreras) {
    $carreras = $result_carreras->fetch_all(MYSQLI_ASSOC);
}

// 6. CONSTRUIR CONSULTA DE INSCRIPCIONES
$sql = "SELECT i.*, 
        e.cedula, e.nombres as estudiante_nombres, e.apellidos as estudiante_apellidos,
        c.nombre as carrera_nombre, c.codigo as carrera_codigo
        FROM inscripciones i
        JOIN estudiantes e ON i.estudiante_id = e.id
        JOIN carreras c ON i.carrera_id = c.id
        WHERE 1=1";

$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND (e.cedula LIKE ? OR e.nombres LIKE ? OR e.apellidos LIKE ? OR c.nombre LIKE ?)";
    $st = "%$search%";
    $params = array_merge($params, [$st, $st, $st, $st]);
    $types .= "ssss";
}

if (!empty($estado) && $estado != 'todos') {
    $sql .= " AND i.estado = ?";
    $params[] = $estado;
    $types .= "s";
}

if (!empty($carrera_id)) {
    $sql .= " AND i.carrera_id = ?";
    $params[] = (int)$carrera_id;
    $types .= "i";
}

// 7. PAGINACIÓN Y EJECUCIÓN
$count_sql = "SELECT COUNT(*) as total FROM (" . $sql . ") as t";
$stmt_count = $conn->prepare($count_sql);
if (!empty($params)) { $stmt_count->bind_param($types, ...$params); }
$stmt_count->execute();
$total_inscripciones = $stmt_count->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_inscripciones / $limit);

$sql .= " ORDER BY i.fecha_registro DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
if (!empty($params)) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$inscripciones = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<style>
    .header-content { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
    .header-title h2 { font-size: 1.8rem; color: #333; margin:0; }
    .filter-card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 25px; }
    .filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; }
    .table-container { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
    .main-table { width: 100%; border-collapse: collapse; }
    .main-table th { background: #f8fafc; padding: 15px; text-align: left; border-bottom: 2px solid #edf2f7; color: #64748b; font-size: 0.9rem; }
    .main-table td { padding: 15px; border-bottom: 1px solid #edf2f7; vertical-align: middle; }
    
    /* Estados */
    .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; }
    .status-pendiente { background: #fef3c7; color: #92400e; }
    .status-aprobada { background: #dcfce7; color: #166534; }
    .status-rechazada { background: #fee2e2; color: #991b1b; }

    /* Botones Acciones */
    .acciones-flex { display: flex; gap: 8px; align-items: center; }
    .btn-action { width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; border-radius: 6px; text-decoration: none; transition: 0.2s; border: none; cursor: pointer; font-size: 0.85rem; }
    
    .btn-edit { background: #ebf4ff; color: #4361ee; }
    .btn-edit:hover { background: #4361ee; color: white; }
    
    .btn-status { background: #f1f5f9; color: #475569; }
    .btn-status:hover { background: #475569; color: white; }
    
    .btn-delete { background: #fee2e2; color: #ef4444; }
    .btn-delete:hover { background: #ef4444; color: white; transform: scale(1.1); }

    .btn-new { background: #4361ee; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; font-weight: 600; }
</style>

<div class="page-content" style="padding: 20px;">
    <div class="header-content">
        <div class="header-title">
            <h2><i class="fas fa-file-signature"></i> Inscripciones</h2>
            <p style="color: #666;">Total encontradas: <strong><?= $total_inscripciones ?></strong></p>
        </div>
        <a href="registrar.php" class="btn-new">
            <i class="fas fa-plus"></i> Nueva Inscripción
        </a>
    </div>

    <div class="filter-card">
        <form method="GET" class="filter-grid">
            <div>
                <label style="font-size:0.8rem; font-weight:600; color:#666;">Buscar</label>
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cédula o nombre..." style="width:100%; padding:8px; border:1px solid #ddd; border-radius:6px;">
            </div>
            <div>
                <label style="font-size:0.8rem; font-weight:600; color:#666;">Estado</label>
                <select name="estado" style="width:100%; padding:8px; border:1px solid #ddd; border-radius:6px;">
                    <option value="todos">Todos</option>
                    <option value="pendiente" <?= $estado == 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                    <option value="aprobada" <?= $estado == 'aprobada' ? 'selected' : '' ?>>Aprobada</option>
                    <option value="rechazada" <?= $estado == 'rechazada' ? 'selected' : '' ?>>Rechazada</option>
                </select>
            </div>
            <div>
                <label style="font-size:0.8rem; font-weight:600; color:#666;">Carrera</label>
                <select name="carrera_id" style="width:100%; padding:8px; border:1px solid #ddd; border-radius:6px;">
                    <option value="">Todas</option>
                    <?php foreach($carreras as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $carrera_id == $c['id'] ? 'selected' : '' ?>><?= $c['nombre'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display:flex; align-items:flex-end;">
                <button type="submit" style="background:#4361ee; color:white; border:none; padding:9px 15px; border-radius:6px; cursor:pointer; width:100%; font-weight:600;">Filtrar Resultados</button>
            </div>
        </form>
    </div>

    <div class="table-container">
        <table class="main-table">
            <thead>
                <tr>
                    <th>Estudiante</th>
                    <th>Carrera</th>
                    <th>Fecha Registro</th>
                    <th>Estado</th>
                    <th style="text-align: center;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($inscripciones)): ?>
                    <tr><td colspan="5" style="text-align:center; padding:40px; color:#999;">No se encontraron inscripciones con esos filtros.</td></tr>
                <?php else: ?>
                    <?php foreach($inscripciones as $i): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($i['estudiante_nombres'] . ' ' . $i['estudiante_apellidos']) ?></strong><br>
                            <small style="color:#666;"><?= $i['cedula'] ?></small>
                        </td>
                        <td>
                            <span style="font-weight:500;"><?= htmlspecialchars($i['carrera_nombre']) ?></span><br>
                            <small style="color:#999;"><?= $i['carrera_codigo'] ?></small>
                        </td>
                        <td><?= date('d/m/Y', strtotime($i['fecha_registro'])) ?></td>
                        <td>
                            <span class="status-badge status-<?= $i['estado'] ?>">
                                <?= ucfirst($i['estado']) ?>
                            </span>
                        </td>
                        <td class="acciones-flex">
                            <a href="editar.php?id=<?= $i['id'] ?>" class="btn-action btn-edit" title="Editar datos">
                                <i class="fas fa-edit"></i>
                            </a>
                            
                            <button onclick="cambiarEstado(<?= $i['id'] ?>)" class="btn-action btn-status" title="Cambiar Estado">
                                <i class="fas fa-sync-alt"></i>
                            </button>

                            <a href="eliminar.php?id=<?= $i['id'] ?>" 
                               class="btn-action btn-delete" 
                               title="Borrar inscripción"
                               onclick="return confirmarBaja(event, '<?= htmlspecialchars($i['estudiante_nombres']) ?>')">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if($total_pages > 1): ?>
    <div style="margin-top:25px; display:flex; gap:8px; justify-content:center;">
        <?php for($x=1; $x<=$total_pages; $x++): ?>
            <a href="?page=<?= $x ?>&search=<?= urlencode($search) ?>&estado=<?= $estado ?>&carrera_id=<?= $carrera_id ?>" 
               style="padding:8px 16px; border:1px solid #dee2e6; text-decoration:none; background: <?= $page==$x ? '#4361ee' : 'white' ?>; color: <?= $page==$x ? 'white' : '#495057' ?>; border-radius:6px; font-weight:600; transition:0.2s;">
               <?= $x ?>
            </a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<script>
// Función para el botón Eliminar
function confirmarBaja(event, nombre) {
    if (!confirm(`¿Estás seguro de que deseas eliminar la inscripción de ${nombre}? Esta acción liberará el cupo de la carrera.`)) {
        event.preventDefault();
        return false;
    }
    return true;
}

// Función para el botón Cambiar Estado
function cambiarEstado(id) {
    const nuevoEstado = prompt("Ingrese nuevo estado (pendiente, aprobada, rechazada):");
    if (nuevoEstado) {
        const estadoLimpio = nuevoEstado.toLowerCase().trim();
        if (['pendiente', 'aprobada', 'rechazada'].includes(estadoLimpio)) {
            window.location.href = `actualizar_estado.php?id=${id}&estado=${estadoLimpio}`;
        } else {
            alert("Estado no válido. Use: pendiente, aprobada o rechazada.");
        }
    }
}
</script>

<?php include '../includes/footer.php'; ?>