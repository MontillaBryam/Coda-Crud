<?php
declare(strict_types=1);
function list_books(PDO $db, string $search = ''): array {
    $sql = 'SELECT id, titulo, autor, genero, anio_publicacion FROM libros';
    $params = [];
    if ($search !== '') {
        // Tratar %, _ y [ como texto, no como comodines de SQL Server.
        $term = '%' . str_replace(['[', '%', '_'], ['[[]', '[%]', '[_]'], mb_substr($search, 0, 150)) . '%';
        $sql .= ' WHERE titulo LIKE ? OR autor LIKE ?';
        $params = [$term, $term];
    }
    $statement = $db->prepare($sql . ' ORDER BY id DESC');
    $statement->execute($params);
    return $statement->fetchAll();
}
function create_book(PDO $db, array $data): void {
    $statement = $db->prepare('INSERT INTO libros (titulo, autor, genero, anio_publicacion) VALUES (?, ?, ?, ?)');
    $statement->execute([$data['titulo'], $data['autor'], $data['genero'] ?: null, $data['anio_publicacion'] === '' ? null : (int)$data['anio_publicacion']]);
}
function find_book(PDO $db, int $id): ?array {
    $statement = $db->prepare('SELECT id, titulo, autor, genero, anio_publicacion FROM libros WHERE id = ?');
    $statement->execute([$id]);
    return $statement->fetch() ?: null;
}
function update_book(PDO $db, int $id, array $data): void {
    $statement = $db->prepare('UPDATE libros SET titulo = ?, autor = ?, genero = ?, anio_publicacion = ? WHERE id = ?');
    $statement->execute([$data['titulo'], $data['autor'], $data['genero'] ?: null, $data['anio_publicacion'] === '' ? null : (int)$data['anio_publicacion'], $id]);
}
function delete_book(PDO $db, int $id): void {
    $statement = $db->prepare('DELETE FROM libros WHERE id = ?');
    $statement->execute([$id]);
}
