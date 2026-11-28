<?php
declare(strict_types=1);

namespace App\Repositorio;

use App\Infraestructura\Conexion;

final class RepositorioCatalogoPdo implements RepositorioCatalogo
{
    public function todos(): array
    {
        return Conexion::obtener()->query('SELECT * FROM catalogo_secciones ORDER BY nombre')->fetchAll();
    }

    public function buscar(int $id): ?array
    {
        $sentencia = Conexion::obtener()->prepare('SELECT * FROM catalogo_secciones WHERE id = :id');
        $sentencia->execute(['id' => $id]);
        return $sentencia->fetch() ?: null;
    }
}
