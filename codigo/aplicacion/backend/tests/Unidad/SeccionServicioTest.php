<?php
declare(strict_types=1);

namespace Pruebas\Unidad;

use App\Excepcion\ExcepcionNoEncontrado;
use App\Excepcion\ExcepcionReglaNegocio;
use App\Repositorio\RepositorioCatalogo;
use App\Repositorio\RepositorioPresupuestos;
use App\Repositorio\RepositorioSecciones;
use App\Servicio\PlanServicio;
use App\Servicio\SeccionServicio;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class SeccionServicioTest extends TestCase
{
    private RepositorioSecciones&MockObject $secciones;
    private RepositorioPresupuestos&MockObject $presupuestos;
    private PlanServicio&MockObject $planes;
    private SeccionServicio $servicio;

    protected function setUp(): void
    {
        $this->secciones = $this->createMock(RepositorioSecciones::class);
        $this->presupuestos = $this->createMock(RepositorioPresupuestos::class);
        $this->planes = $this->createMock(PlanServicio::class);
        $this->servicio = new SeccionServicio(
            $this->secciones,
            $this->presupuestos,
            $this->createMock(RepositorioCatalogo::class),
            $this->planes,
            new TransaccionNula()
        );
        $this->presupuestos->method('buscar')->willReturn(['id' => 10, 'limite_gasto' => '1000.00', 'ingreso_total' => '2000.00']);
    }

    private function conPlan(?int $maximo): void
    {
        $this->planes->method('planDe')->willReturn(['codigo' => 'x', 'nombre' => 'Gratuito', 'max_secciones' => $maximo]);
    }

    public function test_plan_gratuito_no_permite_una_sexta_seccion(): void
    {
        $this->conPlan(5);
        $this->secciones->method('contar')->willReturn(5);
        $this->secciones->expects($this->never())->method('crear');

        try {
            $this->servicio->crear(1, 2026, 11, ['nombre' => 'Mascotas', 'monto_limite' => 50]);
            $this->fail('Debio rechazar la sexta seccion');
        } catch (ExcepcionReglaNegocio $e) {
            $this->assertSame('LIMITE_PLAN_SECCIONES', $e->codigoError());
            $this->assertSame(403, $e->estadoHttp());
        }
    }

    public function test_plan_ilimitado_permite_mas_de_cinco_secciones(): void
    {
        $this->conPlan(null);
        $this->secciones->method('contar')->willReturn(12);
        $this->secciones->method('sumaLimites')->willReturn(100.0);
        $this->secciones->method('existeNombre')->willReturn(false);
        $this->secciones->expects($this->once())->method('crear')->with(10, null, 'Mascotas', 50.0)->willReturn(77);
        $this->secciones->method('buscarDeUsuario')->willReturn(
            ['id' => 77, 'nombre' => 'Mascotas', 'monto_limite' => '50.00', 'gastado' => '0', 'catalogo_seccion_id' => null]
        );

        $resultado = $this->servicio->crear(1, 2026, 11, ['nombre' => 'Mascotas', 'monto_limite' => 50]);

        $this->assertSame(77, $resultado['id']);
        $this->assertSame('normal', $resultado['estado']);
        $this->assertSame(50.0, $resultado['disponible']);
    }

    public function test_la_suma_de_secciones_no_puede_superar_el_limite_mensual(): void
    {
        $this->conPlan(5);
        $this->secciones->method('contar')->willReturn(2);
        $this->secciones->method('existeNombre')->willReturn(false);
        $this->secciones->method('sumaLimites')->willReturn(950.0);

        $this->expectException(ExcepcionReglaNegocio::class);
        $this->expectExceptionMessage('Solo te quedan 50.00');
        $this->servicio->crear(1, 2026, 11, ['nombre' => 'Ocio', 'monto_limite' => 100]);
    }

    public function test_rechaza_nombre_repetido_en_el_mismo_mes(): void
    {
        $this->conPlan(5);
        $this->secciones->method('contar')->willReturn(1);
        $this->secciones->method('existeNombre')->willReturn(true);

        try {
            $this->servicio->crear(1, 2026, 11, ['nombre' => 'Comida', 'monto_limite' => 100]);
            $this->fail('Debio rechazar el duplicado');
        } catch (ExcepcionReglaNegocio $e) {
            $this->assertSame('SECCION_DUPLICADA', $e->codigoError());
        }
    }

    public function test_eliminar_una_seccion_ajena_da_no_encontrado(): void
    {
        $this->secciones->method('buscarDeUsuario')->willReturn(null);
        $this->secciones->expects($this->never())->method('eliminar');

        $this->expectException(ExcepcionNoEncontrado::class);
        $this->servicio->eliminar(1, 999);
    }
}
