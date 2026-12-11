<?php
declare(strict_types=1);

require __DIR__ . '/../config/database.php';

if (PHP_SAPI !== 'cli' || getenv('CODA_QA') !== '1') {
    throw new RuntimeException('Ejecuta este comando únicamente con CODA_QA=1.');
}

$action = $argv[1] ?? '';
if ($action === 'seed') {
    $local = __DIR__ . '/../config/bookmanager.local.php';
    $config = require is_file($local) ? $local : __DIR__ . '/../config/database.example.php';
    $server = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $config['host'], $config['port']),
        $config['username'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $server->exec('CREATE DATABASE IF NOT EXISTS coda_playwright CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
}

$db = (new Database())->connect();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'coda_playwright') {
    throw new RuntimeException('La base activa no es coda_playwright.');
}

switch ($action) {
    case 'seed':
        $db->exec(file_get_contents(__DIR__ . '/../database/database.sql'));
        if ((int) $db->query('SELECT COUNT(*) FROM titulos')->fetchColumn() !== 24) {
            throw new RuntimeException('La base de pruebas debe contener exactamente 24 títulos.');
        }
        echo "Base coda_playwright: 24 títulos preparados.", PHP_EOL;
        break;
    case 'catalog':
        echo json_encode($db->query('SELECT id_titulo, titulo, autor, genero, anio_publicacion, precio, id_pub FROM titulos ORDER BY id_titulo')->fetchAll(), JSON_THROW_ON_ERROR);
        break;
    case 'cleanup':
        $ids = $db->prepare('SELECT id_titulo FROM titulos WHERE titulo = ? OR titulo = ?');
        $title = $argv[2] ?? '';
        if (!preg_match('/^QA Coda [a-f0-9-]{36}$/D', $title)) {
            throw new RuntimeException('Título de prueba inválido.');
        }
        $ids->execute([$title, $title . ' editado']);
        $delete = $db->prepare('DELETE FROM titulos WHERE id_titulo = ? AND (titulo = ? OR titulo = ?)');
        foreach ($ids->fetchAll(PDO::FETCH_COLUMN) as $id) {
            $delete->execute([$id, $title, $title . ' editado']);
        }
        break;
    default:
        throw new RuntimeException('Comando de pruebas desconocido.');
}
