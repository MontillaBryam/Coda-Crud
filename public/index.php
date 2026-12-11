<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/portadas.php';

$entrada = Web::input($_GET['q'] ?? null);
preg_match('/^.{0,150}/us', $entrada, $coincidencias);
$busqueda = $coincidencias[0] ?? '';

$db = (new Database())->connect();
$modeloTitulos = new Titulo($db);
$libros = $modeloTitulos->getAll($busqueda);
$directorio = array_map(
    static fn (array $tienda): array => [
        'id_tienda' => $tienda['id_tienda'],
        'nombre_tienda' => $tienda['nombre_tienda'],
        'telefono' => $tienda['telefono'],
    ],
    (new Tienda($db))->getAll()
);

$semilla = $_SESSION['orden_catalogo'] ??= bin2hex(random_bytes(16));
// Mantiene el orden aleatorio al cambiar de página dentro de la sesión.
$orden = [];
foreach ($libros as $libro) {
    $libro['portada'] = portadaReferencia($libro);
    $grupo = $libro['portada'] === null ? '1' : '0';
    $orden[$grupo . hash('sha256', $semilla . ':' . $libro['id_titulo'])] = $libro;
}
ksort($orden, SORT_STRING);

$porPagina = 12;
$totalResultados = count($orden);
$totalLibros = $busqueda === '' ? $totalResultados : $modeloTitulos->count();
$ultimaPagina = max(1, (int) ceil($totalResultados / $porPagina));
$pagina = min(Web::id($_GET['pagina'] ?? null) ?? 1, $ultimaPagina);
$libros = array_slice($orden, ($pagina - 1) * $porPagina, $porPagina);
$disponibilidad = $modeloTitulos->getDisponibilidad(array_column($libros, 'id_titulo'));
$urlPagina = static fn (int $numero): string => Web::e('index.php?' . http_build_query(
    $busqueda === '' ? ['pagina' => $numero] : ['q' => $busqueda, 'pagina' => $numero]
));

$title = 'Inicio';
$base = './';
$section = 'inicio';
$camposLibro = [
    'titulo' => 'Título',
    'autor' => 'Autor',
    'genero' => 'Género',
    'anio_publicacion' => 'Año',
    'nombre_pub' => 'Editorial',
    'precio' => 'Precio',
];
$mostrar = static fn (mixed $valor): string => Web::e($valor === null || $valor === '' ? '—' : $valor);

require __DIR__ . '/../includes/header.php';
?>

<header class="catalog-heading">
    <div><h1>Catálogo de libros</h1><p class="collection-count"><?= $totalLibros ?> libros en la colección</p></div>
    <form class="shelf-search" role="search" action="index.php" method="get">
        <label for="buscar-libros">Buscar por título o autor</label>
        <div><input type="search" class="form-control" id="buscar-libros" name="q" maxlength="150" autocomplete="off" placeholder="Ej. Cuentos de la selva…" value="<?= Web::e($busqueda) ?>"><button class="btn btn-primary">Buscar</button></div>
    </form>
    <?php if ($busqueda !== ''): ?>
        <p class="mb-0"><span>Resultados para «<?= Web::e($busqueda) ?>»</span>
            <a class="ms-2" href="index.php">Limpiar búsqueda</a>
        </p>
    <?php endif; ?>
</header>

<section aria-label="Libros registrados">
    <?php if ($libros === []): ?>
        <p class="card panel empty"><?= $busqueda === ''
            ? 'Todavía no hay libros registrados.' : 'No se encontraron libros con ese título o autor.' ?></p>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-3 g-lg-4" id="libros-catalogo">
            <?php foreach ($libros as $libro): ?>
                <div class="col d-flex">
                    <article class="card book-card w-100">
                        <div class="book-stage">
                            <div class="book-jacket" aria-hidden="true"><span><?= $mostrar($libro['titulo']) ?></span></div>
                            <?php if ($libro['portada'] !== null): ?>
                                <img class="cover-scan" width="160" height="224" src="assets/portadas/<?= Web::e($libro['portada']['archivo']) ?>" alt="Portada de referencia de <?= $mostrar($libro['titulo']) ?>">
                            <?php endif; ?>
                        </div>
                        <div class="card-body d-flex flex-column align-items-start gap-2 p-3">
                            <h2 class="h5 text-break mb-0"><?= $mostrar($libro['titulo']) ?></h2>
                            <p class="book-author text-break mb-0"><?= $mostrar($libro['autor']) ?></p>
                            <p class="price mb-2">Precio · <?= $mostrar($libro['precio']) ?></p>
                            <button class="btn btn-outline-primary mt-auto" type="button"
                                    aria-label="Ver libro: <?= $mostrar($libro['titulo']) ?>"
                                    data-edicion="<?= Web::e($libro['portada']['edicion'] ?? '') ?>"
                                    data-bs-toggle="modal" data-bs-target="#detalle-libro"
                                    data-tiendas="<?= Web::e(json_encode(
                                        $disponibilidad[$libro['id_titulo']] ?? [],
                                        JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE
                                    )) ?>"
                                    <?php foreach (array_keys($camposLibro) as $campo): ?>
                                        data-libro-<?= Web::e($campo) ?>="<?= $mostrar($libro[$campo]) ?>"
                                    <?php endforeach; ?>>
                                Ver libro
                            </button>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($ultimaPagina > 1): ?>
        <nav class="d-flex flex-wrap justify-content-center gap-2 mt-4" aria-label="Páginas de libros">
            <?php if ($pagina > 1): ?>
                <a class="btn btn-outline-primary" href="<?= $urlPagina($pagina - 1) ?>">Anterior</a>
            <?php endif; ?>
            <?php if ($pagina < $ultimaPagina): ?>
                <a class="btn btn-primary" href="<?= $urlPagina($pagina + 1) ?>">Mostrar más</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>

