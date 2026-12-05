<?php
declare(strict_types=1);

namespace App\Repositorio;

use App\Infraestructura\Conexion;

final class RepositorioUsuariosPdo implements RepositorioUsuarios
{
    public function crear(
        string $nombre,
        string $correo,
        string $contrasenaHash,
        ?string $preguntaSeguridad = null,
        ?string $respuestaSeguridadHash = null
    ): int {
        $pdo = Conexion::obtener();
        $pdo->prepare(
            'INSERT INTO usuarios (nombre, correo, contrasena_hash, pregunta_seguridad, respuesta_seguridad_hash)
             VALUES (:nombre, :correo, :hash, :pregunta, :respuesta)'
        )->execute([
            'nombre'    => $nombre,
            'correo'    => $correo,
            'hash'      => $contrasenaHash,
            'pregunta'  => $preguntaSeguridad,
            'respuesta' => $respuestaSeguridadHash,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function buscarPorCorreo(string $correo): ?array
    {
        $sentencia = Conexion::obtener()->prepare('SELECT * FROM usuarios WHERE correo = :correo');
        $sentencia->execute(['correo' => $correo]);
        return $sentencia->fetch() ?: null;
    }

    public function buscarPorId(int $id): ?array
    {
        $sentencia = Conexion::obtener()->prepare('SELECT * FROM usuarios WHERE id = :id');
        $sentencia->execute(['id' => $id]);
        return $sentencia->fetch() ?: null;
    }

    public function actualizarTema(int $id, string $paleta, string $modo): void
    {
        Conexion::obtener()
            ->prepare('UPDATE usuarios SET tema_paleta = :paleta, tema_modo = :modo WHERE id = :id')
            ->execute(['paleta' => $paleta, 'modo' => $modo, 'id' => $id]);
    }

    public function guardarPreguntaSeguridad(int $id, string $pregunta, string $respuestaHash): void
    {
        Conexion::obtener()
            ->prepare('UPDATE usuarios SET pregunta_seguridad = :pregunta, respuesta_seguridad_hash = :respuesta,
                       intentos_recuperacion = 0, recuperacion_bloqueada_hasta = NULL WHERE id = :id')
            ->execute(['pregunta' => $pregunta, 'respuesta' => $respuestaHash, 'id' => $id]);
    }

    public function actualizarContrasena(int $id, string $contrasenaHash): void
    {
        Conexion::obtener()
            ->prepare('UPDATE usuarios SET contrasena_hash = :hash,
                       intentos_recuperacion = 0, recuperacion_bloqueada_hasta = NULL WHERE id = :id')
            ->execute(['hash' => $contrasenaHash, 'id' => $id]);
    }

    public function registrarIntentosRecuperacion(int $id, int $intentos, ?string $bloqueadaHasta): void
    {
        Conexion::obtener()
            ->prepare('UPDATE usuarios SET intentos_recuperacion = :intentos, recuperacion_bloqueada_hasta = :hasta WHERE id = :id')
            ->execute(['intentos' => $intentos, 'hasta' => $bloqueadaHasta, 'id' => $id]);
    }
}
