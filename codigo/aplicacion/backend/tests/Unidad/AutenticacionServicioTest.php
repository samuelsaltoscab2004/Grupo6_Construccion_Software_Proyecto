<?php
declare(strict_types=1);

namespace Pruebas\Unidad;

use App\Dominio\Temas;
use App\Excepcion\ExcepcionNoAutenticado;
use App\Excepcion\ExcepcionReglaNegocio;
use App\Excepcion\ExcepcionValidacion;
use App\Infraestructura\Jwt;
use App\Repositorio\RepositorioUsuarios;
use App\Servicio\AutenticacionServicio;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class AutenticacionServicioTest extends TestCase
{
    private RepositorioUsuarios&MockObject $usuarios;
    private AutenticacionServicio $servicio;

    protected function setUp(): void
    {
        $this->usuarios = $this->createMock(RepositorioUsuarios::class);
        $this->servicio = new AutenticacionServicio($this->usuarios, new Jwt('secreto-de-prueba'));
    }

    public function test_registrar_crea_el_usuario_con_el_tema_predeterminado_y_devuelve_token(): void
    {
        $this->usuarios->method('buscarPorCorreo')->willReturn(null);
        $this->usuarios->expects($this->once())->method('crear')
            ->with('Ana Pérez', 'ana@correo.com', $this->callback(fn (string $hash) => password_verify('ClaveSegura1', $hash)))
            ->willReturn(5);

        $r = $this->servicio->registrar(['nombre' => 'Ana Pérez', 'correo' => 'ANA@correo.com', 'contrasena' => 'ClaveSegura1']);

        $this->assertSame(5, $r['usuario']['id']);
        $this->assertSame('esmeralda', $r['usuario']['tema_paleta']);
        $this->assertSame('sistema', $r['usuario']['tema_modo']);
        $this->assertNotEmpty($r['token']);
        $this->assertArrayNotHasKey('contrasena_hash', $r['usuario']);
    }

    public function test_registrar_rechaza_un_correo_repetido(): void
    {
        $this->usuarios->method('buscarPorCorreo')->willReturn(['id' => 1]);

        try {
            $this->servicio->registrar(['nombre' => 'Ana', 'correo' => 'ana@correo.com', 'contrasena' => 'ClaveSegura1']);
            $this->fail('Debio rechazar el correo repetido');
        } catch (ExcepcionReglaNegocio $e) {
            $this->assertSame('CORREO_DUPLICADO', $e->codigoError());
        }
    }

    public function test_ingresar_con_clave_incorrecta_no_revela_si_el_correo_existe(): void
    {
        $this->usuarios->method('buscarPorCorreo')->willReturn([
            'id' => 1, 'nombre' => 'Ana', 'correo' => 'ana@correo.com', 'contrasena_hash' => password_hash('OtraClave123', PASSWORD_DEFAULT),
        ]);

        $this->expectException(ExcepcionNoAutenticado::class);
        $this->expectExceptionMessage('Correo o contraseña incorrectos.');
        $this->servicio->ingresar(['correo' => 'ana@correo.com', 'contrasena' => 'ClaveSegura1']);
    }

    public function test_ingresar_devuelve_las_preferencias_guardadas(): void
    {
        $this->usuarios->method('buscarPorCorreo')->willReturn([
            'id' => 2, 'nombre' => 'Luis', 'correo' => 'luis@correo.com', 'contrasena_hash' => password_hash('ClaveSegura1', PASSWORD_DEFAULT),
            'tema_paleta' => 'zafiro', 'tema_modo' => 'oscuro',
        ]);

        $r = $this->servicio->ingresar(['correo' => 'luis@correo.com', 'contrasena' => 'ClaveSegura1']);

        $this->assertSame('zafiro', $r['usuario']['tema_paleta']);
        $this->assertSame('oscuro', $r['usuario']['tema_modo']);
    }

    public function test_guarda_paleta_y_modo(): void
    {
        $this->usuarios->method('buscarPorId')->willReturn(['id' => 2, 'tema_paleta' => 'esmeralda', 'tema_modo' => 'sistema']);
        $this->usuarios->expects($this->once())->method('actualizarTema')->with(2, 'onix', 'oscuro');

        $r = $this->servicio->actualizarPreferencias(2, ['tema_paleta' => 'onix', 'tema_modo' => 'oscuro']);

        $this->assertSame(['tema_paleta' => 'onix', 'tema_modo' => 'oscuro'], $r);
    }

    public function test_enviar_solo_el_modo_conserva_la_paleta_actual(): void
    {
        $this->usuarios->method('buscarPorId')->willReturn(['id' => 2, 'tema_paleta' => 'borgona', 'tema_modo' => 'sistema']);
        $this->usuarios->expects($this->once())->method('actualizarTema')->with(2, 'borgona', 'claro');

        $this->servicio->actualizarPreferencias(2, ['tema_modo' => 'claro']);
    }

    public function test_rechaza_una_paleta_inexistente(): void
    {
        $this->usuarios->expects($this->never())->method('actualizarTema');

        try {
            $this->servicio->actualizarPreferencias(2, ['tema_paleta' => 'fosforescente']);
            $this->fail('Debio rechazar la paleta');
        } catch (ExcepcionValidacion $e) {
            $this->assertArrayHasKey('tema_paleta', $e->detalles());
        }
    }

    public function test_exige_enviar_al_menos_un_campo(): void
    {
        $this->expectException(ExcepcionValidacion::class);
        $this->servicio->actualizarPreferencias(2, []);
    }

    public function test_hay_al_menos_diez_paletas_y_tres_modos(): void
    {
        $this->assertGreaterThanOrEqual(10, count(Temas::PALETAS));
        $this->assertContains(Temas::PALETA_PREDETERMINADA, Temas::PALETAS);
        $this->assertSame(['claro', 'oscuro', 'sistema'], Temas::MODOS);
    }
}
