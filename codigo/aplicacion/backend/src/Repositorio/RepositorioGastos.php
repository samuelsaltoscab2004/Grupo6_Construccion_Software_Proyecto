<?php
declare(strict_types=1);

namespace App\Repositorio;

/** Acceso a la tabla gastos. */
interface RepositorioGastos
{
    public function crear(int $seccionId, string $descripcion, float $monto, string $fecha): int;

    public function listarPorSeccion(int $seccionId): array;

    /** Busca el gasto solo si pertenece al usuario. Incluye datos de la seccion y del mes. */
    public function buscarDeUsuario(int $id, int $usuarioId): ?array;

    public function actualizar(int $id, string $descripcion, float $monto, string $fecha): void;

    public function eliminar(int $id): void;

    /** Total gastado en todas las secciones de un presupuesto mensual. */
    public function totalDelPresupuesto(int $presupuestoId): float;

    /** Todos los gastos de un presupuesto, con nombre de seccion. */
    public function listarPorPresupuesto(int $presupuestoId): array;
}
