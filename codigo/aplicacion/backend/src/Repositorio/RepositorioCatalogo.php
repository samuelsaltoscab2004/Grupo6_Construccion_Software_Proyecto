<?php
declare(strict_types=1);

namespace App\Repositorio;

/** Acceso al catalogo de secciones sugeridas. */
interface RepositorioCatalogo
{
    public function todos(): array;

    public function buscar(int $id): ?array;
}
