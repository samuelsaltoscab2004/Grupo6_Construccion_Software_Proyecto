<?php
declare(strict_types=1);

namespace Pruebas\Unidad;

use App\Dominio\CalculadoraAcumulado;
use PHPUnit\Framework\TestCase;

final class CalculadoraAcumuladoTest extends TestCase
{
    private CalculadoraAcumulado $calculadora;

    protected function setUp(): void
    {
        $this->calculadora = new CalculadoraAcumulado();
    }

    private function mes(int $anio, int $mes, float $ingreso, float $gastado): array
    {
        return ['anio' => $anio, 'mes' => $mes, 'ingreso_total' => $ingreso, 'gastado' => $gastado];
    }

    public function test_cinco_meses_ganando_550_y_gastando_200_acumulan_1750(): void
    {
        $presupuestos = [];
        foreach ([7, 8, 9, 10, 11] as $mes) {
            $presupuestos[] = $this->mes(2026, $mes, 550, 200);
        }

        $r = $this->calculadora->calcular($presupuestos, [], 2026, 11);

        $this->assertSame(1750.0, $r['acumulado_total']);
        $this->assertCount(5, $r['meses']);
        $this->assertSame(350.0, $r['meses'][0]['sobrante']);
        $this->assertSame([350.0, 700.0, 1050.0, 1400.0, 1750.0], array_column($r['meses'], 'acumulado'));
        $this->assertSame(2750.0, $r['total_ingresos']);
        $this->assertSame(1000.0, $r['total_gastos']);
        $this->assertSame(350.0, $r['promedio_sobrante_mensual']);
    }

    public function test_lo_aportado_a_metas_se_descuenta_del_acumulado(): void
    {
        $presupuestos = [$this->mes(2026, 10, 550, 200), $this->mes(2026, 11, 550, 200)];
        $aportes = [['anio' => 2026, 'mes' => 11, 'aportado' => 300]];

        $r = $this->calculadora->calcular($presupuestos, $aportes, 2026, 11);

        $this->assertSame(300.0, $r['total_aportado_a_metas']);
        $this->assertSame(50.0, $r['meses'][1]['sobrante']);      // 550 - 200 - 300
        $this->assertSame(400.0, $r['acumulado_total']);          // 350 + 50
        // El promedio es antes de apartar dinero a metas.
        $this->assertSame(350.0, $r['promedio_sobrante_mensual']);
    }

    public function test_un_mes_con_gasto_mayor_al_ingreso_resta_del_acumulado(): void
    {
        $r = $this->calculadora->calcular(
            [$this->mes(2026, 9, 500, 200), $this->mes(2026, 10, 500, 650)],
            [],
            2026,
            10
        );

        $this->assertSame(-150.0, $r['meses'][1]['sobrante']);
        $this->assertSame(150.0, $r['acumulado_total']);
    }

    public function test_los_meses_futuros_no_cuentan(): void
    {
        $r = $this->calculadora->calcular(
            [$this->mes(2026, 11, 550, 200), $this->mes(2026, 12, 550, 0), $this->mes(2027, 1, 550, 0)],
            [['anio' => 2026, 'mes' => 12, 'aportado' => 100]],
            2026,
            11
        );

        $this->assertCount(1, $r['meses']);
        $this->assertSame(350.0, $r['acumulado_total']);
        $this->assertSame(0.0, $r['total_aportado_a_metas']);
    }

    public function test_un_aporte_en_un_mes_sin_presupuesto_aparece_y_resta(): void
    {
        $r = $this->calculadora->calcular([$this->mes(2026, 10, 400, 100)], [['anio' => 2026, 'mes' => 11, 'aportado' => 80]], 2026, 11);

        $this->assertCount(2, $r['meses']);
        $this->assertSame(-80.0, $r['meses'][1]['sobrante']);
        $this->assertSame(220.0, $r['acumulado_total']);
        $this->assertSame(1, $r['meses_con_presupuesto']);
    }

    public function test_los_meses_se_ordenan_cronologicamente_aunque_lleguen_desordenados(): void
    {
        $r = $this->calculadora->calcular(
            [$this->mes(2026, 3, 100, 0), $this->mes(2025, 12, 100, 0), $this->mes(2026, 1, 100, 0)],
            [],
            2026,
            6
        );

        $this->assertSame([[2025, 12], [2026, 1], [2026, 3]], array_map(fn ($m) => [$m['anio'], $m['mes']], $r['meses']));
    }

    public function test_sin_datos_todo_es_cero(): void
    {
        $r = $this->calculadora->calcular([], [], 2026, 11);

        $this->assertSame(0.0, $r['acumulado_total']);
        $this->assertSame(0.0, $r['promedio_sobrante_mensual']);
        $this->assertEmpty($r['meses']);
    }
}
