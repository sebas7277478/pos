<?php
class Conexion{
    // Una sola conexión PDO compartida por todos los modelos de la petición.
    // Así, una transacción abierta desde un modelo también cubre las consultas
    // que hagan otros modelos dentro de la misma petición.
    private static $conect = null;
    public function __construct() {
        if (self::$conect !== null) {
            return;
        }
        $pdo = "mysql:host=" . HOST . ";dbname=" . DBNAME . ";" . CHARSET;
        try {
            self::$conect = new PDO($pdo, USER, PASS, array(
                // rowCount() devuelve filas COINCIDENTES, no solo las modificadas
                PDO::MYSQL_ATTR_FOUND_ROWS => true,
            ));
            self::$conect->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            error_log('Error en la conexion: ' . $e->getMessage());
            echo 'Error en la conexion con la base de datos';
            die();
        }
    }
    public function conectar()
    {
        return self::$conect;
    }
}

?>
