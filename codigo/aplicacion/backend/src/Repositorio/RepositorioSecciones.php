<?php
declare(strict_types=1);

namespace App\Repositorio;

/** Acceso a secciones_presupuesto (grupos de gasto dentro de un mes). */
interface RepositorioSecciones
{
    /** Secciones del presupuesto con el total gastado en cada una (clave "gastado"). */
    public function listarConGasto(int $presupuestoId): array;

    public function contar(int $presupuestoId): int;

    /** Suma de los limites de las secciones, opcionalmente sin contar una (al editarla). */
    public function sumaLimites(int $presupuestoId, ?int $excluirSeccionId = null): float;

    public function existeNombre(int $presupuestoId, string $nombre, ?int $excluirSeccionId = null): bool;

    public function crear(int $presupuestoId, ?int $catalogoId, string $nombre, float $montoLimite): int;

    /** Busca la seccion solo si pertenece al usuario. Incluye datos del presupuesto y "gastado". */
    public function buscarDeUsuario(int $id, int $usuarioId): ?array;

    public function actualizar(int $id, string $nombre, float $montoLimite): void;

    public function eliminar(int $id): void;
}
