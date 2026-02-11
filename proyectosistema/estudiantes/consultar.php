<?php
// Solo incluimos auth para validar el login antes de mostrar nada
require_once '../includes/auth.php';
requireLogin();

// El Header ya conecta a la BD y define $conn
include '../includes/header.php'; 

// Captura de filtros
$search = $_GET['search'] ?? '';
$estado = $_GET['estado'] ?? '';

// Construir filtros para la tabla
$where = "1=1";
if (!empty($search)) {
    $term = "%$search%";
    $where .= " AND (e.cedula LIKE '$term' OR e.nombres LIKE '$term' OR e.apellidos LIKE '$term')";
}
if (!empty($estado) && $estado != 'todos') {
    $where .= " AND i.estado = '$estado'";
}

// Consulta de inscripciones
$sql = "SELECT i.*, e.cedula, e.nombres, e.apellidos, c.nombre as carrera_nombre 
        FROM inscripciones i 
        JOIN estudiantes e ON i.estudiante_id = e.id 
        JOIN carreras c ON i.carrera_id = c.id 
        WHERE $where 
        ORDER BY i.fecha_registro DESC";

$res = $conn->query($sql);
?>

<div class="dashboard-container" style="padding: 20px;">
    <div style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
        <h2 style="margin-bottom: 20px;"><i class="fas fa-list"></i> Lista de Inscripciones</h2>

        <form method="GET" style="display: flex; gap: 10px; margin-bottom: 25px;">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Buscar estudiante..." style="flex:1; padding:10px; border:1px solid #ddd; border-radius:8px;">
            <select name="estado" style="padding:10px; border:1px solid #ddd; border-radius:8px;">
                <option value="todos">Todos los estados</option>
                <option value="pendiente" <?= $estado == 'pendiente' ? 'selected' : '' ?>>Pendientes</option>
                <option value="aprobada" <?= $estado == 'aprobada' ? 'selected' : '' ?>>Aprobadas</option>
            </select>
            <button type="submit" style="background: var(--primary); color:white; border:none; padding:10px 20px; border-radius:8px; cursor:pointer;">Filtrar</button>
        </form>

        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="text-align: left; background: #f8f9fa;">
                    <th style="padding: 12px;">Estudiante</th>
                    <th>Carrera</th>
                    <th>Estado</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $res->fetch_assoc()): ?>
                <tr style="border-bottom: 1px solid #eee;">
                    <td style="padding: 12px;">
                        <strong><?= $row['nombres'] . ' ' . $row['apellidos'] ?></strong><br>
                        <small><?= $row['cedula'] ?></small>
                    </td>
                    <td><?= $row['carrera_nombre'] ?></td>
                    <td>
                        <span style="padding: 4px 10px; border-radius: 15px; font-size: 0.8em; font-weight: bold; 
                              background: <?= $row['estado'] == 'aprobada' ? '#dcfce7' : '#fef3c7' ?>; 
                              color: <?= $row['estado'] == 'aprobada' ? '#166534' : '#92400e' ?>;">
                            <?= ucfirst($row['estado']) ?>
                        </span>
                    </td>
                    <td>
                        <button onclick="abrirModal(<?= $row['id'] ?>, '<?= $row['estado'] ?>')" style="background:none; border:none; color:var(--primary); cursor:pointer;">
                            <i class="fas fa-sync"></i> Estado
                        </button>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>