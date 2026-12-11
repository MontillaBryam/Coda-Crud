<?php
declare(strict_types=1);

final class Crud
{
    private string $section;
    private string $plural;
    private string $singular;
    private string $idField;
    private string $nameField;
    private array $fields;
    private array $columns;

    public function __construct(private Tienda|Titulo $model)
    {
        if ($model instanceof Tienda) {
            $this->section = 'tiendas';
            $this->plural = 'Tiendas';
            $this->singular = 'tienda';
            $this->idField = 'id_tienda';
            $this->nameField = 'nombre_tienda';
            $this->fields = [
                'nombre_tienda' => ['Nombre de la tienda', 120, true],
                'direccion' => ['Dirección', 160, false],
                'ciudad' => ['Ciudad', 80, false],
                'telefono' => ['Teléfono', 30, false],
            ];
            $this->columns = ['nombre_tienda' => 'Nombre', 'direccion' => 'Dirección',
                              'ciudad' => 'Ciudad', 'telefono' => 'Teléfono'];
            return;
        }

        $this->section = 'titulos';
        $this->plural = 'Títulos';
        $this->singular = 'título';
        $this->idField = 'id_titulo';
        $this->nameField = 'titulo';
        $this->fields = [
            'titulo' => ['Título', 150, true],
            'autor' => ['Autor', 100, true],
            'genero' => ['Género', 60, false],
            'anio_publicacion' => ['Año de publicación', 4, false],
            'precio' => ['Precio', 11, true],
            'id_pub' => ['Editorial', 10, true],
        ];
        $this->columns = ['titulo' => 'Título', 'autor' => 'Autor', 'genero' => 'Género',
                          'anio_publicacion' => 'Año', 'nombre_pub' => 'Editorial', 'precio' => 'Precio'];
    }

    public function list(): void
    {
        $input = Web::input($_GET['q'] ?? null);
        preg_match('/^.{0,150}/us', $input, $matches);
        $search = $this->model instanceof Titulo ? ($matches[0] ?? '') : '';
        $rows = $this->model instanceof Titulo ? $this->model->getAll($search) : $this->model->getAll();
        $notice = $_SESSION['notice'][$this->section] ?? '';
        unset($_SESSION['notice'][$this->section]);

        Web::page($this->plural, '../../', $this->section, 'list', [
            'rows' => $rows, 'notice' => $notice, 'search' => $search,
            'columns' => $this->columns, 'idField' => $this->idField,
            'singular' => $this->singular,
        ]);
    }

    public function form(bool $editing): void
    {
        $row = $editing ? $this->findRow() : [];
        $id = $row[$this->idField] ?? null;
        $publicadores = $this->model instanceof Titulo ? $this->model->getPublicadores() : [];
        $tiendas = $this->model instanceof Titulo ? $this->model->getTiendas() : [];
        $errors = [];
        $values = $row;
        if ($editing && $this->model instanceof Titulo) {
            $disponibilidad = $this->model->getDisponibilidad([(int) $id]);
            $values['id_tiendas'] = array_map('intval', array_column($disponibilidad[$id] ?? [], 'id_tienda'));
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Web::verifyToken($_POST['csrf'] ?? null);
            [$values, $errors] = $this->validate($_POST, $publicadores);
            if ($this->model instanceof Titulo) {
                $solicitadas = $_POST['id_tiendas'] ?? [];
                $disponibles = array_map('intval', array_column($tiendas, 'id_tienda'));
                $values['id_tiendas'] = [];
                if (!is_array($solicitadas)) {
                    $errors['id_tiendas'] = 'Selecciona solamente tiendas registradas.';
                } else {
                    foreach ($solicitadas as $solicitada) {
                        $idTienda = Web::id($solicitada);
                        if (!in_array($idTienda, $disponibles, true)) {
                            $errors['id_tiendas'] = 'Selecciona solamente tiendas registradas.';
                        } else {
                            $values['id_tiendas'][$idTienda] = $idTienda;
                        }
                    }
                }
            }
            if ($errors === []) {
                if ($editing) {
                    $this->model->update((int) $id, $values);
                } else {
                    $this->model->create($values);
                }
                $this->finish($editing ? 'Cambios guardados.' : 'Registro creado.');
            }
            http_response_code(422);
        }

        Web::page(($editing ? 'Editar ' : 'Crear ') . $this->singular, '../../', $this->section, 'form', [
            'values' => $values, 'errors' => $errors, 'publicadores' => $publicadores,
            'fields' => $this->fields, 'id' => $id, 'editing' => $editing, 'tiendas' => $tiendas,
        ]);
    }

    public function delete(): void
    {
        $row = $this->findRow();
        $id = (int) $row[$this->idField];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Web::verifyToken($_POST['csrf'] ?? null);
            if (!$this->model->delete($id)) {
                Web::fail(404, 'El registro ya no está disponible.');
            }
            $this->finish('Registro eliminado.');
        }

        Web::page('Eliminar ' . $this->singular, '../../', $this->section, 'delete', [
            'name' => $row[$this->nameField], 'id' => $id,
        ]);
    }

    private function findRow(): array
    {
        $id = Web::id($_GET['id'] ?? null);
        if ($id === null) {
            Web::fail(400, 'El identificador debe ser un entero positivo.');
        }
        $row = $this->model->getById($id);
        if ($row === null) {
            Web::fail(404, 'El registro ya no está disponible.');
        }
        return $row;
    }

    private function finish(string $message): never
    {
        $_SESSION['notice'][$this->section] = $message;
        Web::redirect('index.php');
    }

    private function validate(array $input, array $publicadores): array
    {
        $values = [];
        $errors = [];
        foreach ($this->fields as $key => [$label, $limit, $required]) {
            $value = Web::input($input[$key] ?? null);
            $values[$key] = $value;
            if ($required && $value === '') {
                $errors[$key] = 'Completa este campo.';
            } elseif (preg_match('//u', $value) !== 1 || Web::length($value) > $limit) {
                $errors[$key] = "Introduce texto válido de hasta {$limit} caracteres.";
            }
        }

        if ($this->model instanceof Titulo) {
            $year = $values['anio_publicacion'] === '' ? null : Web::id($values['anio_publicacion']);
            if ($values['anio_publicacion'] !== '' && ($year === null || $year > (int) date('Y'))) {
                $errors['anio_publicacion'] = 'Escribe un año entre 1 y ' . date('Y') . '.';
            } else {
                $values['anio_publicacion'] = $year;
            }

            $price = str_replace(',', '.', $values['precio']);
            if (preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $price) !== 1) {
                $errors['precio'] = 'Usa un precio entre 0 y 99999999.99, con hasta dos decimales.';
            } else {
                $values['precio'] = $price;
            }

            $publisherId = Web::id($values['id_pub']);
            $publisherIds = array_map('intval', array_column($publicadores, 'id_pub'));
            if (!in_array($publisherId, $publisherIds, true)) {
                $errors['id_pub'] = 'Selecciona una editorial disponible.';
            } else {
                $values['id_pub'] = $publisherId;
            }
        }
        return [$values, $errors];
    }
}
