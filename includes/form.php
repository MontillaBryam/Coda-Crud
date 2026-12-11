<header class="page-heading"><h1><?= Web::e($title) ?></h1></header>
<?php
$action = $data['editing'] ? 'editar.php?id=' . (int) $data['id'] : 'crear.php';
$noPublishers = $section === 'titulos' && $data['publicadores'] === [];
?>
<?php if ($noPublishers): ?>
    <p class="alert alert-warning">No hay editoriales disponibles. Importa los datos de publicadores antes de guardar títulos.</p>
<?php endif; ?>
<form autocomplete="off" class="card panel editor" method="post" action="<?= Web::e($action) ?>">
    <input type="hidden" name="csrf" value="<?= Web::e(Web::token()) ?>">
    <div class="row g-3 field-grid">
        <?php foreach ($data['fields'] as $name => [$label, $limit, $required]): ?>
            <?php
            $value = $data['values'][$name] ?? '';
            $error = $data['errors'][$name] ?? '';
            $requiredAttr = $required ? 'required' : '';
            $feedbackAttr = $error === '' ? '' : 'aria-invalid="true" aria-describedby="' . $name . '-error"';
            ?>
            <div class="col-12 col-sm-6 field">
                <label class="form-label" for="<?= $name ?>"><?= Web::e($label) ?><?= $required ? ' *' : '' ?></label>
                <?php if ($name === 'id_pub'): ?>
                    <select class="form-select<?= $error !== '' ? ' is-invalid' : '' ?>" id="<?= $name ?>"
                            name="<?= $name ?>" required <?= $feedbackAttr ?>>
                        <option value="">Selecciona una editorial</option>
                        <?php foreach ($data['publicadores'] as $publisher): ?>
                            <option value="<?= (int) $publisher['id_pub'] ?>"
                                <?= (string) $publisher['id_pub'] === (string) $value ? 'selected' : '' ?>>
                                <?= Web::e($publisher['nombre_pub']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <input class="form-control<?= $error !== '' ? ' is-invalid' : '' ?>" id="<?= $name ?>" name="<?= $name ?>"
                           type="<?= $name === 'telefono' ? 'tel' : 'text' ?>"
                           <?php if ($name === 'precio' || $name === 'anio_publicacion'): ?>
                               inputmode="<?= $name === 'precio' ? 'decimal' : 'numeric' ?>"
                           <?php endif; ?>
                           maxlength="<?= $limit ?>" value="<?= Web::e($value) ?>" <?= $requiredAttr ?> <?= $feedbackAttr ?>>
                <?php endif; ?>
                <?php if ($error !== ''): ?>
                    <div class="invalid-feedback" id="<?= $name ?>-error"><?= Web::e($error) ?></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if ($section === 'titulos'): ?>
        <fieldset class="border rounded p-3 mt-3">
            <legend class="float-none w-auto px-2 fs-6 fw-semibold mb-0">Disponible en</legend>
            <?php if ($data['tiendas'] === []): ?>
                <p class="text-body-secondary mb-0">Todavía no hay tiendas registradas.</p>
            <?php else: ?>
                <div class="row row-cols-1 row-cols-sm-2 g-2">
                    <?php foreach ($data['tiendas'] as $tienda): ?>
                        <?php $idTienda = (int) $tienda['id_tienda']; ?>
                        <div class="col">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="id_tiendas[]"
                                       id="tienda-<?= $idTienda ?>" value="<?= $idTienda ?>"
                                       <?= in_array($idTienda, $data['values']['id_tiendas'] ?? [], true) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="tienda-<?= $idTienda ?>">
                                    <?= Web::e($tienda['nombre_tienda']) ?>
                                </label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (isset($data['errors']['id_tiendas'])): ?>
                <p class="text-danger mb-0 mt-2" role="alert"><?= Web::e($data['errors']['id_tiendas']) ?></p>
            <?php endif; ?>
        </fieldset>
    <?php endif; ?>
    <p class="required-note">* Campos obligatorios</p>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit" <?= $noPublishers ? 'disabled' : '' ?>><?= $data['editing'] ? 'Guardar cambios' : 'Crear registro' ?></button>
        <a class="btn btn-outline-secondary" href="index.php">Cancelar</a>
    </div>
</form>
<?php if ($data['errors'] !== []): ?>
<script>
    const campoInvalido = document.querySelector('[aria-invalid="true"]') || document.querySelector('fieldset input');
    campoInvalido?.focus();
</script>
<?php endif; ?>
