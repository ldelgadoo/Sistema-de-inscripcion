<?php
// 1. Cargamos el header PRIMERO. 
// Como tu header ya tiene session_start() y conectarDB(), aprovechamos eso.
require_once '../includes/auth.php';
requireLogin();

// El header ya define $conn, así que solo lo usamos.
include '../includes/header.php'; 

// 2. Captura de Filtros
$search = $_GET['search'] ?? '';
$estado = $_GET['estado'] ?? '';
$page = (int)($_GET['page'] ?? 1);
$limit = 15;
$offset = ($page - 1) * $limit;

// 3. Lógica de búsqueda (Usando la conexión $conn que creó el header)
$where_clauses = ["1=1"];
$params = [];
$types = "";

if (!empty($search)) {
    $where_clauses[] = "(e.cedula LIKE ? OR e.nombres LIKE ? OR e.apellidos LIKE ?)";
    $term = "%$search%";
    array_push($params, $term, $term, $term);
    $types .= "sss";
}

if (!empty($estado) && $estado != 'todos') {
    $where_clauses[] = "i.estado = ?";
    $params[] = $estado;
    $types .= "s";
}

$where_sql = implode(" AND ", $where_clauses);

// 4. Consulta de datos
$sql = "SELECT i.*, e.cedula, e.nombres, e.apellidos, c.nombre as carrera_nombre 
        FROM inscripciones i 
        JOIN estudiantes e ON i.estudiante_id = e.id 
        JOIN carreras c ON i.carrera_id = c.id 
        WHERE $where_sql 
        ORDER BY i.fecha_registro DESC LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
$final_params = array_merge($params, [$limit, $offset]);
$stmt->bind_param($types . "ii", ...$final_params);
$stmt->execute();
$inscripciones = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div class="dashboard-container" style="padding: 20px;">
    <div style="background: white; padding: 25px; border-radius: 12px; box-shadow: var(--box-shadow);">
        <h2 style="margin-bottom: 20px;"><i class="fas fa-search"></i> Listado de Inscripciones</h2>
        
        <form method="GET" style="display: flex; gap: 15px; margin-bottom: 30px; flex-wrap: wrap;">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cédula o nombre..." style="flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 8px;">
            <select name="estado" style="padding: 10px; border: 1px solid #ddd; border-radius: 8px;">
                <option value="todos">Todos los estados</option>
                <option value="pendiente" <?= $estado == 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                <option value="aprobada" <?= $estado == 'aprobada' ? 'selected' : '' ?>>Aprobada</option>
            </select>
            <button type="submit" style="background: var(--primary); color: white; border: none; padding: 10px 25px; border-radius: 8px; cursor: pointer;">Filtrar</button>
        </form>

        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="text-align: left; border-bottom: 2px solid #eee;">
                    <th style="padding: 15px;">Estudiante</th>
                    <th>Carrera</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($inscripciones)): ?>
                    <tr><td colspan="4" style="padding: 20px; text-align: center;">No hay registros.</td></tr>
                <?php else: ?>
                    <?php foreach($inscripciones as $i): ?>
                    <tr style="border-bottom: 1px solid #eee;">
                        <td style="padding: 15px;">
                            <strong><?= htmlspecialchars($i['nombres'] . ' ' . $i['apellidos']) ?></strong><br>
                            <small style="color: #666;"><?= htmlspecialchars($i['cedula']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($i['carrera_nombre']) ?></td>
                        <td>
                            <span class="status-badge status-<?= $i['estado'] ?>" style="padding: 5px 12px; border-radius: 20px; font-size: 0.85em; font-weight: bold; background: <?= $i['estado'] == 'aprobada' ? '#dcfce7' : '#fef3c7' ?>; color: <?= $i['estado'] == 'aprobada' ? '#166534' : '#92400e' ?>;">
                                <?= ucfirst($i['estado']) ?>
                            </span>
                        </td>
                        <td>
                            <button onclick="abrirModal(<?= $i['id'] ?>, '<?= $i['estado'] ?>')" style="background: none; border: none; cursor: pointer; color: var(--primary); font-weight: 600;">
                                <i class="fas fa-sync-alt"></i> Estado
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="modalEstado" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:2000; align-items:center; justify-content:center;">
    <div style="background:white; padding:30px; border-radius:12px; width:400px; box-shadow: 0 10px 25px rgba(0,0,0,0.2);">
        <h3 style="margin-bottom: 15px;">Actualizar Estado</h3>
        <form action="actualizar_estado.php" method="POST">
            <input type="hidden" name="id" id="modal_id">
            <label>Seleccione el nuevo estado:</label>
            <select name="nuevo_estado" id="modal_select" style="width:100%; padding:10px; margin:15px 0; border: 1px solid #ccc; border-radius: 8px;">
                <option value="pendiente">Pendiente</option>
                <option value="aprobada">Aprobada</option>
                <option value="rechazada">Rechazada</option>
            </select>
            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" onclick="cerrarModal()" style="padding:10px 15px; border: none; border-radius: 8px; cursor: pointer;">Cancelar</button>
                <button type="submit" style="background:var(--primary); color:white; border:none; padding:10px 25px; border-radius:8px; cursor: pointer; font-weight: 600;">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
    function abrirModal(id, est) {
        document.getElementById('modal_id').value = id;
        document.getElementById('modal_select').value = est;
        document.getElementById('modalEstado').style.display = 'flex';
    }
    function cerrarModal() {
        document.getElementById('modalEstado').style.display = 'none';
    }
    window.onclick = function(event) {
        if (event.target == document.getElementById('modalEstado')) cerrarModal();
    }
</script>

<?php include '../includes/footer.php'; ?>