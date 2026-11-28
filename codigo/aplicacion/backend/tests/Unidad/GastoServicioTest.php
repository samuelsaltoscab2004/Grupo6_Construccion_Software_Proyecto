<?php
declare(strict_types=1);

namespace Pruebas\Unidad;

use App\Dominio\Reloj;
use App\Excepcion\ExcepcionNoEncontrado;
use App\Excepcion\ExcepcionValidacion;
use App\Repositorio\RepositorioGastos;
use App\Repositorio\RepositorioSecciones;
use App\Servicio\GastoServicio;
use DateTimeImmutable;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class GastoServicioTest extends TestCase
{
    private RepositorioGastos&MockObject $gastos;
    private RepositorioSecciones&MockObject $secciones;
    private GastoServicio $servicio;

    protected function setUp(): void
    {
        $reloj = $this->createMock(Reloj::class);
        $reloj->method('hoy')->willReturn(new DateTimeImmutable('2026-11-15'));
        $this->gastos = $this->createMock(RepositorioGastos::class);
        $this->secciones = $this->createMock(RepositorioSecciones::class);
        $this->servicio = new GastoServicio($this->gastos, $this->secciones, $reloj);
    }

    private function seccion(string $gastado): array
    {
        return [
            'id' => 3, 'presupuesto_id' => 10, 'nombre' => 'Servicios básicos', 'monto_limite' => '100.00',
            'gastado' => $gastado, 'anio' => 2026, 'mes' => 11, 'limite_gasto' => '1000.00', 'ingreso_total' => '2000.00',
        ];
    }

    public function test_registra_un_gasto_sin_advertencias_si_esta_dentro_del_limite(): void
    {
        $this->secciones->method('buscarDeUsuario')->willReturn($this->seccion('20.00'));
        $this->gastos->method('totalDelPresupuesto')->willReturn(70.0);
        $this->gastos->expects($this->once())->method('crear')->with(3, 'Luz', 45.5, '2026-11-15')->willReturn(1);

        $r = $this->servicio->crear(1, 3, ['descripcion' => 'Luz', 'monto' => 45.5]);

        $this->assertSame(1, $r['gasto']['id']);
        $this->assertSame('2026-11-15', $r['gasto']['fecha']);
        $this->assertEmpty($r['advertencias']);
    }

    public function test_avisa_cuando_supera_el_limite_de_la_seccion_pero_lo_guarda(): void
    {
        $this->secciones->method('buscarDeUsuario')->willReturn($this->seccion('90.00'));
        $this->gastos->method('totalDelPresupuesto')->willReturn(130.0);
        $this->gastos->expects($this->once())->method('crear')->willReturn(2);

        $r = $this->servicio->crear(1, 3, ['descripcion' => 'Internet', 'monto' => 40]);

        $this->assertCount(1, $r['advertencias']);
        $this->assertStringContainsString('Servicios básicos', $r['advertencias'][0]);
    }

    public function test_avisa_cuando_supera_el_limite_mensual_y_el_ingreso(): void
    {
        $this->secciones->method('buscarDeUsuario')->willReturn($this->seccion('10.00'));
        $this->gastos->method('totalDelPresupuesto')->willReturn(2100.0);
        $this->gastos->method('crear')->willReturn(3);

        $r = $this->servicio->crear(1, 3, ['descripcion' => 'Laptop', 'monto' => 90]);

        $this->assertCount(2, $r['advertencias']);
        $this->assertStringContainsString('límite de gasto mensual', $r['advertencias'][0]);
        $this->assertStringContainsString('más de lo que ingresaste', $r['advertencias'][1]);
    }

    public function test_la_fecha_debe_estar_dentro_del_mes_de_la_seccion(): void
    {
        $this->secciones->method('buscarDeUsuario')->willReturn($this->seccion('0'));
        $this->gastos->expects($this->never())->method('crear');

        try {
            $this->servicio->crear(1, 3, ['descripcion' => 'Agua', 'monto' => 20, 'fecha' => '2026-12-02']);
            $this->fail('Debio rechazar la fecha');
        } catch (ExcepcionValidacion $e) {
            $this->assertArrayHasKey('fecha', $e->detalles());
        }
    }

    public function test_no_se_puede_registrar_gasto_en_seccion_ajena(): void
    {
        $this->secciones->method('buscarDeUsuario')->willReturn(null);

        $this->expectException(ExcepcionNoEncontrado::class);
        $this->servicio->crear(1, 999, ['descripcion' => 'Luz', 'monto' => 10]);
    }

    public function test_monto_negativo_es_invalido(): void
    {
        $this->secciones->method('buscarDeUsuario')->willReturn($this->seccion('0'));

        $this->expectException(ExcepcionValidacion::class);
        $this->servicio->crear(1, 3, ['descripcion' => 'Luz', 'monto' => -5]);
    }
}
