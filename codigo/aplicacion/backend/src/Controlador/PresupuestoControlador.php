<?php
declare(strict_types=1);

namespace App\Controlador;

use App\Infraestructura\Respuesta;
use App\Infraestructura\Solicitud;
use App\Servicio\PresupuestoServicio;

/** Presupuesto del mes: ingreso total, limite de gasto y resumen. */
final class PresupuestoControlador
{
    public function __construct(private readonly PresupuestoServicio $servicio)
    {
    }

    public function definir(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->definir($s->usuarioId, $s->parametroEntero('anio'), $s->parametroEntero('mes'), $s->cuerpo));
    }

    public function resumen(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->resumen($s->usuarioId, $s->parametroEntero('anio'), $s->parametroEntero('mes')));
    }
}
