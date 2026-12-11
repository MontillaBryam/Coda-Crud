<header class="page-heading">
    <div>
        <h1>Inicio</h1>
        <p>Gestiona el catálogo de libros y la red de tiendas de la librería.</p>
    </div>
</header>
<div class="overview">
    <?php foreach ($data['modules'] as [$label, $description, $total, $path]): ?>
        <article class="card panel stat">
            <h2><?= Web::e($label) ?></h2>
            <span class="stat-number"><?= Web::e($total) ?></span>
            <p><?= Web::e($description) ?></p>
            <a class="btn btn-outline-primary" href="<?= Web::e($path) ?>">Ver <?= Web::e(strtolower($label)) ?></a>
        </article>
    <?php endforeach; ?>
</div>
