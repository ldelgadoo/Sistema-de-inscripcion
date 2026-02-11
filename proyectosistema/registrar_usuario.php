<?php
// Iniciar sesión
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Si ya está logueado, redirigir al dashboard
if (isset($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit();
}

// Conexión a la base de datos
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'sistema_inscripcion';

$conn = new mysqli($host, $user, $pass, $dbname);

$mensaje = '';
$error = '';

// Verificar si la base de datos existe
if ($conn->connect_error) {
    $error = '❌ Error de conexión a la base de datos: ' . $conn->connect_error . 
             '<br>Verifique que la base de datos "sistema_inscripcion" exista.';
} else {
    // Verificar si la tabla usuarios existe
    $table_check = $conn->query("SHOW TABLES LIKE 'usuarios'");
    
    if (!$table_check || $table_check->num_rows == 0) {
        $error = '❌ La tabla "usuarios" no existe en la base de datos.<br>' .
                 'Por favor, ejecute primero el instalador en <a href="install.php">install.php</a>';
    } else {
        // Procesar registro si la tabla existe
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $nombre = trim($_POST['nombre'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirmar_password = $_POST['confirmar_password'] ?? '';
            $telefono = trim($_POST['telefono'] ?? '');
            $institucion = trim($_POST['institucion'] ?? '');
            
            // Validaciones
            $errores = array();
            
            if (empty($nombre)) $errores[] = 'El nombre es obligatorio';
            if (empty($email)) $errores[] = 'El email es obligatorio';
            if (empty($password)) $errores[] = 'La contraseña es obligatoria';
            if (strlen($password) < 6) $errores[] = 'La contraseña debe tener al menos 6 caracteres';
            if ($password != $confirmar_password) $errores[] = 'Las contraseñas no coinciden';
            
            if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errores[] = 'El email no es válido';
            }
            
            // Verificar si email ya existe
            if (empty($errores)) {
                $check_sql = "SELECT id_usuario FROM usuarios WHERE email = ?";
                $check_stmt = $conn->prepare($check_sql);
                
                if ($check_stmt === false) {
                    $errores[] = 'Error en la consulta de verificación: ' . $conn->error;
                } else {
                    $check_stmt->bind_param("s", $email);
                    $check_stmt->execute();
                    $check_stmt->store_result();
                    
                    if ($check_stmt->num_rows > 0) {
                        $errores[] = 'El email ya está registrado';
                    }
                    $check_stmt->close();
                }
            }
            
            // Si no hay errores, registrar usuario
            if (empty($errores)) {
                // Por defecto, los usuarios registrados desde aquí son "empleado"
                $rol = 'empleado';
                
                $sql = "INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                
                if ($stmt === false) {
                    $error = '❌ Error en la consulta de inserción: ' . $conn->error;
                } else {
                    $stmt->bind_param("ssss", $nombre, $email, $password, $rol);
                    
                    if ($stmt->execute()) {
                        $mensaje = '✅ Usuario registrado exitosamente. Ahora puede iniciar sesión.';
                        
                        // Limpiar formulario
                        $_POST = array();
                    } else {
                        $error = '❌ Error al registrar usuario: ' . $conn->error;
                    }
                    
                    $stmt->close();
                }
            } else {
                $error = '❌ ' . implode('<br>❌ ', $errores);
            }
        }
    }
}

if ($conn) {
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Nuevo Usuario - Sistema de Inscripción</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .register-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 500px;
            overflow: hidden;
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .register-header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .register-header h1 {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .register-header p {
            opacity: 0.9;
            font-size: 1rem;
        }
        
        .register-body {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 600;
            font-size: 14px;
        }
        
        .form-group label.required::after {
            content: " *";
            color: #e74c3c;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
            outline: none;
        }
        
        .btn-register {
            width: 100%;
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            color: white;
            border: none;
            padding: 15px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.3s;
            margin-top: 10px;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
        }
        
        .btn-back {
            width: 100%;
            background: #95a5a6;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
            text-decoration: none;
            display: block;
            text-align: center;
        }
        
        .btn-back:hover {
            background: #7f8c8d;
        }
        
        .message {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
        }
        
        .message.info {
            background: #d1ecf1;
            color: #0c5460;
            border-color: #bee5eb;
        }
        
        .message.warning {
            background: #fff3cd;
            color: #856404;
            border-color: #ffeaa7;
        }
        
        .form-row {
            display: flex;
            gap: 15px;
        }
        
        .form-row .form-group {
            flex: 1;
        }
        
        .password-strength {
            height: 5px;
            background: #ecf0f1;
            border-radius: 3px;
            margin-top: 5px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0%;
            transition: width 0.3s, background-color 0.3s;
        }
        
        .login-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }
        
        .login-link a {
            color: #3498db;
            text-decoration: none;
            font-weight: 600;
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
        
        .logo {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }
        
        .terms {
            margin-top: 20px;
            font-size: 14px;
            color: #7f8c8d;
        }
        
        .terms input {
            margin-right: 8px;
        }
        
        .install-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .install-link a {
            display: inline-block;
            background: #f39c12;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            margin: 10px;
        }
        
        .install-link a:hover {
            background: #d35400;
        }
        
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .register-container {
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <div class="logo">📝</div>
            <h1>Registro de Nuevo Usuario</h1>
            <p>Sistema de Gestión de Inscripciones Universitarias</p>
        </div>
        
        <div class="register-body">
            <?php if ($error): ?>
                <div class="message error">
                    <span style="font-size: 1.2rem; margin-right: 10px;">❌</span>
                    <?php echo $error; ?>
                    
                    <?php if (strpos($error, 'no existe') !== false): ?>
                        <div class="install-link">
                            <p>¿Es la primera vez que usa el sistema?</p>
                            <a href="install.php">🚀 Ejecutar Instalador</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($mensaje): ?>
                <div class="message success">
                    <span style="font-size: 1.2rem; margin-right: 10px;">✅</span>
                    <?php echo $mensaje; ?>
                    <div style="margin-top: 15px;">
                        <a href="login.php" class="btn-back" style="display: inline-block; width: auto; padding: 10px 20px;">
                            🔐 Iniciar Sesión
                        </a>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (!$mensaje && !(strpos($error ?? '', 'no existe') !== false)): ?>
            <div class="message info">
                <strong>ℹ️ Información:</strong> Complete el formulario para crear una cuenta de usuario.
                Por defecto, los nuevos usuarios tienen rol de "empleado".
            </div>
            
            <form method="POST" action="" id="registerForm">
                <div class="form-group">
                    <label for="nombre" class="required">Nombre Completo</label>
                    <input type="text" id="nombre" name="nombre" class="form-control" 
                           placeholder="Ej: Juan Pérez García"
                           value="<?php echo htmlspecialchars($_POST['nombre'] ?? ''); ?>" 
                           required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="email" class="required">Correo Electrónico</label>
                        <input type="email" id="email" name="email" class="form-control" 
                               placeholder="ejemplo@email.com"
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="telefono">Teléfono</label>
                        <input type="tel" id="telefono" name="telefono" class="form-control" 
                               placeholder="Ej: 999888777"
                               value="<?php echo htmlspecialchars($_POST['telefono'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="institucion">Institución</label>
                    <input type="text" id="institucion" name="institucion" class="form-control" 
                           placeholder="Ej: Universidad Nacional"
                           value="<?php echo htmlspecialchars($_POST['institucion'] ?? ''); ?>">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="password" class="required">Contraseña</label>
                        <input type="password" id="password" name="password" class="form-control" 
                               placeholder="Mínimo 6 caracteres"
                               required minlength="6">
                        <div class="password-strength">
                            <div class="password-strength-bar" id="passwordStrengthBar"></div>
                        </div>
                        <small style="color: #7f8c8d; display: block; margin-top: 5px;">
                            La contraseña debe tener al menos 6 caracteres
                        </small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirmar_password" class="required">Confirmar Contraseña</label>
                        <input type="password" id="confirmar_password" name="confirmar_password" 
                               class="form-control" 
                               placeholder="Repita la contraseña"
                               required minlength="6">
                        <small style="color: #7f8c8d; display: block; margin-top: 5px;">
                            Ambas contraseñas deben coincidir
                        </small>
                    </div>
                </div>
                
                <div class="terms">
                    <label>
                        <input type="checkbox" id="accept_terms" name="accept_terms" required>
                        Acepto los <a href="#" onclick="mostrarTerminos()">términos y condiciones</a> 
                        y la <a href="#" onclick="mostrarPrivacidad()">política de privacidad</a>
                    </label>
                </div>
                
                <button type="submit" class="btn-register">
                    📝 Registrar Cuenta
                </button>
                
                <a href="login.php" class="btn-back">
                    🔙 Volver al Inicio de Sesión
                </a>
            </form>
            
            <div class="login-link">
                <p>¿Ya tienes una cuenta? <a href="login.php">Inicia sesión aquí</a></p>
            </div>
            
            <!-- Credenciales de prueba -->
            <div class="message warning" style="margin-top: 20px;">
                <strong>📋 Credenciales de Prueba:</strong>
                <div style="margin-top: 10px; font-size: 14px;">
                    <div><strong>Administrador:</strong> admin@institucion.edu / admin123</div>
                    <div><strong>Empleado:</strong> empleado@institucion.edu / empleado123</div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
    // Validar fortaleza de contraseña
    document.getElementById('password').addEventListener('input', function() {
        const password = this.value;
        const strengthBar = document.getElementById('passwordStrengthBar');
        let strength = 0;
        
        // Longitud
        if (password.length >= 6) strength += 25;
        if (password.length >= 8) strength += 25;
        
        // Caracteres especiales
        if (/[A-Z]/.test(password)) strength += 25;
        if (/[0-9]/.test(password)) strength += 25;
        
        // Actualizar barra
        strengthBar.style.width = strength + '%';
        
        // Cambiar color según fortaleza
        if (strength < 50) {
            strengthBar.style.backgroundColor = '#e74c3c'; // Rojo
        } else if (strength < 75) {
            strengthBar.style.backgroundColor = '#f39c12'; // Naranja
        } else {
            strengthBar.style.backgroundColor = '#2ecc71'; // Verde
        }
    });
    
    // Validar que las contraseñas coincidan
    document.getElementById('confirmar_password').addEventListener('input', function() {
        const password = document.getElementById('password').value;
        const confirmPassword = this.value;
        
        if (password !== confirmPassword) {
            this.style.borderColor = '#e74c3c';
            this.style.boxShadow = '0 0 0 3px rgba(231, 76, 60, 0.1)';
        } else {
            this.style.borderColor = '#2ecc71';
            this.style.boxShadow = '0 0 0 3px rgba(46, 204, 113, 0.1)';
        }
    });
    
    // Validar email
    document.getElementById('email').addEventListener('blur', function() {
        const email = this.value;
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        if (email && !emailRegex.test(email)) {
            this.style.borderColor = '#e74c3c';
            this.style.boxShadow = '0 0 0 3px rgba(231, 76, 60, 0.1)';
        } else if (email) {
            this.style.borderColor = '#2ecc71';
            this.style.boxShadow = '0 0 0 3px rgba(46, 204, 113, 0.1)';
        }
    });
    
    // Validar formulario antes de enviar
    document.getElementById('registerForm').addEventListener('submit', function(e) {
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirmar_password').value;
        const terms = document.getElementById('accept_terms').checked;
        
        if (password !== confirmPassword) {
            e.preventDefault();
            alert('❌ Las contraseñas no coinciden. Por favor, verifique.');
            return false;
        }
        
        if (!terms) {
            e.preventDefault();
            alert('❌ Debe aceptar los términos y condiciones para continuar.');
            return false;
        }
        
        if (password.length < 6) {
            e.preventDefault();
            alert('❌ La contraseña debe tener al menos 6 caracteres.');
            return false;
        }
        
        // Si todo está bien, mostrar mensaje de confirmación
        if (!confirm('¿Está seguro de que desea registrar esta cuenta?\n\nUna vez registrado, podrá iniciar sesión con sus credenciales.')) {
            e.preventDefault();
            return false;
        }
    });
    
    // Funciones para mostrar términos (simuladas)
    function mostrarTerminos() {
        alert('📜 TÉRMINOS Y CONDICIONES\n\n' +
              '1. Uso del Sistema: El sistema está destinado exclusivamente para la gestión de inscripciones universitarias.\n' +
              '2. Responsabilidad: El usuario es responsable de la veracidad de la información proporcionada.\n' +
              '3. Confidencialidad: La información de estudiantes es confidencial y protegida.\n' +
              '4. Uso Adecuado: Prohibido el uso malintencionado o fraudulento del sistema.\n' +
              '5. Modificaciones: La institución puede modificar los términos en cualquier momento.');
        return false;
    }
    
    function mostrarPrivacidad() {
        alert('🔒 POLÍTICA DE PRIVACIDAD\n\n' +
              '1. Datos Personales: Solo recolectamos datos necesarios para el proceso de inscripción.\n' +
              '2. Protección: Implementamos medidas de seguridad para proteger sus datos.\n' +
              '3. Uso de Datos: Los datos se utilizan exclusivamente para fines académicos.\n' +
              '4. Compartir Datos: No compartimos datos con terceros sin consentimiento.\n' +
              '5. Derechos: Usted puede solicitar acceso, rectificación o eliminación de sus datos.');
        return false;
    }
    
    // Auto-generar email institucional si está vacío
    document.getElementById('nombre').addEventListener('blur', function() {
        const emailField = document.getElementById('email');
        const nombre = this.value.toLowerCase();
        
        if (!emailField.value && nombre) {
            const partes = nombre.split(' ');
            if (partes.length >= 2) {
                const primerNombre = partes[0].replace(/[^a-z]/g, '');
                const primerApellido = partes[partes.length - 1].replace(/[^a-z]/g, '');
                if (primerNombre && primerApellido) {
                    const emailSugerido = primerNombre + '.' + primerApellido + '@institucion.edu';
                    emailField.value = emailSugerido;
                    
                    // Validar el email generado
                    emailField.dispatchEvent(new Event('blur'));
                }
            }
        }
    });
    </script>
</body>
</html>