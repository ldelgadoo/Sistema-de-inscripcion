<?php
// 1. SEGURIDAD: Validar sesión y rol de administrador
require_once '../includes/auth.php';
requireAdmin(); 

// 2. CONFIGURACIÓN Y CABECERA
// Definimos el título antes para el header
$page_title = "Gestión de Usuarios";
include '../includes/header.php'; 

// 3. MANEJAR BÚSQUEDA Y FILTROS
$search = $_GET['search'] ?? '';
$rol = $_GET['rol'] ?? '';
$estado = $_GET['estado'] ?? 'activo';

// 4. CONSULTA (Usando $conn que viene del header)
$sql = "SELECT * FROM usuarios WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND (nombre LIKE ? OR email LIKE ? OR telefono LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
    $types .= "sss";
}

if (!empty($rol) && $rol != 'todos') {
    $sql .= " AND rol = ?";
    $params[] = $rol;
    $types .= "s";
}

if (!empty($estado) && $estado != 'todos') {
    $sql .= " AND estado = ?";
    $params[] = $estado;
    $types .= "s";
}

$sql .= " ORDER BY fecha_creacion DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$usuarios = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// 5. ESTADÍSTICAS RÁPIDAS
$total_users = count($usuarios);
$activos = count(array_filter($usuarios, fn($u) => $u['estado'] == 'activo'));
$admins = count(array_filter($usuarios, fn($u) => $u['rol'] == 'admin'));
?>

