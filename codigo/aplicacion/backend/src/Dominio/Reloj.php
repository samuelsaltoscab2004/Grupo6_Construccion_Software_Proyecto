<?php
declare(strict_types=1);

namespace App\Dominio;

use DateTimeImmutable;

/** Entrega la fecha actual. Se inyecta para poder simular fechas en las pruebas. */
class Reloj
{
    public function hoy(): DateTimeImmutable
    {
        return new DateTimeImmutable('today');
    }

    /** Fecha y hora actuales (para bloqueos temporales). */
    public function ahora(): DateTimeImmutable
    {
        return new DateTimeImmutable('now');
    }
}
