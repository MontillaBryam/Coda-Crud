<?php
declare(strict_types=1);

final class Titulo
{
    public function __construct(private PDO $db)
    {
    }

    public function getAll(string $search = ''): array
    {
        $sql = 'SELECT t.id_titulo, t.titulo, t.autor, t.genero, t.anio_publicacion, t.precio,
                       p.nombre_pub
                FROM titulos t JOIN publicadores p ON t.id_pub = p.id_pub';
        $params = [];
        if ($search !== '') {
            $term = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $sql .= " WHERE t.titulo LIKE ? ESCAPE '!' OR t.autor LIKE ? ESCAPE '!'";
            $params = [$term, $term];
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY t.titulo, t.id_titulo');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id_titulo, titulo, autor, genero, anio_publicacion, precio, id_pub
                                    FROM titulos WHERE id_titulo = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function count(): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM titulos');
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function getPublicadores(): array
    {
        $stmt = $this->db->prepare('SELECT id_pub, nombre_pub FROM publicadores ORDER BY nombre_pub, id_pub');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getTiendas(): array
    {
        return (new Tienda($this->db))->getAll();
    }

    public function getDisponibilidad(array $titulos): array
    {
        if ($titulos === []) {
            return [];
        }

        $marcadores = implode(', ', array_fill(0, count($titulos), '?'));
        $stmt = $this->db->prepare(
            'SELECT d.id_titulo, t.id_tienda, t.nombre_tienda, t.telefono
             FROM titulo_tienda d JOIN tiendas t ON d.id_tienda = t.id_tienda
             WHERE d.id_titulo IN (' . $marcadores . ')
             ORDER BY t.nombre_tienda, t.id_tienda'
        );
        $stmt->execute($titulos);
        $disponibilidad = [];
        foreach ($stmt->fetchAll() as $tienda) {
            $disponibilidad[$tienda['id_titulo']][] = $tienda;
        }
        return $disponibilidad;
    }

    public function create(array $datos): void
    {
        $this->save(
            'INSERT INTO titulos (titulo, autor, genero, anio_publicacion, precio, id_pub)
             VALUES (?, ?, ?, ?, ?, ?)',
            $datos
        );
    }

    public function update(int $id, array $datos): void
    {
        $this->save(
            'UPDATE titulos SET titulo = ?, autor = ?, genero = ?,
             anio_publicacion = ?, precio = ?, id_pub = ? WHERE id_titulo = ?',
            $datos,
            $id
        );
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM titulos WHERE id_titulo = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }

    private function save(string $sql, array $datos, ?int $id = null): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare($sql);
            $values = $this->values($datos);
            if ($id !== null) {
                $values[] = $id;
            }
            $stmt->execute($values);

            if (array_key_exists('id_tiendas', $datos)) {
                $idTitulo = $id ?? (int) $this->db->lastInsertId();
                $this->syncTiendas($idTitulo, $datos['id_tiendas']);
            }
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    private function syncTiendas(int $idTitulo, array $tiendas): void
    {
        $delete = $this->db->prepare('DELETE FROM titulo_tienda WHERE id_titulo = ?');
        $delete->execute([$idTitulo]);

        if ($tiendas !== []) {
            $insert = $this->db->prepare('INSERT INTO titulo_tienda (id_titulo, id_tienda) VALUES (?, ?)');
            foreach ($tiendas as $idTienda) {
                $insert->execute([$idTitulo, $idTienda]);
            }
        }
    }

    private function values(array $datos): array
    {
        return [$datos['titulo'], $datos['autor'], $datos['genero'], $datos['anio_publicacion'],
                $datos['precio'], $datos['id_pub']];
    }
}
