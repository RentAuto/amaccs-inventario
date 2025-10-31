<?php
// conexion.php - ajustar parámetros según tu entorno MySQL
define('MYSQL_HOST', '127.0.0.1');
define('MYSQL_USER', 'root');
define('MYSQL_PASS', ''); // cambiar si corresponde
define('MYSQL_DB', 'amaccs');

function getConn() {
    $mysqli = new mysqli(MYSQL_HOST, MYSQL_USER, MYSQL_PASS, MYSQL_DB);
    if ($mysqli->connect_errno) {
        die('Error de conexión MySQL: ' . $mysqli->connect_error);
    }
    $mysqli->set_charset('utf8mb4');
    return $mysqli;
}
?>
