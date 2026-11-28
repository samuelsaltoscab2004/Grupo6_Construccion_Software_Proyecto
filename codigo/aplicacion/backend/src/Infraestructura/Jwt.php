<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Excepcion\ExcepcionNoAutenticado;

/** Tokens JWT firmados con HS256, implementados en PHP puro. */
final class Jwt
{
    public function __construct(private readonly string $secreto, private readonly int $duracionSegundos = 7200)
    {
    }

    public function emitir(int $usuarioId, ?int $ahora = null): string
    {
        $ahora ??= time();
        $encabezado = $this->base64Url(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $carga = $this->base64Url(json_encode(['sub' => $usuarioId, 'iat' => $ahora, 'exp' => $ahora + $this->duracionSegundos]));
        return $encabezado . '.' . $carga . '.' . $this->firmar($encabezado . '.' . $carga);
    }

    /** @return int id del usuario dueño del token */
    public function verificar(string $token, ?int $ahora = null): int
    {
        $partes = explode('.', $token);
        if (count($partes) !== 3 || !hash_equals($this->firmar($partes[0] . '.' . $partes[1]), $partes[2])) {
            throw new ExcepcionNoAutenticado('Token inválido.');
        }
        $carga = json_decode($this->decodificarBase64Url($partes[1]), true);
        if (!is_array($carga) || !isset($carga['sub'], $carga['exp'])) {
            throw new ExcepcionNoAutenticado('Token inválido.');
        }
        if ($carga['exp'] < ($ahora ?? time())) {
            throw new ExcepcionNoAutenticado('Tu sesión expiró. Inicia sesión nuevamente.');
        }
        return (int) $carga['sub'];
    }

    private function firmar(string $contenido): string
    {
        return $this->base64Url(hash_hmac('sha256', $contenido, $this->secreto, true));
    }

    private function base64Url(string $datos): string
    {
        return rtrim(strtr(base64_encode($datos), '+/', '-_'), '=');
    }

    private function decodificarBase64Url(string $datos): string
    {
        return (string) base64_decode(strtr($datos, '-_', '+/'));
    }
}
