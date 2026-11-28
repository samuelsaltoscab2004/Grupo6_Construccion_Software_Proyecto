<?php
declare(strict_types=1);

namespace App\Infraestructura;

/** Lee las variables del archivo .env (o del entorno del sistema). */
final class Configuracion
{
    /** @var array<string,string> */
    private static array $valores = [];

    public static function cargar(string $rutaEnv): void
    {
        if (!is_readable($rutaEnv)) {
            return;
        }
        foreach (file($rutaEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
            $linea = trim($linea);
            if ($linea === '' || $linea[0] === '#' || !str_contains($linea, '=')) {
                continue;
            }
            [$clave, $valor] = explode('=', $linea, 2);
            self::$valores[trim($clave)] = trim($valor);
        }
    }

    public static function obtener(string $clave, ?string $defecto = null): ?string
    {
        if (isset(self::$valores[$clave])) {
            return self::$valores[$clave];
        }
        $entorno = getenv($clave);
        return $entorno !== false ? $entorno : $defecto;
    }
}
