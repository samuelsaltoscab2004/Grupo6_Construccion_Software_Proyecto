<?php
declare(strict_types=1);

namespace App\Servicio;

use App\Dominio\PreguntasSeguridad;
use App\Dominio\Reloj;
use App\Dominio\Temas;
use App\Dominio\Validador;
use App\Excepcion\ExcepcionNoAutenticado;
use App\Excepcion\ExcepcionNoEncontrado;
use App\Excepcion\ExcepcionReglaNegocio;
use App\Excepcion\ExcepcionValidacion;
use App\Infraestructura\Jwt;
use App\Repositorio\RepositorioUsuarios;
use DateTimeImmutable;

/**
 * Registro, inicio de sesion, perfil, preferencias de apariencia y
 * recuperacion de contrasena con pregunta de seguridad.
 */
class AutenticacionServicio
{
    private readonly Reloj $reloj;

    public function __construct(
        private readonly RepositorioUsuarios $usuarios,
        private readonly Jwt $jwt,
        ?Reloj $reloj = null
    ) {
        $this->reloj = $reloj ?? new Reloj();
    }

    public function registrar(array $datos): array
    {
        $v = new Validador($datos);
        $nombre = $v->texto('nombre', 2, 100);
        $correo = $v->correo('correo');
        $contrasena = $v->texto('contrasena', 8, 72);
        $pregunta = $v->opcion('pregunta_seguridad', PreguntasSeguridad::PREGUNTAS);
        $respuesta = $v->texto('respuesta_seguridad', 2, 100);
        $v->validar();

        if ($this->usuarios->buscarPorCorreo($correo) !== null) {
            throw new ExcepcionReglaNegocio('Ya existe una cuenta con ese correo.', 'CORREO_DUPLICADO');
        }

        $id = $this->usuarios->crear(
            $nombre,
            $correo,
            password_hash($contrasena, PASSWORD_DEFAULT),
            $pregunta,
            $this->hashRespuesta($respuesta)
        );

        return [
            'usuario' => $this->mapear(['id' => $id, 'nombre' => $nombre, 'correo' => $correo, 'pregunta_seguridad' => $pregunta]),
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

    /** Lista de preguntas que el usuario puede elegir. */
    public function preguntasDisponibles(): array
    {
        return PreguntasSeguridad::PREGUNTAS;
    }

    /** Crea o cambia la pregunta de seguridad. Pide la contrasena actual para confirmar. */
    public function configurarPreguntaSeguridad(int $usuarioId, array $datos): array
    {
        $v = new Validador($datos);
        $contrasena = $v->texto('contrasena', 1, 72);
        $pregunta = $v->opcion('pregunta_seguridad', PreguntasSeguridad::PREGUNTAS);
        $respuesta = $v->texto('respuesta_seguridad', 2, 100);
        $v->validar();

        $usuario = $this->usuarios->buscarPorId($usuarioId) ?? throw new ExcepcionNoEncontrado('Usuario no encontrado.');
        if (!password_verify($contrasena, $usuario['contrasena_hash'])) {
            throw new ExcepcionValidacion(['contrasena' => 'La contraseña no es correcta.']);
        }

        $this->usuarios->guardarPreguntaSeguridad($usuarioId, $pregunta, $this->hashRespuesta($respuesta));
        return ['pregunta_seguridad' => $pregunta, 'tiene_pregunta_seguridad' => true];
    }

    /** Paso 1 de la recuperacion: devuelve la pregunta del correo indicado. */
    public function preguntaDeRecuperacion(array $datos): array
    {
        $v = new Validador($datos);
        $correo = $v->correo('correo');
        $v->validar();

        $usuario = $this->usuarioConPregunta($correo);
        return ['correo' => $correo, 'pregunta_seguridad' => $usuario['pregunta_seguridad']];
    }

    /**
     * Paso 2: si la respuesta es correcta cambia la contrasena e inicia sesion.
     * Tras varios intentos fallidos se bloquea la recuperacion por unos minutos.
     */
    public function recuperarContrasena(array $datos): array
    {
        $v = new Validador($datos);
        $correo = $v->correo('correo');
        $respuesta = $v->texto('respuesta_seguridad', 1, 100);
        $nueva = $v->texto('nueva_contrasena', 8, 72);
        $v->validar();

        $usuario = $this->usuarioConPregunta($correo);
        $id = (int) $usuario['id'];
        $ahora = $this->reloj->ahora();

        $bloqueadaHasta = $usuario['recuperacion_bloqueada_hasta'] ?? null;
        if ($bloqueadaHasta !== null && new DateTimeImmutable($bloqueadaHasta) > $ahora) {
            $minutos = max(1, (int) ceil((strtotime($bloqueadaHasta) - $ahora->getTimestamp()) / 60));
            throw new ExcepcionReglaNegocio(
                "Demasiados intentos fallidos. Inténtalo de nuevo en $minutos minuto(s).",
                'RECUPERACION_BLOQUEADA',
                429
            );
        }

        if (!password_verify(PreguntasSeguridad::normalizarRespuesta($respuesta), $usuario['respuesta_seguridad_hash'])) {
            $intentos = (int) ($usuario['intentos_recuperacion'] ?? 0) + 1;
            if ($intentos >= PreguntasSeguridad::MAX_INTENTOS) {
                $hasta = $ahora->modify('+' . PreguntasSeguridad::MINUTOS_BLOQUEO . ' minutes')->format('Y-m-d H:i:s');
                $this->usuarios->registrarIntentosRecuperacion($id, 0, $hasta);
                throw new ExcepcionReglaNegocio(
                    'Demasiados intentos fallidos. Inténtalo de nuevo en ' . PreguntasSeguridad::MINUTOS_BLOQUEO . ' minutos.',
                    'RECUPERACION_BLOQUEADA',
                    429
                );
            }
            $this->usuarios->registrarIntentosRecuperacion($id, $intentos, null);
            $restantes = PreguntasSeguridad::MAX_INTENTOS - $intentos;
            throw new ExcepcionValidacion(['respuesta_seguridad' => "La respuesta no es correcta. Te quedan $restantes intento(s)."]);
        }

        $this->usuarios->actualizarContrasena($id, password_hash($nueva, PASSWORD_DEFAULT));
        return ['usuario' => $this->mapear($usuario), 'token' => $this->jwt->emitir($id)];
    }

    private function usuarioConPregunta(string $correo): array
    {
        $usuario = $this->usuarios->buscarPorCorreo($correo);
        if ($usuario === null || empty($usuario['pregunta_seguridad']) || empty($usuario['respuesta_seguridad_hash'])) {
            throw new ExcepcionNoEncontrado('No encontramos una cuenta con pregunta de seguridad para ese correo.');
        }
        return $usuario;
    }

    private function hashRespuesta(string $respuesta): string
    {
        return password_hash(PreguntasSeguridad::normalizarRespuesta($respuesta), PASSWORD_DEFAULT);
    }

    private function mapear(array $usuario): array
    {
        return [
            'id'                       => (int) $usuario['id'],
            'nombre'                   => $usuario['nombre'],
            'correo'                   => $usuario['correo'],
            'tema_paleta'              => $usuario['tema_paleta'] ?? Temas::PALETA_PREDETERMINADA,
            'tema_modo'                => $usuario['tema_modo'] ?? Temas::MODO_PREDETERMINADO,
            'tiene_pregunta_seguridad' => !empty($usuario['pregunta_seguridad']),
            'pregunta_seguridad'       => $usuario['pregunta_seguridad'] ?? null,
        ];
    }
}
