<?php
declare(strict_types=1);

namespace Pruebas\Unidad;

use App\Dominio\Validador;
use App\Excepcion\ExcepcionValidacion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidadorTest extends TestCase
{
    public function test_acepta_datos_correctos_y_normaliza_valores(): void
    {
        $v = new Validador(['nombre' => '  Ana  ', 'correo' => 'ANA@Correo.com', 'monto' => '45.678']);

        $this->assertSame('Ana', $v->texto('nombre', 2, 20));
        $this->assertSame('ana@correo.com', $v->correo('correo'));
        $this->assertSame(45.68, $v->monto('monto'));
        $this->assertFalse($v->hayErrores());
    }

    #[DataProvider('montosInvalidos')]
    public function test_rechaza_montos_invalidos(mixed $valor): void
    {
        $v = new Validador(['monto' => $valor]);

        $this->assertNull($v->monto('monto'));
        $this->assertTrue($v->hayErrores());
    }

    public static function montosInvalidos(): array
    {
        return [['abc'], [0], [-5], [true], [1e15], ['']];
    }

    public function test_cero_es_valido_cuando_se_permite(): void
    {
        $v = new Validador(['ingreso' => 0]);

        $this->assertSame(0.0, $v->monto('ingreso', true));
        $this->assertFalse($v->hayErrores());
    }

    public function test_acumula_todos_los_errores_antes_de_lanzar(): void
    {
        $v = new Validador(['correo' => 'no-es-correo']);
        $v->texto('nombre');
        $v->correo('correo');
        $v->monto('monto');

        try {
            $v->validar();
            $this->fail('Debio lanzar ExcepcionValidacion');
        } catch (ExcepcionValidacion $e) {
            $this->assertCount(3, $e->detalles());
            $this->assertArrayHasKey('nombre', $e->detalles());
            $this->assertSame('VALIDACION', $e->codigoError());
        }
    }

    public function test_fecha_exige_formato_y_existir_en_el_calendario(): void
    {
        $this->assertSame('2026-02-28', (new Validador(['f' => '2026-02-28']))->fecha('f'));
        $this->assertNull((new Validador(['f' => '2026-02-30']))->fecha('f'));
        $this->assertNull((new Validador(['f' => '28/02/2026']))->fecha('f'));
    }

    public function test_periodo_rechaza_mes_fuera_de_rango(): void
    {
        $this->expectException(ExcepcionValidacion::class);
        Validador::periodo(2026, 13);
    }

    public function test_entero_respeta_rango(): void
    {
        $this->assertSame(12, (new Validador(['m' => '12']))->entero('m', 1, 600));
        $this->assertNull((new Validador(['m' => 0]))->entero('m', 1, 600));
        $this->assertNull((new Validador(['m' => 2.5]))->entero('m', 1, 600));
    }
}
