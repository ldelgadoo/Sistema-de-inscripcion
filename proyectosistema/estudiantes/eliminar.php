<?php
require_once '../includes/auth.php';
requireLogin();

// Solo permitir DELETE via AJAX
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE' || 
    empty($_SERVER['HTTP_X_REQUESTED_WITH']) || 
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
    
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

// Obtener ID desde la URL
$url_parts = parse_url($_SERVER['REQUEST_URI']);
parse_str($url_parts['query'] ?? '', $query_params);
$id = $query_params['id'] ?? 0;

if (empty($id) || !is_numeric($id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID inválido']);
    exit();
}

$conn = conectarDB();
$usuario_id = $_SESSION['usuario_id'];

// Verificar si el estudiante existe
$sql = "SELECT * FROM estudiantes WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Estudiante no encontrado']);
    exit();
}

$estudiante = $result->fetch_assoc();

// Obtener datos para auditoría
$datos_anteriores = json_encode($estudiante);

// Verificar si tiene inscripciones activas
$sql_inscripciones = "SELECT COUNT(*) as total FROM inscripciones WHERE estudiante_id = ?";
$stmt2 = $conn->prepare($sql_inscripciones);
$stmt2->bind_param("i", $id);
$stmt2->execute();
$result2 = $stmt2->get_result();
$inscripciones = $result2->fetch_assoc()['total'];
$stmt2->close();

// Eliminar estudiante (con CASCADE eliminará inscripciones)
$sql_delete = "DELETE FROM estudiantes WHERE id = ?";
$stmt3 = $conn->prepare($sql_delete);
$stmt3->bind_param("i", $id);

if ($stmt3->execute()) {
    // Registrar en auditoría
    registrarAuditoria('estudiantes', 'DELETE', $id, $datos_anteriores, null);
    
    $response = [
        'success' => true,
        'message' => 'Estudiante eliminado exitosamente',
        'inscripciones_eliminadas' => $inscripciones
    ];
} else {
    $response = [
        'success' => false,
        'message' => 'Error al eliminar el estudiante: ' . $conn->error
    ];
}

$stmt3->close();
$conn->close();

header('Content-Type: application/json');
echo json_encode($response);
?>