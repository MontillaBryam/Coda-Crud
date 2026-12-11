<?php
declare(strict_types=1);
function book_input(array $source): array {
    $data = ['_invalid' => false];
    foreach (['titulo', 'autor', 'genero', 'anio_publicacion'] as $field) {
        if (isset($source[$field]) && !is_string($source[$field])) $data['_invalid'] = true;
        $data[$field] = is_string($source[$field] ?? null) ? trim($source[$field]) : '';
    }
    return $data;
}
function validate_book(array $data): array {
    $errors = [];
    if ($data['_invalid'] ?? false) $errors[] = 'Los campos deben contener texto, no arreglos u otros valores.';
    if ($data['titulo'] === '') $errors[] = 'El título es obligatorio.';
    if ($data['autor'] === '') $errors[] = 'El autor es obligatorio.';
    if ($data['anio_publicacion'] !== '' && (!ctype_digit($data['anio_publicacion']) || (int)$data['anio_publicacion'] < 1 || (int)$data['anio_publicacion'] > (int)date('Y'))) $errors[] = 'El año debe ser un entero entre 1 y el año actual.';
    foreach (['titulo' => 150, 'autor' => 100, 'genero' => 60] as $field => $limit) {
        if (mb_strlen($data[$field], 'UTF-8') > $limit) $errors[] = ucfirst($field) . ': máximo ' . $limit . ' caracteres.';
    }
    return $errors;
}
