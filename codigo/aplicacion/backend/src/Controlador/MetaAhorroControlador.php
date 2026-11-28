<?php
declare(strict_types=1);

namespace App\Controlador;

use App\Infraestructura\Respuesta;
use App\Infraestructura\Solicitud;
use App\Servicio\MetaAhorroServicio;

final class MetaAhorroControlador
{
    public function __construct(private readonly MetaAhorroServicio $servicio)
    {
    }

    public function simular(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->simular($s->cuerpo));
    }

    public function empezar(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->empezar($s->usuarioId, $s->cuerpo), 201);
    }

    public function listar(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->listar($s->usuarioId));
    }

    public function obtener(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->obtener($s->usuarioId, $s->parametroEntero('id')));
    }

    public function aportar(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->aportar($s->usuarioId, $s->parametroEntero('id'), $s->cuerpo), 201);
    }

    public function cancelar(Solicitud $s): Respuesta
    {
        $this->servicio->cancelar($s->usuarioId, $s->parametroEntero('id'));
        return Respuesta::sinContenido();
    }
}