<style>
    /* Estilos para las tarjetas de usuario */
    .user-card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: 2px solid transparent; transition: 0.3s; }
    .user-card:hover { border-color: #4361ee; transform: translateY(-5px); }
    .user-header { display: flex; align-items: center; gap: 20px; margin-bottom: 20px; }
    .user-avatar { width: 60px; height: 60px; border-radius: 15px; background: linear-gradient(135deg, #4361ee, #3f37c9); display: flex; align-items: center; justify-content: center; font-size: 1.5em; color: white; font-weight: bold; }
    .user-info { flex: 1; }
    .user-name { font-size: 1.2em; font-weight: 700; color: #333; margin: 0; }
    .user-email { color: #666; font-size: 0.9em; display: flex; align-items: center; gap: 5px; }
    
    /* Badges */
    .badge { padding: 5px 12px; border-radius: 20px; font-size: 0.8em; font-weight: 600; }
    .badge-admin { background: #fee2e2; color: #991b1b; }
    .badge-secretaria { background: #e0f2fe; color: #075985; }
    .badge-coordinador { background: #f3e8ff; color: #6b21a8; }
    .badge-activo { background: #dcfce7; color: #166534; }
    .badge-inactivo { background: #f1f5f9; color: #475569; }

    .user-details { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; padding: 15px 0; border-top: 1px solid #eee; border-bottom: 1px solid #eee; margin-bottom: 15px; }
    .detail-label { display: block; font-size: 0.75em; color: #888; text-transform: uppercase; }
    .detail-value { font-weight: 600; color: #444; font-size: 0.9em; }

    .btn-action { padding: 8px 15px; border-radius: 6px; text-decoration: none; font-size: 0.85em; font-weight: 600; display: inline-flex; align-items: center; gap: 5px; transition: 0.2s; border: 1px solid #ddd; background: white; color: #444; }
    .btn-edit { background: #4361ee; color: white; border: none; }
    .btn-status { color: #f59e0b; border-color: #f59e0b; }
    .btn-reset { color: #06b6d4; border-color: #06b6d4; }
</style>

<div class="container-fluid" style="padding: 20px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="m-0"><i class="fas fa-users-cog"></i> Usuarios</h2>
            <p class="text-muted m-0">Administración de acceso al sistema</p>
        </div>
        <a href="registrar.php" class="btn btn-primary" style="background:#4361ee; border:none; padding:10px 20px; border-radius:8px;">
            <i class="fas fa-user-plus"></i> Nuevo Usuario
        </a>
    </div>

    <div class="row mb-4">
        <div class="col-md-3">
            <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 4px rgba(0,0,0,0.05);">
                <span style="color:#888; font-size:0.9em;">Total</span>
                <h3 class="m-0"><?= $total_users ?></h3>
            </div>
        </div>
        <div class="col-md-3">
            <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 4px rgba(0,0,0,0.05);">
                <span style="color:#27ae60; font-size:0.9em;">Activos</span>
                <h3 class="m-0"><?= $activos ?></h3>
            </div>
        </div>
        <div class="col-md-3">
            <div style="background:white; padding:20px; border-radius:12px; box-shadow:0 2px 4px rgba(0,0,0,0.05);">
                <span style="color:#c0392b; font-size:0.9em;">Admins</span>
                <h3 class="m-0"><?= $admins ?></h3>
            </div>
        </div>
    </div>

    <div style="background:white; padding:20px; border-radius:12px; margin-bottom:30px;">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label small">Buscar</label>
                <input type="text" name="search" class="form-control" placeholder="Nombre, email..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small">Rol</label>
                <select name="rol" class="form-select">
                    <option value="todos">Todos los roles</option>
                    <option value="admin" <?= $rol == 'admin' ? 'selected' : '' ?>>Administrador</option>
                    <option value="secretaria" <?= $rol == 'secretaria' ? 'selected' : '' ?>>Secretaría</option>
                    <option value="coordinador" <?= $rol == 'coordinador' ? 'selected' : '' ?>>Coordinador</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Estado</label>
                <select name="estado" class="form-select">
                    <option value="todos">Todos</option>
                    <option value="activo" <?= $estado == 'activo' ? 'selected' : '' ?>>Activo</option>
                    <option value="inactivo" <?= $estado == 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-dark w-100">Filtrar</button>
            </div>
        </form>
    </div>

    <div class="row">
        <?php if (empty($usuarios)): ?>
            <div class="col-12 text-center p-5">
                <i class="fas fa-user-slash fa-3x text-light mb-3"></i>
                <p class="text-muted">No se encontraron usuarios con esos filtros.</p>
            </div>
        <?php else: ?>
            <?php foreach ($usuarios as $u): 
                $iniciales = strtoupper(substr($u['nombre'], 0, 2));
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="user-card">
                    <div class="user-header">
                        <div class="user-avatar"><?= $iniciales ?></div>
                        <div class="user-info">
                            <h4 class="user-name"><?= htmlspecialchars($u['nombre']) ?></h4>
                            <div class="user-email"><i class="fas fa-envelope"></i> <?= htmlspecialchars($u['email']) ?></div>
                        </div>
                    </div>

                    <div class="mb-3 d-flex gap-2">
                        <span class="badge badge-<?= $u['rol'] ?>"><?= ucfirst($u['rol']) ?></span>
                        <span class="badge badge-<?= $u['estado'] ?>"><?= ucfirst($u['estado']) ?></span>
                    </div>

                    <div class="user-details">
                        <div>
                            <span class="detail-label">Teléfono</span>
                            <span class="detail-value"><?= $u['telefono'] ?: 'N/A' ?></span>
                        </div>
                        <div>
                            <span class="detail-label">Último Acceso</span>
                            <span class="detail-value"><?= $u['ultimo_acceso'] ? date('d/m/y H:i', strtotime($u['ultimo_acceso'])) : 'Nunca' ?></span>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <a href="editar.php?id=<?= $u['id'] ?>" class="btn-action btn-edit">
                            <i class="fas fa-edit"></i> Editar
                        </a>
                        
                        <?php if ($u['id'] != $_SESSION['usuario_id']): ?>
                            <a href="cambiar_estado.php?id=<?= $u['id'] ?>&estado=<?= $u['estado'] == 'activo' ? 'inactivo' : 'activo' ?>" 
                               class="btn-action btn-status" onclick="return confirm('¿Cambiar estado?')">
                                <i class="fas fa-power-off"></i>
                            </a>
                            <button onclick="resetPassword(<?= $u['id'] ?>, '<?= addslashes($u['nombre']) ?>')" class="btn-action btn-reset">
                                <i class="fas fa-key"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
function resetPassword(id, nombre) {
    if (confirm(`¿Resetear clave de "${nombre}"?\nLa nueva será: Sistema123*`)) {
        window.location.href = `reset_password.php?id=${id}`;
    }
}
</script>

<?php include '../includes/footer.php'; ?>