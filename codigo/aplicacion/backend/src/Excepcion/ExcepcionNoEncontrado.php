<?php
declare(strict_types=1);

namespace App\Excepcion;

/** El recurso pedido no existe o no pertenece al usuario (HTTP 404). */
final class ExcepcionNoEncontrado extends ExcepcionApp
{
    public function __construct(string $mensaje = 'Recurso no encontrado.')
    {
        parent::__construct($mensaje, 404, 'NO_ENCONTRADO');
    }
}
