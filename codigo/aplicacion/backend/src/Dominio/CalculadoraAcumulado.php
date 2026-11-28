<?php
declare(strict_types=1);

namespace App\Dominio;

/**
 * Calcula el dinero acumulado mes a mes.
 *
 *   sobrante del mes = ingreso del mes - gastos del mes - aportes a metas de ese mes
 *   acumulado        = suma de los sobrantes hasta ese mes
 *
 * Solo cuentan los meses hasta el actual (no se acumula dinero que aun no se gana).
 * Es logica pura, sin base de datos.
 */
final class CalculadoraAcumulado
{
    /**
     * @param list<array{anio:int|string,mes:int|string,ingreso_total:float|int|string,gastado:float|int|string}> $presupuestos
     * @param list<array{anio:int|string,mes:int|string,aportado:float|int|string}> $aportes
     * @return array<string,mixed>
     */
    public function calcular(array $presupuestos, array $aportes, int $anioActual, int $mesActual): array
    {
        $limite = $anioActual * 12 + $mesActual;
        $meses = [];

        foreach ($presupuestos as $fila) {
            $clave = (int) $fila['anio'] * 12 + (int) $fila['mes'];
            if ($clave > $limite) {
                continue;
            }
            $meses[$clave] = $this->mesVacio((int) $fila['anio'], (int) $fila['mes']);
            $meses[$clave]['ingreso_total'] = Dinero::redondear($fila['ingreso_total']);
            $meses[$clave]['total_gastado'] = Dinero::redondear($fila['gastado']);
            $meses[$clave]['con_presupuesto'] = true;
        }

        foreach ($aportes as $fila) {
            $clave = (int) $fila['anio'] * 12 + (int) $fila['mes'];
            if ($clave > $limite) {
                continue;
            }
            $meses[$clave] ??= $this->mesVacio((int) $fila['anio'], (int) $fila['mes']);
            $meses[$clave]['total_aportado'] = Dinero::redondear($meses[$clave]['total_aportado'] + (float) $fila['aportado']);
        }

        ksort($meses);

        $acumulado = 0.0;
        $totalIngresos = $totalGastos = $totalAportado = 0.0;
        $mesesConPresupuesto = 0;
        foreach ($meses as &$mes) {
            $mes['sobrante'] = Dinero::redondear($mes['ingreso_total'] - $mes['total_gastado'] - $mes['total_aportado']);
            $acumulado = Dinero::redondear($acumulado + $mes['sobrante']);
            $mes['acumulado'] = $acumulado;

            $totalIngresos += $mes['ingreso_total'];
            $totalGastos += $mes['total_gastado'];
            $totalAportado += $mes['total_aportado'];
            $mesesConPresupuesto += $mes['con_presupuesto'] ? 1 : 0;
            unset($mes['con_presupuesto']);
        }
        unset($mes);

        return [
            'acumulado_total'           => $acumulado,
            'total_ingresos'            => Dinero::redondear($totalIngresos),
            'total_gastos'              => Dinero::redondear($totalGastos),
            'total_aportado_a_metas'    => Dinero::redondear($totalAportado),
            'meses_con_presupuesto'     => $mesesConPresupuesto,
            // Lo que sobra por mes antes de apartar dinero a metas.
            'promedio_sobrante_mensual' => $mesesConPresupuesto > 0
                ? Dinero::redondear(($totalIngresos - $totalGastos) / $mesesConPresupuesto)
                : 0.0,
            'meses'                     => array_values($meses),
        ];
    }

    private function mesVacio(int $anio, int $mes): array
    {
        return [
            'anio' => $anio, 'mes' => $mes,
            'ingreso_total' => 0.0, 'total_gastado' => 0.0, 'total_aportado' => 0.0,
            'con_presupuesto' => false,
        ];
    }
}
