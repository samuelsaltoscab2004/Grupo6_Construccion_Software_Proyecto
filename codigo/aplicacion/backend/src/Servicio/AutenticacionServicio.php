<?php
declare(strict_types=1);

namespace App\Servicio;

use App\Dominio\Temas;
use App\Dominio\Validador;
use App\Excepcion\ExcepcionNoAutenticado;
use App\Excepcion\ExcepcionNoEncontrado;
use App\Excepcion\ExcepcionReglaNegocio;
use App\Infraestructura\Jwt;
use App\Repositorio\RepositorioUsuarios;

/** Registro, inicio de sesion, perfil y preferencias de apariencia del usuario. */
class AutenticacionServicio
{
    public function __construct(
        private readonly RepositorioUsuarios $usuarios,
        private readonly Jwt $jwt
    ) {
    }

    public function registrar(array $datos): array
    {
        $v = new Validador($datos);
        $nombre = $v->texto('nombre', 2, 100);
        $correo = $v->correo('correo');
        $contrasena = $v->texto('contrasena', 8, 72);
        $v->validar();

        if ($this->usuarios->buscarPorCorreo($correo) !== null) {
            throw new ExcepcionReglaNegocio('Ya existe una cuenta con ese correo.', 'CORREO_DUPLICADO');
        }

        $id = $this->usuarios->crear($nombre, $correo, password_hash($contrasena, PASSWORD_DEFAULT));

        return [
            'usuario' => $this->mapear(['id' => $id, 'nombre' => $nombre, 'correo' => $correo]),
            'token'   => $this->jwt->emitir($id),
        ];
    }

    public function ingresar(array $datos): array
    {
        $v = new Validador($datos);
        $correo = $v->correo('correo');
        $contrasena = $v->texto('contrasena', 1, 72);
        $v->validar();

        $usuario = $this->usuarios->buscarPorCorreo($correo);
        // Mensaje identico para correo inexistente y clave mala: no revela que cuentas existen.
        if ($usuario === null || !password_verify($contrasena, $usuario['contrasena_hash'])) {
            throw new ExcepcionNoAutenticado('Correo o contraseña incorrectos.');
        }

        return ['usuario' => $this->mapear($usuario), 'token' => $this->jwt->emitir((int) $usuario['id'])];
    }

    public function perfil(int $usuarioId): array
    {
        $usuario = $this->usuarios->buscarPorId($usuarioId) ?? throw new ExcepcionNoEncontrado('Usuario no encontrado.');
        return $this->mapear($usuario) + ['registrado_en' => $usuario['creado_en']];
    }

    /** Guarda la paleta y/o el modo (claro, oscuro, sistema). Se puede enviar solo uno. */
    public function actualizarPreferencias(int $usuarioId, array $datos): array
    {
        $v = new Validador($datos);
        $paleta = $v->opcion('tema_paleta', Temas::PALETAS, false);
        $modo = $v->opcion('tema_modo', Temas::MODOS, false);
        if ($paleta === null && $modo === null && !$v->hayErrores()) {
            $v->agregarError('tema_paleta', 'Envía "tema_paleta" o "tema_modo".');
        }
        $v->validar();

        $usuario = $this->usuarios->buscarPorId($usuarioId) ?? throw new ExcepcionNoEncontrado('Usuario no encontrado.');
        $paleta ??= $usuario['tema_paleta'] ?? Temas::PALETA_PREDETERMINADA;
        $modo ??= $usuario['tema_modo'] ?? Temas::MODO_PREDETERMINADO;

        $this->usuarios->actualizarTema($usuarioId, $paleta, $modo);
        return ['tema_paleta' => $paleta, 'tema_modo' => $modo];
    }

    private function mapear(array $usuario): array
    {
        return [
            'id'          => (int) $usuario['id'],
            'nombre'      => $usuario['nombre'],
            'correo'      => $usuario['correo'],
            'tema_paleta' => $usuario['tema_paleta'] ?? Temas::PALETA_PREDETERMINADA,
            'tema_modo'   => $usuario['tema_modo'] ?? Temas::MODO_PREDETERMINADO,
        ];
    }
}
