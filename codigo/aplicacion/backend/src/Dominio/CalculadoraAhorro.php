<?php
declare(strict_types=1);

namespace App\Dominio;

use App\Excepcion\ExcepcionValidacion;
use DateTimeImmutable;

/**
 * Calcula cuanto debe ahorrar el usuario para llegar a su meta a tiempo.
 * Es logica pura (sin base de datos), por eso es facil de probar.
 */
final class CalculadoraAhorro
{
    /**
     * @return array{monto_a_ahorrar:float,meses:int,dias:int,cuota_mensual:float,cuota_semanal:float,cuota_diaria:float,fecha_inicio:string,fecha_objetivo:string}
     */
    public function calcular(
        float $montoObjetivo,
        float $montoInicial,
        DateTimeImmutable $hoy,
        DateTimeImmutable $fechaObjetivo
    ): array {
        if ($montoInicial >= $montoObjetivo) {
            throw new ExcepcionValidacion(['monto_inicial' => 'Debe ser menor que el monto objetivo.']);
        }
        if ($fechaObjetivo <= $hoy) {
            throw new ExcepcionValidacion(['fecha_objetivo' => 'Debe ser una fecha futura.']);
        }

        $montoAAhorrar = Dinero::redondear($montoObjetivo - $montoInicial);
        $meses = $this->mesesHasta($hoy, $fechaObjetivo);
        $dias = (int) $hoy->diff($fechaObjetivo)->days;
        $semanas = max(1, (int) ceil($dias / 7));

        return [
            'monto_a_ahorrar' => $montoAAhorrar,
            'meses'           => $meses,
            'dias'            => $dias,
            'cuota_mensual'   => Dinero::redondear($montoAAhorrar / $meses),
            'cuota_semanal'   => Dinero::redondear($montoAAhorrar / $semanas),
            'cuota_diaria'    => Dinero::redondear($montoAAhorrar / max(1, $dias)),
            'fecha_inicio'    => $hoy->format('Y-m-d'),
            'fecha_objetivo'  => $fechaObjetivo->format('Y-m-d'),
        ];
    }

    /** Meses completos hasta la fecha; un mes parcial cuenta como mes entero (minimo 1). */
    public function mesesHasta(DateTimeImmutable $desde, DateTimeImmutable $hasta): int
    {
        $diferencia = $desde->diff($hasta);
        $meses = $diferencia->y * 12 + $diferencia->m + ($diferencia->d > 0 ? 1 : 0);
        return max(1, $meses);
    }
}
