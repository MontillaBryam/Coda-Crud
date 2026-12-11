<header class="page-heading"><h1><?= Web::e($title) ?></h1></header>
<form class="card panel editor confirm-delete" method="post" action="eliminar.php?id=<?= (int) $data['id'] ?>">
    <input type="hidden" name="csrf" value="<?= Web::e(Web::token()) ?>">
    <p>¿Quieres eliminar el registro <strong><?= Web::e($data['name']) ?></strong>?</p>
    <p class="text-body-secondary">Una vez eliminado, tendrás que volver a registrarlo para recuperarlo.</p>
    <div class="form-actions">
        <button class="btn btn-danger" type="submit">Eliminar registro</button>
        <a class="btn btn-outline-secondary" href="index.php">Cancelar</a>
    </div>
</form>