<ul class="catalog-totals list-unstyled d-flex justify-content-center flex-wrap gap-3 small mb-0">
    <li>Libros <strong><?= $totalLibros ?></strong></li>
    <li>Tiendas <strong><?= count($directorio) ?></strong></li>
</ul>


<?php if ($libros !== []): ?>
    <div class="modal fade" id="detalle-libro" tabindex="-1" aria-labelledby="detalle-libro-titulo" aria-hidden="true"
         data-directorio="<?= Web::e(json_encode($directorio, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)) ?>">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content rounded-4">
                <header class="modal-header">
                    <h2 class="modal-title h5 text-break" id="detalle-libro-titulo" data-detalle="titulo">Detalle del libro</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </header>
                <div class="modal-body">
                    <figure class="detail-cover" hidden><img width="128" height="180" alt=""><figcaption></figcaption></figure>
                    <dl class="row g-3 mb-4">
                        <?php foreach ($camposLibro as $campo => $etiqueta): ?>
                            <div class="col-sm-6">
                                <dt class="small text-body-secondary"><?= Web::e($etiqueta) ?></dt>
                                <dd class="mb-0 text-break" data-detalle="<?= Web::e($campo) ?>"></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>

                    <h3 class="h6">Tiendas con disponibilidad</h3>
                    <p class="text-body-secondary mb-0" id="tiendas-sin-disponibilidad">
                        Ninguna tienda tiene disponibilidad registrada para este libro.
                    </p>
                    <ul class="list-group" id="tiendas-del-libro" hidden></ul>

                    <section class="mt-3" id="tiendas-para-consultar" aria-labelledby="consulta-titulo" hidden>
                        <h3 class="h6" id="consulta-titulo">Otras librerías para consultar</h3>
                        <p class="small text-body-secondary">Disponibilidad sin confirmar.</p>
                        <ul class="list-group" id="lista-tiendas-consulta"></ul>
                    </section>
                </div>
            </div>
        </div>
    </div>

    <script>
        const detalleLibro = document.getElementById('detalle-libro');
        for (const imagen of document.querySelectorAll('.cover-scan')) {
            const mostrarAlternativa = () => { imagen.hidden = true; };
            imagen.addEventListener('error', mostrarAlternativa);
            if (imagen.complete && imagen.naturalWidth === 0) mostrarAlternativa();
        }
        const directorio = JSON.parse(detalleLibro.dataset.directorio);
        const listaDisponibles = document.getElementById('tiendas-del-libro');
        const sinDisponibilidad = document.getElementById('tiendas-sin-disponibilidad');
        const tiendasConsulta = document.getElementById('tiendas-para-consultar');
        const listaConsulta = document.getElementById('lista-tiendas-consulta');

        function seleccionarTiendas(tiendas, cantidad) {
            const opciones = [...tiendas];
            const limite = Math.min(opciones.length, cantidad);
            for (let i = 0; i < limite; i++) {
                const elegida = i + Math.floor(Math.random() * (opciones.length - i));
                [opciones[i], opciones[elegida]] = [opciones[elegida], opciones[i]];
            }
            return opciones.slice(0, limite);
        }

        function mostrarTiendas(lista, tiendas) {
            lista.replaceChildren();
            for (const tienda of tiendas) {
                const item = document.createElement('li');
                item.className = 'list-group-item d-flex flex-wrap justify-content-between gap-2';
                const nombre = document.createElement('strong');
                nombre.textContent = tienda.nombre_tienda;
                const telefono = document.createElement('span');
                telefono.textContent = tienda.telefono || '—';
                item.append(nombre, telefono);
                lista.append(item);
            }
        }

        detalleLibro.addEventListener('show.bs.modal', (event) => {
            const boton = event.relatedTarget;
            const imagen = boton.closest('article').querySelector('.cover-scan');
            const figura = detalleLibro.querySelector('.detail-cover');
            figura.hidden = !imagen || imagen.hidden;
            if (!figura.hidden) {
                figura.querySelector('img').src = imagen.currentSrc;
                figura.querySelector('img').alt = imagen.alt;
                figura.querySelector('figcaption').textContent = boton.dataset.edicion;
            }
            for (const campo of detalleLibro.querySelectorAll('[data-detalle]')) {
                campo.textContent = boton?.getAttribute('data-libro-' + campo.dataset.detalle) ?? '—';
            }

            const disponibles = JSON.parse(boton?.dataset.tiendas ?? '[]');
            const confirmadas = seleccionarTiendas(disponibles, 3);
            const idsDisponibles = new Set(disponibles.map((tienda) => Number(tienda.id_tienda)));
            const restantes = directorio.filter((tienda) => !idsDisponibles.has(Number(tienda.id_tienda)));
            const consultas = seleccionarTiendas(restantes, 3 - confirmadas.length);

            mostrarTiendas(listaDisponibles, confirmadas);
            mostrarTiendas(listaConsulta, consultas);
            listaDisponibles.hidden = confirmadas.length === 0;
            sinDisponibilidad.hidden = confirmadas.length > 0;
            tiendasConsulta.hidden = consultas.length === 0;
        });
    </script>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php';
