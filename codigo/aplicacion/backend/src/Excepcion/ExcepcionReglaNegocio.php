<?php
declare(strict_types=1);

namespace App\Excepcion;

/**
 * Se rompe una regla de negocio (limite del plan, maximo de metas, duplicados...).
 * HTTP 409 por defecto; 403 cuando el plan impide la accion.
 */
final class ExcepcionReglaNegocio extends ExcepcionApp
{
    public function __construct(string $mensaje, string $codigoError, int $estadoHttp = 409)
    {
        parent::__construct($mensaje, $estadoHttp, $codigoError);
    }
}
