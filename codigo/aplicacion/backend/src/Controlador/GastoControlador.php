<?php
declare(strict_types=1);

namespace App\Controlador;

use App\Infraestructura\Respuesta;
use App\Infraestructura\Solicitud;
use App\Servicio\GastoServicio;

final class GastoControlador
{
    public function __construct(private readonly GastoServicio $servicio)
    {
    }

    public function listar(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->listar($s->usuarioId, $s->parametroEntero('id')));
    }

    public function crear(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->crear($s->usuarioId, $s->parametroEntero('id'), $s->cuerpo), 201);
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
