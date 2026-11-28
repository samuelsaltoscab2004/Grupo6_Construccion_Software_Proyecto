<?php
declare(strict_types=1);

namespace Pruebas\Unidad;

use App\Excepcion\ExcepcionNoEncontrado;
use App\Excepcion\ExcepcionReglaNegocio;
use App\Excepcion\ExcepcionValidacion;
use App\Repositorio\RepositorioPresupuestos;
use App\Repositorio\RepositorioSecciones;
use App\Servicio\PlanServicio;
use App\Servicio\PresupuestoServicio;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class PresupuestoServicioTest extends TestCase
{
    private RepositorioPresupuestos&MockObject $presupuestos;
    private RepositorioSecciones&MockObject $secciones;
    private PlanServicio&MockObject $planes;
    private PresupuestoServicio $servicio;

    protected function setUp(): void
    {
        $this->presupuestos = $this->createMock(RepositorioPresupuestos::class);
        $this->secciones = $this->createMock(RepositorioSecciones::class);
        $this->planes = $this->createMock(PlanServicio::class);
        $this->planes->method('planDe')->willReturn(['codigo' => 'gratuito', 'nombre' => 'Gratuito', 'max_secciones' => 5]);
        $this->servicio = new PresupuestoServicio($this->presupuestos, $this->secciones, $this->planes);
    }

    private function mes(string $ingreso, string $limite): array
    {
        return ['id' => 3, 'ingreso_total' => $ingreso, 'limite_gasto' => $limite];
    }

    private function seccion(string $limite, string $gastado): array
    {
        return ['id' => 1, 'catalogo_seccion_id' => null, 'nombre' => 'Comida', 'monto_limite' => $limite, 'gastado' => $gastado];
    }

    public function test_el_limite_de_gasto_no_puede_superar_el_ingreso(): void
    {
        $this->presupuestos->expects($this->never())->method('guardar');

        try {
            $this->servicio->definir(1, 2026, 11, ['ingreso_total' => 1000, 'limite_gasto' => 1200]);
            $this->fail('Debio rechazar el limite');
        } catch (ExcepcionValidacion $e) {
            $this->assertArrayHasKey('limite_gasto', $e->detalles());
        }
    }

    public function test_no_se_puede_bajar_el_limite_por_debajo_de_lo_ya_repartido(): void
    {
        $this->presupuestos->method('buscar')->willReturn($this->mes('1000', '800'));
        $this->secciones->method('sumaLimites')->willReturn(500.0);
        $this->presupuestos->expects($this->never())->method('guardar');

        try {
            $this->servicio->definir(1, 2026, 11, ['ingreso_total' => 1000, 'limite_gasto' => 400]);
            $this->fail('Debio rechazar el limite');
        } catch (ExcepcionReglaNegocio $e) {
            $this->assertSame('LIMITE_MENOR_A_SECCIONES', $e->codigoError());
        }
    }

    public function test_definir_guarda_y_devuelve_el_resumen_calculado(): void
    {
        $this->presupuestos->method('buscar')->willReturn($this->mes('1000', '800'));
        $this->presupuestos->expects($this->once())->method('guardar')->with(1, 2026, 11, 1000.0, 800.0);
        $this->secciones->method('sumaLimites')->willReturn(300.0);
        $this->secciones->method('listarConGasto')->willReturn([$this->seccion('300', '270')]);

        $r = $this->servicio->definir(1, 2026, 11, ['ingreso_total' => 1000, 'limite_gasto' => 800]);

        $this->assertSame(530.0, $r['disponible_para_gastar']);   // 800 - 270
        $this->assertSame(730.0, $r['saldo_del_ingreso']);        // 1000 - 270
        $this->assertSame(200.0, $r['ahorro_estimado']);          // 1000 - 800
        $this->assertSame(500.0, $r['limite_sin_asignar']);       // 800 - 300
        $this->assertSame(33.8, $r['porcentaje_limite_usado']);
        $this->assertFalse($r['supero_limite']);
        $this->assertSame('cerca_del_limite', $r['secciones'][0]['estado']);   // 90 % de su limite
        $this->assertSame(1, $r['plan']['secciones_usadas']);
    }

    public function test_el_resumen_marca_cuando_se_supera_el_limite_del_mes(): void
    {
        $this->presupuestos->method('buscar')->willReturn($this->mes('550', '300'));
        $this->secciones->method('listarConGasto')->willReturn([$this->seccion('300', '350')]);

        $r = $this->servicio->resumen(1, 2026, 11);

        $this->assertTrue($r['supero_limite']);
        $this->assertSame(-50.0, $r['disponible_para_gastar']);
        $this->assertSame('excedida', $r['secciones'][0]['estado']);
    }

    public function test_un_mes_sin_presupuesto_da_no_encontrado(): void
    {
        $this->presupuestos->method('buscar')->willReturn(null);

        $this->expectException(ExcepcionNoEncontrado::class);
        $this->servicio->resumen(1, 2026, 11);
    }

    public function test_rechaza_un_mes_fuera_de_rango(): void
    {
        $this->expectException(ExcepcionValidacion::class);
        $this->servicio->resumen(1, 2026, 13);
    }
}
