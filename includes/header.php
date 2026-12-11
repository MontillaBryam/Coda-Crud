<?php
$enModificacion = in_array($section, ['titulos', 'tiendas'], true);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#253b55">
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <title><?= Web::e($title) ?> · Coda</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css"
          integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= Web::e($base) ?>assets/style.css?v=<?= filemtime(__DIR__ . '/../public/assets/style.css') ?>">
</head>
<body class="d-flex flex-column min-vh-100">
<a class="visually-hidden-focusable skip-link" href="#contenido">Saltar al contenido</a>
<header class="site-header" data-bs-theme="dark">
    <nav class="navbar navbar-expand-lg" aria-label="Navegación principal">
        <div class="container">
            <a class="navbar-brand" href="<?= Web::e($base) ?>index.php">Coda</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu-principal"
                    aria-controls="menu-principal" aria-expanded="false" aria-label="Abrir menú">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menu-principal">
                <ul class="navbar-nav gap-lg-2 me-lg-auto">
                    <li class="nav-item">
                        <a class="nav-link<?= $section === 'inicio' ? ' active' : '' ?>" href="<?= Web::e($base) ?>index.php"
                           <?= $section === 'inicio' ? 'aria-current="page"' : '' ?>>Inicio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?= $section === 'directorio' ? ' active' : '' ?>" href="<?= Web::e($base) ?>tiendas.php"
                           <?= $section === 'directorio' ? 'aria-current="page"' : '' ?>>Tiendas</a>
                    </li>
                    <li class="nav-item dropdown">
                        <button type="button" class="nav-link dropdown-toggle<?= $enModificacion ? ' active' : '' ?>"
                                data-bs-toggle="dropdown" aria-expanded="false">Modificar</button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item<?= $section === 'titulos' ? ' active' : '' ?>"
                                   href="<?= Web::e($base) ?>views/titulos/index.php"
                                   <?= $section === 'titulos' ? 'aria-current="page"' : '' ?>>Libros</a></li>
                            <li><a class="dropdown-item<?= $section === 'tiendas' ? ' active' : '' ?>"
                                   href="<?= Web::e($base) ?>views/tiendas/index.php"
                                   <?= $section === 'tiendas' ? 'aria-current="page"' : '' ?>>Tiendas</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
</header>
<main class="container workspace flex-grow-1" id="contenido">
