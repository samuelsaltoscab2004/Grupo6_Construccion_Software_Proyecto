<?php
declare(strict_types=1);

namespace App\Infraestructura;

/** Respuesta HTTP en JSON. Exito: {"datos": ...}. Error: {"error": {...}}. */
final class Respuesta
{
    private function __construct(public readonly int $estado, public readonly array $cuerpo)
    {
    }

    public static function ok(mixed $datos, int $estado = 200): self
    {
        return new self($estado, ['datos' => $datos]);
    }

    public static function sinContenido(): self
    {
        return new self(204, []);
    }

    public static function error(int $estado, string $codigo, string $mensaje, array $detalles = []): self
    {
        $error = ['codigo' => $codigo, 'mensaje' => $mensaje];
        if ($detalles) {
            $error['detalles'] = $detalles;
        }
        return new self($estado, ['error' => $error]);
    }

    public function enviar(): void
    {
        http_response_code($this->estado);
        if ($this->estado !== 204) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($this->cuerpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
        }
    }
}
