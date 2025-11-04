<?php
// Archivo: config/db.php
// Este archivo establece la conexión a la base de datos usando PDO

$host = 'localhost';
$dbname = 'registro_de_proyectos'; // Ajusta el nombre de tu BD si es necesario
$user = 'root';                 // Ajusta tu usuario
$pass = '';                     // Ajusta tu contraseña

try {
    // Se construye el DSN con UTF-8
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    // Modo de errores en excepciones
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Fetch por defecto asociativo
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Si hay un error en la conexión, se muestra el mensaje y se sale
    echo "Error en la conexión a la base de datos: " . $e->getMessage();
    exit;
}
