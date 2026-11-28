<?php
declare(strict_types=1);

namespace Pruebas\Unidad;

use App\Dominio\Reloj;
use App\Excepcion\ExcepcionValidacion;
use App\Repositorio\RepositorioPlanes;
use App\Servicio\PlanServicio;
use DateTimeImmutable;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class PlanServicioTest extends TestCase
{
    private RepositorioPlanes&MockObject $planes;
    private PlanServicio $servicio;

    private const MENSUAL = [
        'id' => 2, 'codigo' => 'mensual', 'nombre' => 'Mensual', 'descripcion' => 'Secciones ilimitadas',
        'precio' => '4.99', 'duracion_dias' => 30, 'max_secciones' => null,
    ];

    protected function setUp(): void
    {
        $reloj = $this->createMock(Reloj::class);
        $reloj->method('hoy')->willReturn(new DateTimeImmutable('2026-11-28'));
        $this->planes = $this->createMock(RepositorioPlanes::class);
        $this->servicio = new PlanServicio($this->planes, $reloj);
    }

    public function test_contratar_el_plan_mensual_vence_a_los_30_dias_y_cancela_el_anterior(): void
    {
        $this->planes->method('buscarPorCodigo')->willReturn(self::MENSUAL);
        $this->planes->expects($this->once())->method('cancelarActivas')->with(7);
        $this->planes->expects($this->once())->method('crearSuscripcion')->with(7, 2, '2026-11-28', '2026-12-28', 4.99);
        $this->planes->method('vigenteDeUsuario')->willReturn(self::MENSUAL + ['suscripcion_fin' => '2026-12-28']);

        $r = $this->servicio->contratar(7, ['plan' => 'mensual']);

        $this->assertStringContainsString('simulado', $r['mensaje']);
        $this->assertSame('mensual', $r['plan']['codigo']);
        $this->assertNull($r['plan']['max_secciones']);
        $this->assertSame('2026-12-28', $r['plan']['vence_el']);
    }

    public function test_el_plan_gratuito_no_se_contrata(): void
    {
        $this->planes->method('buscarPorCodigo')->willReturn(['id' => 1, 'codigo' => 'gratuito'] + self::MENSUAL);
        $this->planes->expects($this->never())->method('crearSuscripcion');

        $this->expectException(ExcepcionValidacion::class);
        $this->servicio->contratar(7, ['plan' => 'gratuito']);
    }

    public function test_un_plan_inexistente_es_invalido(): void
    {
        $this->planes->method('buscarPorCodigo')->willReturn(null);

        try {
            $this->servicio->contratar(7, ['plan' => 'platino']);
            $this->fail('Debio rechazar el plan');
        } catch (ExcepcionValidacion $e) {
            $this->assertArrayHasKey('plan', $e->detalles());
        }
    }

    public function test_sin_suscripcion_el_usuario_tiene_el_plan_gratuito_con_5_secciones(): void
    {
        $this->planes->method('vigenteDeUsuario')->willReturn([
            'id' => 1, 'codigo' => 'gratuito', 'nombre' => 'Gratuito', 'descripcion' => 'Hasta 5 secciones',
            'precio' => '0.00', 'duracion_dias' => null, 'max_secciones' => 5, 'suscripcion_fin' => null,
        ]);

        $plan = $this->servicio->planDe(7);

        $this->assertSame('gratuito', $plan['codigo']);
        $this->assertSame(5, $plan['max_secciones']);
        $this->assertSame(0.0, $plan['precio']);
        $this->assertNull($plan['vence_el']);
    }
}
