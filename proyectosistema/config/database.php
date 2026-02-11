<?php
function conectarDB() {
    // Usamos una variable estática para que solo se conecte UNA vez por página
    static $conexion = null;
    
    if ($conexion === null) {
        $host = 'localhost';
        $user = 'root';
        $pass = ''; // Tu contraseña si tiene
        $db   = 'sistema_inscripcion'; // Tu base de datos

        $conexion = new mysqli($host, $user, $pass, $db);

        if ($conexion->connect_error) {
            die("Error de conexión: " . $conexion->connect_error);
        }
        
        // Configurar para que acepte tildes y eñes
        $conexion->set_charset("utf8mb4");
    }
    
    return $conexion;
}