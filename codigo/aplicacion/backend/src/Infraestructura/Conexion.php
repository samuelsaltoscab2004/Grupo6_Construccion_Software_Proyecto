<?php
declare(strict_types=1);

namespace App\Infraestructura;

use App\Excepcion\ExcepcionBaseDatos;
use PDO;
use PDOException;

/** Crea (una sola vez) la conexion PDO a MySQL, con reintentos ante fallos. */
final class Conexion
{
    private const INTENTOS = 3;
    private static ?PDO $pdo = null;

    public static function obtener(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            Configuracion::obtener('BD_HOST', '127.0.0.1'),
            Configuracion::obtener('BD_PUERTO', '3306'),
            Configuracion::obtener('BD_NOMBRE', 'mibd')
        );

        $ultimoError = null;
        for ($intento = 1; $intento <= self::INTENTOS; $intento++) {
            try {
                return self::$pdo = new PDO(
                    $dsn,
                    Configuracion::obtener('BD_USUARIO', 'root'),
                    Configuracion::obtener('BD_CLAVE', ''),
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                        PDO::ATTR_TIMEOUT            => 3,
                    ]
                );
            } catch (PDOException $e) {
                $ultimoError = $e;
                Registro::error('Fallo de conexión a la BD (intento ' . $intento . ')', ['error' => $e->getMessage()]);
                usleep(300_000);
            }
        }
        throw new ExcepcionBaseDatos($ultimoError);
    }
}
