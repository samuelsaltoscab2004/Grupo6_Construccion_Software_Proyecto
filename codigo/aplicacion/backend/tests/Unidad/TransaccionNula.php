<?php
declare(strict_types=1);

namespace Pruebas\Unidad;

use App\Infraestructura\Transaccion;

/** Doble de prueba: ejecuta la operacion directamente, sin base de datos. */
final class TransaccionNula implements Transaccion
{
    public function ejecutar(callable $operacion): mixed
    {
        return $operacion();
    }
}
