<?php
declare(strict_types=1);

namespace Pruebas\Unidad;

use App\Excepcion\ExcepcionNoAutenticado;
use App\Infraestructura\Jwt;
use PHPUnit\Framework\TestCase;

final class JwtTest extends TestCase
{
    public function test_un_token_emitido_se_verifica_y_devuelve_el_usuario(): void
    {
        $jwt = new Jwt('secreto-de-prueba', 3600);

        $this->assertSame(42, $jwt->verificar($jwt->emitir(42)));
    }

    public function test_rechaza_un_token_manipulado(): void
    {
        $jwt = new Jwt('secreto-de-prueba');
        [$encabezado, , $firma] = explode('.', $jwt->emitir(1));
        $cargaFalsa = rtrim(strtr(base64_encode('{"sub":99,"exp":9999999999}'), '+/', '-_'), '=');

        $this->expectException(ExcepcionNoAutenticado::class);
        $jwt->verificar("$encabezado.$cargaFalsa.$firma");
    }

    public function test_rechaza_un_token_firmado_con_otro_secreto(): void
    {
        $token = (new Jwt('secreto-A'))->emitir(1);

        $this->expectException(ExcepcionNoAutenticado::class);
        (new Jwt('secreto-B'))->verificar($token);
    }

    public function test_rechaza_un_token_expirado(): void
    {
        $jwt = new Jwt('secreto-de-prueba', 60);
        $token = $jwt->emitir(1, 1_000);

        $this->expectException(ExcepcionNoAutenticado::class);
        $this->expectExceptionMessage('expiró');
        $jwt->verificar($token, 1_000 + 61);
    }

    public function test_rechaza_basura(): void
    {
        $this->expectException(ExcepcionNoAutenticado::class);
        (new Jwt('x'))->verificar('esto-no-es-un-token');
    }
}
