<?php
declare(strict_types=1);

namespace Pruebas\Unidad;

use App\Dominio\CalculadoraAhorro;
use App\Excepcion\ExcepcionValidacion;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CalculadoraAhorroTest extends TestCase
{
    private CalculadoraAhorro $calculadora;
    private DateTimeImmutable $hoy;

    protected function setUp(): void
    {
        $this->calculadora = new CalculadoraAhorro();
        $this->hoy = new DateTimeImmutable('2026-11-28');
    }

    public function test_calcula_la_cuota_mensual_para_un_anio(): void
    {
        $r = $this->calculadora->calcular(6000, 600, $this->hoy, new DateTimeImmutable('2027-11-28'));

        $this->assertSame(5400.0, $r['monto_a_ahorrar']);
        $this->assertSame(12, $r['meses']);
        $this->assertSame(450.0, $r['cuota_mensual']);
        $this->assertSame('2027-11-28', $r['fecha_objetivo']);
        $this->assertGreaterThan(0, $r['cuota_diaria']);
        $this->assertLessThan($r['cuota_mensual'], $r['cuota_semanal']);
    }

    #[DataProvider('plazos')]
    public function test_un_mes_parcial_cuenta_como_mes_completo(string $fecha, int $mesesEsperados): void
    {
        $this->assertSame($mesesEsperados, $this->calculadora->mesesHasta($this->hoy, new DateTimeImmutable($fecha)));
    }

    public static function plazos(): array
    {
        return [
            'una semana'        => ['2026-12-05', 1],
            'justo un mes'      => ['2026-12-28', 1],
            'un mes y un dia'   => ['2026-12-29', 2],
            'seis meses'        => ['2027-05-28', 6],
            'dos anios'         => ['2028-11-28', 24],
        ];
    }

    public function test_rechaza_monto_inicial_mayor_o_igual_al_objetivo(): void
    {
        $this->expectException(ExcepcionValidacion::class);
        $this->calculadora->calcular(1000, 1000, $this->hoy, new DateTimeImmutable('2027-01-28'));
    }

    public function test_rechaza_fecha_objetivo_pasada(): void
    {
        try {
            $this->calculadora->calcular(1000, 0, $this->hoy, new DateTimeImmutable('2026-11-01'));
            $this->fail('Debio lanzar ExcepcionValidacion');
        } catch (ExcepcionValidacion $e) {
            $this->assertArrayHasKey('fecha_objetivo', $e->detalles());
            $this->assertSame(422, $e->estadoHttp());
        }
    }

    public function test_redondea_a_dos_decimales(): void
    {
        $r = $this->calculadora->calcular(1000, 0, $this->hoy, new DateTimeImmutable('2027-02-28'));

        $this->assertSame(3, $r['meses']);
        $this->assertEqualsWithDelta(333.33, $r['cuota_mensual'], 0.001);
    }
}
