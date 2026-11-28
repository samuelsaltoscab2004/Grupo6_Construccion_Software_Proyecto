<?php
declare(strict_types=1);

namespace App\Controlador;

use App\Infraestructura\Respuesta;
use App\Infraestructura\Solicitud;
use App\Servicio\AcumuladoServicio;

final class AcumuladoControlador
{
    public function __construct(private readonly AcumuladoServicio $servicio)
    {
    }

    public function resumen(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->resumen($s->usuarioId));
    }
}
