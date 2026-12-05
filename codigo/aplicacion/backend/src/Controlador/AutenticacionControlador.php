<?php
declare(strict_types=1);

namespace App\Controlador;

use App\Infraestructura\Respuesta;
use App\Infraestructura\Solicitud;
use App\Servicio\AutenticacionServicio;

final class AutenticacionControlador
{
    public function __construct(private readonly AutenticacionServicio $servicio)
    {
    }

    public function registrar(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->registrar($s->cuerpo), 201);
    }

    public function ingresar(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->ingresar($s->cuerpo));
    }

    public function perfil(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->perfil($s->usuarioId));
    }

    public function actualizarPreferencias(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->actualizarPreferencias($s->usuarioId, $s->cuerpo));
    }

    public function preguntasSeguridad(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->preguntasDisponibles());
    }

    public function configurarPreguntaSeguridad(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->configurarPreguntaSeguridad($s->usuarioId, $s->cuerpo));
    }

    public function preguntaDeRecuperacion(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->preguntaDeRecuperacion($s->cuerpo));
    }

    public function recuperarContrasena(Solicitud $s): Respuesta
    {
        return Respuesta::ok($this->servicio->recuperarContrasena($s->cuerpo));
    }
}
