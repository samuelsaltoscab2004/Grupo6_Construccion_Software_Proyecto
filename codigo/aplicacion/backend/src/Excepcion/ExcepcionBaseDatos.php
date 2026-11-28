<?php
declare(strict_types=1);

namespace App\Excepcion;

use Throwable;

/** La base de datos no responde (HTTP 503). El detalle tecnico solo va al log. */
final class ExcepcionBaseDatos extends ExcepcionApp
{
    public function __construct(?Throwable $previa = null)
    {
        parent::__construct(
            'El servicio no está disponible por el momento. Intenta de nuevo en unos minutos.',
            503,
            'BASE_DATOS_NO_DISPONIBLE',
            [],
            $previa
        );
    }
}
