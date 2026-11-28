<?php
declare(strict_types=1);

namespace App\Repositorio;

use App\Infraestructura\Conexion;

final class RepositorioUsuariosPdo implements RepositorioUsuarios
{
    public function crear(string $nombre, string $correo, string $contrasenaHash): int
    {
        $pdo = Conexion::obtener();
        $pdo->prepare('INSERT INTO usuarios (nombre, correo, contrasena_hash) VALUES (:nombre, :correo, :hash)')
            ->execute(['nombre' => $nombre, 'correo' => $correo, 'hash' => $contrasenaHash]);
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
}
