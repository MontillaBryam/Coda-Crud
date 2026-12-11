<?php
declare(strict_types=1);

$base = '../../';
require __DIR__ . '/../../../app/bootstrap.php';

$crud = new Crud(new Tienda((new Database())->connect()));
$crud->form(false);
