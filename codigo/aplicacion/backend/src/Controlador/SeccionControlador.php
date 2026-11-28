<?php
declare(strict_types=1);

namespace App\Controlador;

use App\Infraestructura\Respuesta;
use App\Infraestructura\Solicitud;
use App\Servicio\SeccionServicio;

/** Secciones de gasto de un mes (crear, editar, eliminar). */
final class SeccionControlador
{
    public function __construct(private readonly SeccionServicio $servicio)
    {
    }

    public function crear(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->crear($s->usuarioId, $s->parametroEntero('anio'), $s->parametroEntero('mes'), $s->cuerpo), 201);
    }

    public function actualizar(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->actualizar($s->usuarioId, $s->parametroEntero('id'), $s->cuerpo));
    }

    public function eliminar(Solicitud $s): Respuesta
    {
        $this->servicio->eliminar($s->usuarioId, $s->parametroEntero('id'));
        return Respuesta::sinContenido();
    }
}
