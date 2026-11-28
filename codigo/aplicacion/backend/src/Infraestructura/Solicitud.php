<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Excepcion\ExcepcionValidacion;

/** Representa la peticion HTTP entrante. */
final class Solicitud
{
    /** Id del usuario autenticado (lo asigna el enrutador). */
    public ?int $usuarioId = null;
    /** Parametros de la ruta, ej. {id} => 5 */
    public array $parametros = [];

    public function __construct(
        public readonly string $metodo,
        public readonly string $ruta,
        public readonly array $consulta,
        public readonly array $cuerpo,
        public readonly array $cabeceras
    ) {
    }

    public static function desdeGlobales(): self
    {
        $ruta = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
        $ruta = $ruta === '/' ? '/' : rtrim($ruta, '/');

        $cabeceras = [];
        foreach ($_SERVER as $clave => $valor) {
            if (str_starts_with($clave, 'HTTP_')) {
                $cabeceras[strtolower(str_replace('_', '-', substr($clave, 5)))] = (string) $valor;
            }
        }

        $cuerpo = [];
        $crudo = file_get_contents('php://input');
        if ($crudo !== false && trim($crudo) !== '') {
            $decodificado = json_decode($crudo, true);
            if (!is_array($decodificado)) {
                throw new ExcepcionValidacion(['cuerpo' => 'El cuerpo debe ser un JSON válido.']);
            }
            $cuerpo = $decodificado;
        }

        return new self(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), $ruta, $_GET, $cuerpo, $cabeceras);
    }

    public function token(): ?string
    {
        $cabecera = $this->cabeceras['authorization'] ?? '';
        return preg_match('/^Bearer\s+(\S+)$/i', $cabecera, $coincidencia) ? $coincidencia[1] : null;
    }

    public function parametroEntero(string $nombre): int
    {
        return (int) ($this->parametros[$nombre] ?? 0);
    }
}
