<?php
declare(strict_types=1);

namespace App\Repositorio;

/** Acceso a metas_ahorro y aportes_meta. Las filas incluyen "aportado" (suma de aportes). */
interface RepositorioMetas
{
    public function contarActivas(int $usuarioId): int;

    /** @param array<string,mixed> $datos columnas de metas_ahorro */
    public function crear(array $datos): int;

    /** Metas activas y completadas (las canceladas no se muestran). */
    public function listar(int $usuarioId): array;

    public function buscarDeUsuario(int $id, int $usuarioId): ?array;

    public function cambiarEstado(int $id, string $estado): void;

    public function crearAporte(int $metaId, float $monto, string $fecha): int;

    public function listarAportes(int $metaId): array;
}
