<?php
declare(strict_types=1);

final class Database
{
    private ?PDO $connection = null;

    public function connect(): PDO
    {
        if ($this->connection !== null) {
            return $this->connection;
        }

        if (!extension_loaded('pdo_mysql')) {
            throw new RuntimeException('Activa la extensión pdo_mysql en PHP.');
        }

        $local = __DIR__ . '/bookmanager.local.php';
        $config = require (is_file($local) ? $local : __DIR__ . '/database.example.php');
        $testing = getenv('CODA_QA') === '1';
        if ($testing) {
            $config['database'] = 'coda_playwright';
        }
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $config['host'], $config['port'], $config['database']);

        $connection = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        if ($testing && $connection->query('SELECT DATABASE()')->fetchColumn() !== 'coda_playwright') {
            throw new RuntimeException('La conexión de pruebas requiere coda_playwright.');
        }
        return $this->connection = $connection;
    }
}
