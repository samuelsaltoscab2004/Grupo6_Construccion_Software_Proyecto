<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Excepcion\ExcepcionApp;
use App\Excepcion\ExcepcionNoAutenticado;
use App\Excepcion\ExcepcionNoEncontrado;

/** Asocia metodo + ruta con un manejador y valida el token en rutas protegidas. */
final class Enrutador
{
    /** @var list<array{metodo:string,regex:string,manejador:callable,protegida:bool}> */
    private array $rutas = [];

    public function __construct(private readonly Jwt $jwt)
    {
    }

    public function agregar(string $metodo, string $patron, callable $manejador, bool $protegida = true): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $patron) . '$#';
        $this->rutas[] = compact('metodo', 'regex', 'manejador', 'protegida');
    }

    public function despachar(Solicitud $solicitud): Respuesta
    {
        $rutaExiste = false;
        foreach ($this->rutas as $ruta) {
            if (!preg_match($ruta['regex'], $solicitud->ruta, $coincidencias)) {
                continue;
            }
            $rutaExiste = true;
            if ($ruta['metodo'] !== $solicitud->metodo) {
                continue;
            }
            foreach ($coincidencias as $nombre => $valor) {
                if (is_string($nombre)) {
                    $solicitud->parametros[$nombre] = ctype_digit($valor) ? (int) $valor : $valor;
                }
            }
            if ($ruta['protegida']) {
                $token = $solicitud->token() ?? throw new ExcepcionNoAutenticado();
                $solicitud->usuarioId = $this->jwt->verificar($token);
            }
            return ($ruta['manejador'])($solicitud);
        }

        if ($rutaExiste) {
            throw new ExcepcionApp('Método no permitido para esta ruta.', 405, 'METODO_NO_PERMITIDO');
        }
        throw new ExcepcionNoEncontrado('La ruta solicitada no existe.');
    }
}
