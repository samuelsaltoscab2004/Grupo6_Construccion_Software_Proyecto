<?php
declare(strict_types=1);

namespace App\Controlador;

use App\Infraestructura\Respuesta;
use App\Infraestructura\Solicitud;
use App\Servicio\PlanServicio;

/** Planes disponibles y suscripcion (simulada) del usuario. */
final class PlanControlador
{
    public function __construct(private readonly PlanServicio $planes)
    {
    }

    public function listarPlanes(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->planes->listar());
    }

    public function miSuscripcion(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->planes->planDe($s->usuarioId));
    }

    public function contratar(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->planes->contratar($s->usuarioId, $s->cuerpo), 201);
    }
}
