<?php
declare(strict_types=1);

namespace App\Dominio;

/** Utilidades para trabajar montos con 2 decimales sin errores de redondeo visibles. */
final class Dinero
{
    public static function redondear(float|int|string $monto): float
    {
        return round((float) $monto, 2);
    }

    /** True si $a es estrictamente mayor que $b, comparando en centavos. */
    public static function esMayor(float|int|string $a, float|int|string $b): bool
    {
        return (int) round((float) $a * 100) > (int) round((float) $b * 100);
    }

    public static function porcentaje(float|int|string $parte, float|int|string $total): float
    {
        return (float) $total > 0 ? round((float) $parte / (float) $total * 100, 1) : 0.0;
    }
}
