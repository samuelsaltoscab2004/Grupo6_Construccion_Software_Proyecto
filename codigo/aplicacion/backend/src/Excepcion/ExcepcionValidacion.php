<?php
declare(strict_types=1);

namespace App\Excepcion;

/** Datos de entrada invalidos (HTTP 422). $errores = ['campo' => 'mensaje']. */
final class ExcepcionValidacion extends ExcepcionApp
{
    public function __construct(array $errores, string $mensaje = 'Hay datos inválidos en la solicitud.')
    {
        parent::__construct($mensaje, 422, 'VALIDACION', $errores);
    }
}
