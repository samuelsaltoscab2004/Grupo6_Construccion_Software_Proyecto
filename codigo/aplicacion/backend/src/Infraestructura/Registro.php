<?php
declare(strict_types=1);

namespace App\Infraestructura;

/** Bitacora sencilla en storage/logs/app.log. Nunca debe romper la aplicacion. */
final class Registro
{
    public static function error(string $mensaje, array $contexto = []): void
    {
        self::escribir('ERROR', $mensaje, $contexto);
    }

    public static function info(string $mensaje, array $contexto = []): void
    {
        self::escribir('INFO', $mensaje, $contexto);
    }

    private static function escribir(string $nivel, string $mensaje, array $contexto): void
    {
        $linea = sprintf(
            "[%s] %s: %s %s\n",
            date('Y-m-d H:i:s'),
            $nivel,
            $mensaje,
            $contexto ? json_encode($contexto, JSON_UNESCAPED_UNICODE) : ''
        );
        @file_put_contents(dirname(__DIR__, 2) . '/storage/logs/app.log', $linea, FILE_APPEND | LOCK_EX);
    }
}
