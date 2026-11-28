<?php
declare(strict_types=1);

namespace App\Repositorio;

/** Acceso a planes y suscripciones. */
interface RepositorioPlanes
{
    public function todos(): array;

    public function buscarPorCodigo(string $codigo): ?array;

    /**
     * Plan que el usuario tiene vigente hoy (con la clave "suscripcion_fin").
     * Si no tiene suscripcion activa devuelve el plan gratuito.
     */
    public function vigenteDeUsuario(int $usuarioId, string $hoy): array;

    public function cancelarActivas(int $usuarioId): void;

    public function crearSuscripcion(int $usuarioId, int $planId, string $inicio, string $fin, float $monto): int;
}
