<?php
declare(strict_types=1);

namespace App\Repositorio;

/** Consultas de solo lectura para calcular el dinero acumulado. */
interface RepositorioAcumulado
{
    /** Un registro por mes con presupuesto: anio, mes, ingreso_total y gastado. */
    public function presupuestosConGasto(int $usuarioId): array;

    /** Aportes a metas agrupados por mes (sin contar metas canceladas): anio, mes, aportado. */
    public function aportesPorMes(int $usuarioId): array;
}
