<?php
declare(strict_types=1);

namespace App\Repositorio;

/** Acceso a la tabla usuarios. */
interface RepositorioUsuarios
{
    public function crear(
        string $nombre,
        string $correo,
        string $contrasenaHash,
        ?string $preguntaSeguridad = null,
        ?string $respuestaSeguridadHash = null
    ): int;

    public function buscarPorCorreo(string $correo): ?array;

    public function buscarPorId(int $id): ?array;

    public function actualizarTema(int $id, string $paleta, string $modo): void;

    public function guardarPreguntaSeguridad(int $id, string $pregunta, string $respuestaHash): void;

    /** Cambia la contrasena y reinicia los intentos de recuperacion. */
    public function actualizarContrasena(int $id, string $contrasenaHash): void;

    /** Guarda los intentos fallidos de recuperacion y, si aplica, hasta cuando queda bloqueada (Y-m-d H:i:s). */
    public function registrarIntentosRecuperacion(int $id, int $intentos, ?string $bloqueadaHasta): void;
}
