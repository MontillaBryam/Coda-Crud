<?php
declare(strict_types=1);
function database(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    if (!extension_loaded('pdo_sqlsrv')) {
        throw new RuntimeException('Falta habilitar PDO_SQLSRV en el PHP que ejecuta este proyecto. Consulta README.md.');
    }
    $path = __DIR__ . '/../config/database.local.php';
    if (!is_file($path)) throw new RuntimeException('Copia config/database.example.php como config/database.local.php y configura tu servidor.');
    $config = require $path;
    $dsn = 'sqlsrv:Server=' . $config['server'] . ';Database=' . $config['database']
        . ';Encrypt=1;TrustServerCertificate=' . ($config['trust_server_certificate'] ? '1' : '0');
    try {
        $pdo = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::SQLSRV_ATTR_ENCODING => PDO::SQLSRV_ENCODING_UTF8,
        ]);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        throw new RuntimeException('No se pudo conectar con SQL Server. Revisa el servidor, la base de datos y la autenticación en config/database.local.php.');
    }
    return $pdo;
}
