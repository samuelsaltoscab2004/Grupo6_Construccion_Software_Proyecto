<?php
declare(strict_types=1);

// Punto de entrada unico de la API. Servir con: php -S localhost:8000 -t public

require dirname(__DIR__) . '/vendor/autoload.php';

(new App\Aplicacion(dirname(__DIR__)))->ejecutar();
