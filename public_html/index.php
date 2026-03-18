<?php

declare(strict_types=1);

use App\Controller\ImageController;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($uri === '/api/images') {
    (new ImageController())->handleRequest();
    exit;
}

require dirname(__DIR__) . '/src/View/index.php';
