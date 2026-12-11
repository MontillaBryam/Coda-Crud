<?php
declare(strict_types=1);

final class Tienda
{
    public function __construct(private PDO $db)
    {
    }

    public function getAll(): array
    {
        $stmt = $this->db->prepare('SELECT id_tienda, nombre_tienda, direccion, ciudad, telefono
                                    FROM tiendas ORDER BY nombre_tienda, id_tienda');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id_tienda, nombre_tienda, direccion, ciudad, telefono
                                    FROM tiendas WHERE id_tienda = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function count(): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM tiendas');
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function create(array $datos): void
    {
        $stmt = $this->db->prepare('INSERT INTO tiendas (nombre_tienda, direccion, ciudad, telefono)
                                    VALUES (?, ?, ?, ?)');
        $stmt->execute($this->values($datos));
    }

    public function update(int $id, array $datos): void
    {
        $stmt = $this->db->prepare('UPDATE tiendas SET nombre_tienda = ?, direccion = ?, ciudad = ?,
                                    telefono = ? WHERE id_tienda = ?');
        $stmt->execute([...$this->values($datos), $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM tiendas WHERE id_tienda = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }

    private function values(array $datos): array
    {
        return [$datos['nombre_tienda'], $datos['direccion'], $datos['ciudad'], $datos['telefono']];
    }
}
