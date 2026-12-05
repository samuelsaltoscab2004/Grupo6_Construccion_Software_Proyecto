<?php
declare(strict_types=1);

namespace Pruebas\Unidad;

use App\Dominio\Reloj;
use App\Dominio\Temas;
use App\Excepcion\ExcepcionNoAutenticado;
use App\Excepcion\ExcepcionNoEncontrado;
use App\Excepcion\ExcepcionReglaNegocio;
use App\Excepcion\ExcepcionValidacion;
use App\Infraestructura\Jwt;
use App\Repositorio\RepositorioUsuarios;
use App\Servicio\AutenticacionServicio;
use DateTimeImmutable;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class AutenticacionServicioTest extends TestCase
{
    private const PREGUNTA = '¿Cuál fue el nombre de tu primera mascota?';
    private const REGISTRO = [
        'nombre' => 'Ana', 'correo' => 'ana@correo.com', 'contrasena' => 'ClaveSegura1',
        'pregunta_seguridad' => self::PREGUNTA, 'respuesta_seguridad' => 'Firulais',
    ];

    private RepositorioUsuarios&MockObject $usuarios;
    private Reloj&MockObject $reloj;
    private AutenticacionServicio $servicio;

    protected function setUp(): void
    {
        $this->usuarios = $this->createMock(RepositorioUsuarios::class);
        $this->reloj = $this->createMock(Reloj::class);
        $this->reloj->method('ahora')->willReturn(new DateTimeImmutable('2026-12-04 10:00:00'));
        $this->servicio = new AutenticacionServicio($this->usuarios, new Jwt('secreto-de-prueba'), $this->reloj);
    }

    public function test_registrar_crea_el_usuario_con_el_tema_predeterminado_y_devuelve_token(): void
    {
        $this->usuarios->method('buscarPorCorreo')->willReturn(null);
        $this->usuarios->expects($this->once())->method('crear')
            ->with(
                'Ana Pérez',
                'ana@correo.com',
                $this->callback(fn (string $hash) => password_verify('ClaveSegura1', $hash)),
                self::PREGUNTA,
                $this->callback(fn (string $hash) => password_verify('firulais', $hash))
            )
            ->willReturn(5);

        $r = $this->servicio->registrar(['nombre' => 'Ana Pérez', 'correo' => 'ANA@correo.com'] + self::REGISTRO);

        $this->assertSame(5, $r['usuario']['id']);
        $this->assertSame('esmeralda', $r['usuario']['tema_paleta']);
        $this->assertSame('sistema', $r['usuario']['tema_modo']);
        $this->assertNotEmpty($r['token']);
        $this->assertArrayNotHasKey('contrasena_hash', $r['usuario']);
        $this->assertTrue($r['usuario']['tiene_pregunta_seguridad']);
    }

    public function test_registrar_exige_pregunta_y_respuesta_de_seguridad(): void
    {
        $this->usuarios->expects($this->never())->method('crear');

        try {
            $this->servicio->registrar(['nombre' => 'Ana', 'correo' => 'ana@correo.com', 'contrasena' => 'ClaveSegura1']);
            $this->fail('Debio exigir la pregunta de seguridad');
        } catch (ExcepcionValidacion $e) {
            $this->assertArrayHasKey('pregunta_seguridad', $e->detalles());
            $this->assertArrayHasKey('respuesta_seguridad', $e->detalles());
        }
    }

    public function test_registrar_rechaza_un_correo_repetido(): void
    {
        $this->usuarios->method('buscarPorCorreo')->willReturn(['id' => 1]);

        try {
            $this->servicio->registrar(self::REGISTRO);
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

    // ---- Recuperacion de contrasena con pregunta de seguridad ----

    private function usuarioConPregunta(array $extra = []): array
    {
        return $extra + [
            'id' => 7, 'nombre' => 'Ana', 'correo' => 'ana@correo.com',
            'contrasena_hash' => password_hash('ClaveVieja1', PASSWORD_DEFAULT),
            'pregunta_seguridad' => self::PREGUNTA,
            'respuesta_seguridad_hash' => password_hash('firulais', PASSWORD_DEFAULT),
            'intentos_recuperacion' => 0, 'recuperacion_bloqueada_hasta' => null,
        ];
    }

    public function test_devuelve_la_pregunta_del_correo(): void
    {
        $this->usuarios->method('buscarPorCorreo')->with('ana@correo.com')->willReturn($this->usuarioConPregunta());

        $r = $this->servicio->preguntaDeRecuperacion(['correo' => 'Ana@Correo.com']);

        $this->assertSame(self::PREGUNTA, $r['pregunta_seguridad']);
        $this->assertArrayNotHasKey('respuesta_seguridad_hash', $r);
    }

    public function test_sin_pregunta_configurada_no_se_puede_recuperar(): void
    {
        $this->usuarios->method('buscarPorCorreo')->willReturn($this->usuarioConPregunta(['pregunta_seguridad' => null]));

        $this->expectException(ExcepcionNoEncontrado::class);
        $this->servicio->preguntaDeRecuperacion(['correo' => 'ana@correo.com']);
    }

    public function test_respuesta_correcta_cambia_la_contrasena_aunque_varien_mayusculas_tildes_y_espacios(): void
    {
        $this->usuarios->method('buscarPorCorreo')->willReturn($this->usuarioConPregunta([
            'respuesta_seguridad_hash' => password_hash('san martin', PASSWORD_DEFAULT),
        ]));
        $this->usuarios->expects($this->once())->method('actualizarContrasena')
            ->with(7, $this->callback(fn (string $hash) => password_verify('ClaveNueva1', $hash)));

        $r = $this->servicio->recuperarContrasena([
            'correo' => 'ana@correo.com', 'respuesta_seguridad' => '  San   Martín ', 'nueva_contrasena' => 'ClaveNueva1',
        ]);

        $this->assertSame(7, $r['usuario']['id']);
        $this->assertNotEmpty($r['token']);
    }

    public function test_respuesta_incorrecta_suma_un_intento_y_no_cambia_la_contrasena(): void
    {
        $this->usuarios->method('buscarPorCorreo')->willReturn($this->usuarioConPregunta(['intentos_recuperacion' => 1]));
        $this->usuarios->expects($this->never())->method('actualizarContrasena');
        $this->usuarios->expects($this->once())->method('registrarIntentosRecuperacion')->with(7, 2, null);

        try {
            $this->servicio->recuperarContrasena([
                'correo' => 'ana@correo.com', 'respuesta_seguridad' => 'michi', 'nueva_contrasena' => 'ClaveNueva1',
            ]);
            $this->fail('Debio rechazar la respuesta');
        } catch (ExcepcionValidacion $e) {
            $this->assertStringContainsString('3 intento', $e->detalles()['respuesta_seguridad']);
        }
    }

    public function test_el_quinto_fallo_bloquea_la_recuperacion_15_minutos(): void
    {
        $this->usuarios->method('buscarPorCorreo')->willReturn($this->usuarioConPregunta(['intentos_recuperacion' => 4]));
        $this->usuarios->expects($this->once())->method('registrarIntentosRecuperacion')->with(7, 0, '2026-12-04 10:15:00');

        try {
            $this->servicio->recuperarContrasena([
                'correo' => 'ana@correo.com', 'respuesta_seguridad' => 'michi', 'nueva_contrasena' => 'ClaveNueva1',
            ]);
            $this->fail('Debio bloquear');
        } catch (ExcepcionReglaNegocio $e) {
            $this->assertSame('RECUPERACION_BLOQUEADA', $e->codigoError());
            $this->assertSame(429, $e->estadoHttp());
        }
    }

    public function test_mientras_esta_bloqueada_ni_la_respuesta_correcta_sirve(): void
    {
        $this->usuarios->method('buscarPorCorreo')->willReturn($this->usuarioConPregunta(['recuperacion_bloqueada_hasta' => '2026-12-04 10:05:00']));
        $this->usuarios->expects($this->never())->method('actualizarContrasena');

        $this->expectException(ExcepcionReglaNegocio::class);
        $this->expectExceptionMessage('5 minuto(s)');
        $this->servicio->recuperarContrasena([
            'correo' => 'ana@correo.com', 'respuesta_seguridad' => 'firulais', 'nueva_contrasena' => 'ClaveNueva1',
        ]);
    }

    public function test_la_nueva_contrasena_debe_tener_al_menos_8_caracteres(): void
    {
        $this->usuarios->expects($this->never())->method('actualizarContrasena');

        try {
            $this->servicio->recuperarContrasena(['correo' => 'ana@correo.com', 'respuesta_seguridad' => 'firulais', 'nueva_contrasena' => 'corta']);
            $this->fail('Debio rechazar la contrasena corta');
        } catch (ExcepcionValidacion $e) {
            $this->assertArrayHasKey('nueva_contrasena', $e->detalles());
        }
    }

    public function test_configurar_la_pregunta_pide_la_contrasena_actual(): void
    {
        $this->usuarios->method('buscarPorId')->willReturn($this->usuarioConPregunta(['pregunta_seguridad' => null]));
        $this->usuarios->expects($this->never())->method('guardarPreguntaSeguridad');

        try {
            $this->servicio->configurarPreguntaSeguridad(7, [
                'contrasena' => 'Equivocada1', 'pregunta_seguridad' => self::PREGUNTA, 'respuesta_seguridad' => 'Firulais',
            ]);
            $this->fail('Debio pedir la contrasena correcta');
        } catch (ExcepcionValidacion $e) {
            $this->assertArrayHasKey('contrasena', $e->detalles());
        }
    }

    public function test_configurar_la_pregunta_guarda_la_respuesta_normalizada(): void
    {
        $this->usuarios->method('buscarPorId')->willReturn($this->usuarioConPregunta(['pregunta_seguridad' => null]));
        $this->usuarios->expects($this->once())->method('guardarPreguntaSeguridad')
            ->with(7, self::PREGUNTA, $this->callback(fn (string $hash) => password_verify('firulais', $hash)));

        $r = $this->servicio->configurarPreguntaSeguridad(7, [
            'contrasena' => 'ClaveVieja1', 'pregunta_seguridad' => self::PREGUNTA, 'respuesta_seguridad' => ' FIRULAIS ',
        ]);

        $this->assertTrue($r['tiene_pregunta_seguridad']);
    }
}
