<?php
declare(strict_types=1);

namespace App\Dominio;

/** Convierte una fila de seccion en la estructura que devuelve la API. */
final class VistaSeccion
{
    public const UMBRAL_ALERTA = 80.0;

    public static function desdeFila(array $fila): array
    {
        $limite = Dinero::redondear($fila['monto_limite']);
        $gastado = Dinero::redondear($fila['gastado'] ?? 0);
        $porcentaje = Dinero::porcentaje($gastado, $limite);

        return [
            'id'                  => (int) $fila['id'],
            'catalogo_seccion_id' => isset($fila['catalogo_seccion_id']) ? (int) $fila['catalogo_seccion_id'] : null,
            'nombre'              => $fila['nombre'],
            'monto_limite'        => $limite,
            'gastado'             => $gastado,
            'disponible'          => Dinero::redondear($limite - $gastado),
            'porcentaje_usado'    => $porcentaje,
            'estado'              => self::estado($gastado, $limite, $porcentaje),
        ];
    }

    /** normal | cerca_del_limite (>= 80 %) | excedida (> 100 %) */
    public static function estado(float $gastado, float $limite, float $porcentaje): string
    {
        if (Dinero::esMayor($gastado, $limite)) {
            return 'excedida';
        }
        return $porcentaje >= self::UMBRAL_ALERTA ? 'cerca_del_limite' : 'normal';
    }
}
