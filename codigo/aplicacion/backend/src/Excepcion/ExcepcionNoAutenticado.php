<?php
declare(strict_types=1);

namespace App\Excepcion;

/** Falta el token, es invalido o expiro (HTTP 401). */
final class ExcepcionNoAutenticado extends ExcepcionApp
{
    public function __construct(string $mensaje = 'Debes iniciar sesión.')
    {
        parent::__construct($mensaje, 401, 'NO_AUTENTICADO');
    }
}
