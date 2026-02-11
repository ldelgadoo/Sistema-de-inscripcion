<?php
session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración del Sistema</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .setup-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 800px;
            overflow: hidden;
        }
        
        .setup-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }
        
        .setup-header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        .setup-header p {
            opacity: 0.9;
            font-size: 1.1em;
        }
        
        .setup-body {
            padding: 40px;
        }
        
        .setup-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
            position: relative;
        }
        
        .setup-steps:before {
            content: '';
            position: absolute;
            top: 20px;
            left: 10%;
            right: 10%;
            height: 3px;
            background: #e9ecef;
            z-index: 1;
        }
        
        .step {
            text-align: center;
            position: relative;
            z-index: 2;
            flex: 1;
        }
        
        .step-circle {
            width: 40px;
            height: 40px;
            background: #e9ecef;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-weight: bold;
            color: #6c757d;
        }
        
        .step.active .step-circle {
            background: #667eea;
            color: white;
        }
        
        .step.completed .step-circle {
            background: #28a745;
            color: white;
        }
        
        .step-label {
            font-size: 0.9em;
            color: #6c757d;
            font-weight: 500;
        }
        
        .setup-content {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #495057;
            font-weight: 600;
        }
        
        .form-control {
            width: 100%;
            padding: 15px;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            outline: none;
        }
        
        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 14px rgba(102, 126, 234, 0.4);
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
        }
        
        .btn-block {
            width: 100%;
            justify-content: center;
        }
        
        .alert {
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 5px solid #28a745;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border-left: 5px solid #dc3545;
        }
        
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border-left: 5px solid #17a2b8;
        }
        
        .progress-bar {
            height: 10px;
            background: #e9ecef;
            border-radius: 5px;
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .progress {
            height: 100%;
            background: linear-gradient(90deg, #667eea, #764ba2);
            border-radius: 5px;
            transition: width 0.5s ease;
        }
        
        .setup-footer {
            text-align: center;
            color: #6c757d;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #dee2e6;
        }
        
        .code-block {
            background: #2d3748;
            color: #e2e8f0;
            padding: 20px;
            border-radius: 10px;
            font-family: 'Courier New', monospace;
            font-size: 14px;
            overflow-x: auto;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <div class="setup-header">
            <h1>🎓 Configuración del Sistema</h1>
            <p>Sistema de Gestión de Inscripciones Universitarias</p>
        </div>
        
        <div class="setup-body">
            <?php
            require_once 'config/database.php';
            
            $step = $_GET['step'] ?? 1;
            $error = '';
            $success = '';
            
            // Procesar configuración de base de datos
            if ($_SERVER['REQUEST_METHOD'] == 'POST' && $step == 1) {
                $host = $_POST['host'] ?? 'localhost';
                $usuario = $_POST['usuario'] ?? 'root';
                $password = $_POST['password'] ?? '';
                $database = $_POST['database'] ?? 'sistema_inscripciones';
                
                // Probar conexión
                $conn = @new mysqli($host, $usuario, $password);
                
                if ($conn->connect_error) {
                    $error = "Error de conexión: " . $conn->connect_error;
                } else {
                    // Crear base de datos si no existe
                    if (!$conn->select_db($database)) {
                        $sql = "CREATE DATABASE IF NOT EXISTS $database 
                                CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
                        if ($conn->query($sql)) {
                            $success = "Base de datos creada exitosamente";
                            $step = 2;
                        } else {
                            $error = "Error al crear base de datos: " . $conn->error;
                        }
                    } else {
                        $success = "Base de datos ya existe";
                        $step = 2;
                    }
                    $conn->close();
                }
            }
            
            // Procesar instalación de tablas
            if ($_SERVER['REQUEST_METHOD'] == 'POST' && $step == 2) {
                $conn = conectarDB();
                $sql_file = file_get_contents('config/install.sql');
                
                // Ejecutar múltiples consultas
                $queries = explode(';', $sql_file);
                $errors = [];
                
                foreach ($queries as $query) {
                    $query = trim($query);
                    if (!empty($query)) {
                        if (!$conn->query($query)) {
                            $errors[] = $conn->error;
                        }
                    }
                }
                
                if (empty($errors)) {
                    $success = "Tablas creadas exitosamente";
                    $step = 3;
                } else {
                    $error = "Errores encontrados:<br>" . implode("<br>", $errors);
                }
                $conn->close();
            }
            
            // Procesar creación de admin
            if ($_SERVER['REQUEST_METHOD'] == 'POST' && $step == 3) {
                $nombre = $_POST['nombre'] ?? 'Administrador';
                $email = $_POST['email'] ?? 'admin@sistema.edu';
                $password = $_POST['password'] ?? '';
                $confirm_password = $_POST['confirm_password'] ?? '';
                
                if (empty($password)) {
                    $error = "La contraseña es requerida";
                } elseif ($password != $confirm_password) {
                    $error = "Las contraseñas no coinciden";
                } else {
                    $conn = conectarDB();
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    $sql = "UPDATE usuarios SET nombre = ?, email = ?, password = ? WHERE email = 'admin@sistema.edu'";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sss", $nombre, $email, $hashed_password);
                    
                    if ($stmt->execute()) {
                        $success = "Usuario administrador configurado exitosamente";
                        $step = 4;
                    } else {
                        $error = "Error al actualizar administrador: " . $conn->error;
                    }
                    $conn->close();
                }
            }
            
            // Calcular progreso
            $progress = ($step - 1) * 33.33;
            ?>
            
            <div class="progress-bar">
                <div class="progress" style="width: <?php echo $progress; ?>%"></div>
            </div>
            
            <div class="setup-steps">
                <div class="step <?php echo $step >= 1 ? 'completed' : ($step == 1 ? 'active' : ''); ?>">
                    <div class="step-circle">1</div>
                    <div class="step-label">Base de Datos</div>
                </div>
                <div class="step <?php echo $step >= 2 ? 'completed' : ($step == 2 ? 'active' : ''); ?>">
                    <div class="step-circle">2</div>
                    <div class="step-label">Estructura</div>
                </div>
                <div class="step <?php echo $step >= 3 ? 'completed' : ($step == 3 ? 'active' : ''); ?>">
                    <div class="step-circle">3</div>
                    <div class="step-label">Administrador</div>
                </div>
                <div class="step <?php echo $step >= 4 ? 'completed' : ($step == 4 ? 'active' : ''); ?>">
                    <div class="step-circle">4</div>
                    <div class="step-label">Completado</div>
                </div>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
            <?php endif; ?>
            
            <div class="setup-content">
                <?php if ($step == 1): ?>
                <form method="POST" action="?step=1">
                    <h3 style="margin-bottom: 25px; color: #2c3e50;">Configuración de Base de Datos</h3>
                    
                    <div class="form-group">
                        <label for="host">Servidor (Host)</label>
                        <input type="text" id="host" name="host" class="form-control" value="localhost" required>
                        <small style="color: #6c757d; display: block; margin-top: 5px;">Generalmente "localhost" en XAMPP</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="usuario">Usuario MySQL</label>
                        <input type="text" id="usuario" name="usuario" class="form-control" value="root" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Contraseña MySQL</label>
                        <input type="password" id="password" name="password" class="form-control">
                        <small style="color: #6c757d; display: block; margin-top: 5px;">En XAMPP suele estar vacío</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="database">Nombre de Base de Datos</label>
                        <input type="text" id="database" name="database" class="form-control" value="sistema_inscripciones" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-database"></i> Probar Conexión y Continuar
                    </button>
                </form>
                
                <?php elseif ($step == 2): ?>
                <form method="POST" action="?step=2">
                    <h3 style="margin-bottom: 25px; color: #2c3e50;">Creación de Estructura</h3>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        Se crearán las siguientes tablas:
                        <ul style="margin-top: 10px; margin-left: 20px;">
                            <li>usuarios</li>
                            <li>estudiantes</li>
                            <li>carreras</li>
                            <li>inscripciones</li>
                            <li>documentos</li>
                            <li>auditoria</li>
                        </ul>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-table"></i> Crear Tablas y Continuar
                    </button>
                </form>
                
                <?php elseif ($step == 3): ?>
                <form method="POST" action="?step=3">
                    <h3 style="margin-bottom: 25px; color: #2c3e50;">Configurar Administrador</h3>
                    
                    <div class="form-group">
                        <label for="nombre">Nombre Completo</label>
                        <input type="text" id="nombre" name="nombre" class="form-control" value="Administrador" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Correo Electrónico</label>
                        <input type="email" id="email" name="email" class="form-control" value="admin@sistema.edu" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                        <small style="color: #6c757d; display: block; margin-top: 5px;">Mínimo 8 caracteres</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirmar Contraseña</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-user-shield"></i> Crear Administrador
                    </button>
                </form>
                
                <?php elseif ($step == 4): ?>
                <div style="text-align: center; padding: 40px 20px;">
                    <div style="font-size: 4em; color: #28a745; margin-bottom: 20px;">
                        🎉
                    </div>
                    <h2 style="color: #2c3e50; margin-bottom: 15px;">¡Configuración Completada!</h2>
                    <p style="color: #6c757d; margin-bottom: 30px; font-size: 1.1em;">
                        El sistema ha sido configurado exitosamente. Ahora puedes comenzar a utilizarlo.
                    </p>
                    
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin: 30px 0;">
                        <h4 style="color: #495057; margin-bottom: 15px;">Credenciales de Acceso:</h4>
                        <p><strong>URL:</strong> <code>http://localhost/proyectosistema/</code></p>
                        <p><strong>Usuario:</strong> <?php echo $_POST['email'] ?? 'admin@sistema.edu'; ?></p>
                        <p><strong>Contraseña:</strong> La que configuraste</p>
                    </div>
                    
                    <div class="alert alert-info" style="text-align: left;">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Importante:</strong> Elimina o renombra el archivo <code>setup.php</code> por seguridad.
                    </div>
                    
                    <div style="display: flex; gap: 15px; justify-content: center; margin-top: 30px;">
                        <a href="login.php" class="btn btn-primary" style="text-decoration: none;">
                            <i class="fas fa-sign-in-alt"></i> Ir al Login
                        </a>
                        <a href="dashboard.php" class="btn btn-success" style="text-decoration: none;">
                            <i class="fas fa-tachometer-alt"></i> Ir al Dashboard
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if ($step < 4): ?>
            <div class="setup-footer">
                <p>Sistema de Gestión de Inscripciones v1.0</p>
                <p style="font-size: 0.9em; margin-top: 10px;">
                    Requisitos: PHP 7.4+, MySQL 5.7+, Apache/Nginx
                </p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
</body>
</html>