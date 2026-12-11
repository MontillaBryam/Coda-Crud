<header class="page-heading">
    <h1><?= Web::e($title) ?></h1>
    <a class="btn btn-primary" href="crear.php">Crear <?= Web::e($data['singular']) ?></a>
</header>

<?php if ($data['notice'] !== ''): ?>
    <p class="alert alert-success" role="status"><?= Web::e($data['notice']) ?></p>
<?php endif; ?>

<section class="card panel listing" aria-label="<?= Web::e($title) ?>">
    <?php if ($section === 'titulos'): ?>
        <form class="search-form" method="get" action="index.php" role="search">
            <label class="form-label" for="q">Buscar por título o autor</label>
            <div class="search-controls">
                <input class="form-control" type="search" name="q" id="q" maxlength="150" value="<?= Web::e($data['search']) ?>">
                <button class="btn btn-outline-primary" type="submit">Buscar</button>
                <?php if ($data['search'] !== ''): ?>
                    <a class="btn btn-outline-secondary" href="index.php">Limpiar</a>
                <?php endif; ?>
            </div>
        </form>
    <?php endif; ?>

    <?php if ($data['rows'] === []): ?>
        <p class="empty"><?= $data['search'] === '' ? 'Todavía no hay registros.' : 'No se encontraron títulos para esta búsqueda.' ?></p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <?php foreach ($data['columns'] as $label): ?>
                            <th scope="col"><?= Web::e($label) ?></th>
                        <?php endforeach; ?>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['rows'] as $row): ?>
                        <?php $id = (int) $row[$data['idField']]; ?>
                        <tr>
                            <?php foreach ($data['columns'] as $field => $label): ?>
                                <?php $value = $row[$field]; ?>
                                <td><?= $value === null || $value === '' ? '—' : Web::e($value) ?></td>
                            <?php endforeach; ?>
                            <td class="actions">
                                <a class="btn btn-sm btn-outline-primary" href="editar.php?id=<?= $id ?>">Editar</a>
                                <a class="btn btn-sm btn-outline-danger" href="eliminar.php?id=<?= $id ?>">Eliminar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
