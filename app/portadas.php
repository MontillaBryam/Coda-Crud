<?php
declare(strict_types=1);

function portadaReferencia(array $libro): ?array
{
    $clave = [$libro['titulo'], $libro['autor'], (int) $libro['anio_publicacion']];
    return match ($clave) {
        ['Don Quijote de la Mancha', 'Miguel de Cervantes', 1605] =>
            ['archivo' => 'quijote-1605.jpg', 'edicion' => 'Portada interior de referencia · Madrid, Juan de la Cuesta, 1605'],
        ['Cuentos de la selva', 'Horacio Quiroga', 1918] =>
            ['archivo' => 'selva-1918.jpg', 'edicion' => 'Cubierta de referencia · Cooperativa Editorial Buenos Aires, 1918'],
        default => null,
    };
}
