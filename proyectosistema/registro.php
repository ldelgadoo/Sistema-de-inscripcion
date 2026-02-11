<?php
session_start();
require_once 'config/database.php';

$errores = [];
$exito = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = conectarDB();
    
    // Limpiar espacios en blanco de los inputs
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $rol = $_POST['rol'] ?? 'usuario';

    // 1. Validar que no haya campos vacíos (CORREGIDO)
    if (empty($nombre) || empty($email) || empty($password)) {
        $errores[] = "Todos los campos son obligatorios.";
    } 
    // Opcional: Validar formato de email
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores[] = "El formato de correo electrónico no es válido.";
    }

    if (empty($errores)) {
        // 2. Verificar si el email ya existe para evitar duplicados
        $stmt_check = $conn->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        if ($stmt_check->get_result()->num_rows > 0) {
            $errores[] = "Este correo electrónico ya está registrado.";
        }
        $stmt_check->close();

        if (empty($errores)) {
            // 3. Cifrar contraseña y guardar
            $passwordHash = password_hash($password, PASSWORD_BCRYPT);

            $sql = "INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);

            if ($stmt === false) {
                die("Error en SQL: " . $conn->error);
            }

            $stmt->bind_param("ssss", $nombre, $email, $passwordHash, $rol);

            if ($stmt->execute()) {
                $exito = true;
            } else {
                $errores[] = "Error al guardar el registro: " . $stmt->error;
            }
            $stmt->close();
        }
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Sistema Académico</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .card { background: white; padding: 40px; border-radius: 20px; box-shadow: 0 15px 35px rgba(0,0,0,0.2); width: 100%; max-width: 400px; margin: 20px; }
        h2 { text-align: center; color: #2d3748; margin-bottom: 25px; }
        .form-group { margin-bottom: 20px; }
        input, select { width: 100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 10px; box-sizing: border-box; font-size: 16px; transition: 0.3s; }
        input:focus { border-color: #667eea; outline: none; }
        .btn { width: 100%; padding: 14px; background: #667eea; color: white; border: none; border-radius: 10px; cursor: pointer; font-weight: bold; font-size: 16px; }
        .btn:hover { background: #764ba2; }
        .alert { padding: 12px; border-radius: 10px; margin-bottom: 20px; text-align: center; font-size: 14px; }
        .error { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
        .success { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
        a { text-decoration: none; }
    </style>
</head>
<body>
    <div class="card">
        <h2><i class="fas fa-user-plus"></i> Registro</h2>
        
        <?php if ($exito): ?>
            <div class="alert success">¡Cuenta creada con éxito! <br> <a href="login.php" style="color: #15803d; font-weight: bold;">Iniciar Sesión</a></div>
        <?php endif; ?>

        <?php if (!empty($errores)): ?>
            <div class="alert error">
                <?php foreach($errores as $e) echo "• " . htmlspecialchars($e) . "<br>"; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <input type="text" name="nombre" placeholder="Nombre Completo" value="<?php echo isset($nombre) ? htmlspecialchars($nombre) : ''; ?>" required>
            </div>
            <div class="form-group">
                <input type="email" name="email" placeholder="Correo Electrónico" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required>
            </div>
            <div class="form-group">
                <input type="password" name="password" placeholder="Contraseña segura" required>
            </div>
            <div class="form-group">
                <label style="font-size: 12px; color: #718096; font-weight: bold; margin-left: 5px;">ROL DEL USUARIO</label>
                <select name="rol">
                    <option value="usuario">Secretaría / Usuario</option>
                    <option value="admin">Administrador</option>
                </select>
            </div>
            <button type="submit" class="btn">Crear Cuenta</button>
        </form>
        <p style="text-align: center; margin-top: 20px; font-size: 14px;">
            <a href="login.php" style="color: #667eea;">Volver al panel de acceso</a>
        </p>
    </div>
</body>
</html>