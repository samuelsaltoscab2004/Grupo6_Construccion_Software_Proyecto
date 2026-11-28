<?php
declare(strict_types=1);

namespace App\Infraestructura;

/** Ejecuta un bloque de codigo de forma atomica (todo o nada). */
interface Transaccion
{
    public function ejecutar(callable $operacion): mixed;
}
