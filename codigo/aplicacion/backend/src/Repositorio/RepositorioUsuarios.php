<?php
declare(strict_types=1);

namespace App\Repositorio;

/** Acceso a la tabla usuarios. */
interface RepositorioUsuarios
{
    public function crear(string $nombre, string $correo, string $contrasenaHash): int;

    public function buscarPorCorreo(string $correo): ?array;

    public function buscarPorId(int $id): ?array;

    public function actualizarTema(int $id, string $paleta, string $modo): void;
}
