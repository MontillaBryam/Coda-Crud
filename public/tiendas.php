<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

$tiendas = (new Tienda((new Database())->connect()))->getAll();
$title = 'Tiendas';
$base = './';
$section = 'directorio';
$camposTienda = [
    'direccion' => 'Dirección',
    'ciudad' => 'Ciudad',
    'telefono' => 'Teléfono',
];

require __DIR__ . '/../includes/header.php';
?>

<header class="catalog-heading">
    <h1>Tiendas registradas</h1>
</header>

<?php if ($tiendas === []): ?>
    <p class="card panel empty">Todavía no hay tiendas registradas.</p>
<?php else: ?>
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
        <?php foreach ($tiendas as $tienda): ?>
            <article class="col">
                <div class="card panel h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 text-break mb-3"><?= Web::e($tienda['nombre_tienda']) ?></h2>
                        <dl class="mb-0">
                            <?php foreach ($camposTienda as $campo => $etiqueta): ?>
                                <dt class="small text-body-secondary"><?= Web::e($etiqueta) ?></dt>
                                <dd class="text-break"><?= Web::e($tienda[$campo] === '' ? '—' : $tienda[$campo]) ?></dd>
                            <?php endforeach; ?>
                        </dl>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php';
