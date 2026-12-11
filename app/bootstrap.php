<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Tienda.php';
require_once __DIR__ . '/../models/Titulo.php';
require_once __DIR__ . '/Web.php';
require_once __DIR__ . '/Crud.php';

Web::start($base ?? './');
