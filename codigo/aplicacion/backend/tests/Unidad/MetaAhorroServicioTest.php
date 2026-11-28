<?php
declare(strict_types=1);

namespace Pruebas\Unidad;

use App\Dominio\CalculadoraAhorro;
use App\Dominio\Reloj;
use App\Excepcion\ExcepcionReglaNegocio;
use App\Excepcion\ExcepcionValidacion;
use App\Repositorio\RepositorioMetas;
use App\Servicio\MetaAhorroServicio;
use DateTimeImmutable;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class MetaAhorroServicioTest extends TestCase
{
    private RepositorioMetas&MockObject $metas;
    private MetaAhorroServicio $servicio;

    protected function setUp(): void
    {
        $reloj = $this->createMock(Reloj::class);
        $reloj->method('hoy')->willReturn(new DateTimeImmutable('2026-11-28'));
        $this->metas = $this->createMock(RepositorioMetas::class);
        $this->servicio = new MetaAhorroServicio($this->metas, new CalculadoraAhorro(), $reloj, new TransaccionNula());
    }

    private function datosMeta(array $extra = []): array
    {
        return $extra + [
            'nombre' => 'Viaje a Cusco', 'descripcion' => 'Viaje de cinco dias', 'motivacion' => 'Conocer Machu Picchu',
            'monto_objetivo' => 6000, 'monto_inicial' => 600, 'meses' => 12,
        ];
    }

    private function filaMeta(array $extra = []): array
    {
        return $extra + [
            'id' => 7, 'nombre' => 'Viaje a Cusco', 'descripcion' => 'd', 'motivacion' => 'm',
            'monto_objetivo' => '6000.00', 'monto_inicial' => '600.00', 'fecha_inicio' => '2026-11-28',
            'fecha_objetivo' => '2027-11-28', 'meses_plazo' => 12, 'cuota_mensual' => '450.00',
            'estado' => 'activa', 'aportado' => '0',
        ];
    }

    public function test_simular_devuelve_la_cuota_sin_guardar_nada(): void
    {
        $this->metas->expects($this->never())->method('crear');

        $r = $this->servicio->simular(['monto_objetivo' => 6000, 'monto_inicial' => 600, 'meses' => 12]);

        $this->assertSame(450.0, $r['cuota_mensual']);
        $this->assertSame(12, $r['meses']);
        $this->assertSame('2027-11-28', $r['fecha_objetivo']);
    }

    public function test_simular_exige_meses_o_fecha(): void
    {
        try {
            $this->servicio->simular(['monto_objetivo' => 1000]);
            $this->fail('Debio exigir un plazo');
        } catch (ExcepcionValidacion $e) {
            $this->assertArrayHasKey('meses', $e->detalles());
        }
    }

    public function test_empezar_a_ahorrar_guarda_la_meta_con_la_cuota_calculada(): void
    {
        $this->metas->method('contarActivas')->willReturn(2);
        $this->metas->expects($this->once())->method('crear')->with($this->callback(
            fn (array $d) => $d['usuario_id'] === 5 && $d['cuota_mensual'] === 450.0 && $d['meses_plazo'] === 12
        ))->willReturn(7);
        $this->metas->method('buscarDeUsuario')->willReturn($this->filaMeta());
        $this->metas->method('listarAportes')->willReturn([]);

        $meta = $this->servicio->empezar(5, $this->datosMeta());

        $this->assertSame(7, $meta['id']);
        $this->assertSame(600.0, $meta['ahorrado']);
        $this->assertSame(10.0, $meta['porcentaje']);
        $this->assertSame(12, $meta['meses_restantes']);
    }

    public function test_no_permite_una_cuarta_meta_activa(): void
    {
        $this->metas->method('contarActivas')->willReturn(3);
        $this->metas->expects($this->never())->method('crear');

        try {
            $this->servicio->empezar(5, $this->datosMeta());
            $this->fail('Debio rechazar la cuarta meta');
        } catch (ExcepcionReglaNegocio $e) {
            $this->assertSame('LIMITE_METAS', $e->codigoError());
            $this->assertStringContainsString('3', $e->getMessage());
        }
    }

    public function test_exige_descripcion_y_motivacion(): void
    {
        try {
            $this->servicio->empezar(5, $this->datosMeta(['descripcion' => '', 'motivacion' => '']));
            $this->fail('Debio exigir descripcion y motivacion');
        } catch (ExcepcionValidacion $e) {
            $this->assertArrayHasKey('descripcion', $e->detalles());
            $this->assertArrayHasKey('motivacion', $e->detalles());
        }
    }

    public function test_el_aporte_que_alcanza_el_objetivo_completa_la_meta(): void
    {
        $this->metas->method('buscarDeUsuario')->willReturn($this->filaMeta(['aportado' => '5000.00']));
        $this->metas->method('listarAportes')->willReturn([]);
        $this->metas->expects($this->once())->method('crearAporte');
        $this->metas->expects($this->once())->method('cambiarEstado')->with(7, 'completada');

        $this->servicio->aportar(5, 7, ['monto' => 400]);
    }

    public function test_un_aporte_parcial_no_cambia_el_estado(): void
    {
        $this->metas->method('buscarDeUsuario')->willReturn($this->filaMeta());
        $this->metas->method('listarAportes')->willReturn([]);
        $this->metas->expects($this->never())->method('cambiarEstado');

        $this->servicio->aportar(5, 7, ['monto' => 100]);
    }

    public function test_no_se_puede_aportar_a_una_meta_completada(): void
    {
        $this->metas->method('buscarDeUsuario')->willReturn($this->filaMeta(['estado' => 'completada']));

        $this->expectException(ExcepcionReglaNegocio::class);
        $this->servicio->aportar(5, 7, ['monto' => 100]);
    }
}
