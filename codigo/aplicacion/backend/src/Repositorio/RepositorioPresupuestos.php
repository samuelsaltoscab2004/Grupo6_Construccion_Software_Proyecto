<?php
declare(strict_types=1);

namespace App\Repositorio;

/** Acceso a presupuestos_mensuales (ingreso y limite de gasto por mes). */
interface RepositorioPresupuestos
{
    public function buscar(int $usuarioId, int $anio, int $mes): ?array;

    /** Crea el presupuesto del mes o actualiza el existente. Devuelve la fila resultante. */
    public function guardar(int $usuarioId, int $anio, int $mes, float $ingresoTotal, float $limiteGasto): array;
}
