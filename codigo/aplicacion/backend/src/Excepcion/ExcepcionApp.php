<?php
declare(strict_types=1);

namespace App\Excepcion;

use RuntimeException;
use Throwable;

/**
 * Excepcion base de la aplicacion. Lleva el estado HTTP y un codigo de error
 * estable que el frontend puede usar para decidir que mostrar.
 */
class ExcepcionApp extends RuntimeException
{
    public function __construct(
        string $mensaje,
        private readonly int $estadoHttp = 500,
        private readonly string $codigoError = 'ERROR_INTERNO',
        private readonly array $detalles = [],
        ?Throwable $previa = null
    ) {
        parent::__construct($mensaje, 0, $previa);
    }

    public function estadoHttp(): int { return $this->estadoHttp; }
    public function codigoError(): string { return $this->codigoError; }
    public function detalles(): array { return $this->detalles; }
}
