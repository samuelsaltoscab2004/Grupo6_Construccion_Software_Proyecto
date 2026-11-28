<?php
declare(strict_types=1);

namespace App\Servicio;

use App\Dominio\CalculadoraAcumulado;
use App\Dominio\Reloj;
use App\Repositorio\RepositorioAcumulado;

/** Dinero acumulado: lo que va sobrando mes a mes, descontando lo aportado a metas. */
class AcumuladoServicio
{
    public function __construct(
        private readonly RepositorioAcumulado $repositorio,
        private readonly CalculadoraAcumulado $calculadora,
        private readonly Reloj $reloj
    ) {
    }

    public function resumen(int $usuarioId): array
    {
        $hoy = $this->reloj->hoy();
        return $this->calculadora->calcular(
            $this->repositorio->presupuestosConGasto($usuarioId),
            $this->repositorio->aportesPorMes($usuarioId),
            (int) $hoy->format('Y'),
            (int) $hoy->format('n')
        );
    }
}
