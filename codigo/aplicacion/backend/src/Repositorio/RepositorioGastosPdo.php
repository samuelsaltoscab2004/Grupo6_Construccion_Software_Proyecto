<?php
declare(strict_types=1);

namespace App\Repositorio;

use App\Infraestructura\Conexion;

final class RepositorioGastosPdo implements RepositorioGastos
{
    public function crear(int $seccionId, string $descripcion, float $monto, string $fecha): int
    {
        $pdo = Conexion::obtener();
        $pdo->prepare('INSERT INTO gastos (seccion_id, descripcion, monto, fecha) VALUES (:seccion, :descripcion, :monto, :fecha)')
            ->execute(['seccion' => $seccionId, 'descripcion' => $descripcion, 'monto' => $monto, 'fecha' => $fecha]);
        return (int) $pdo->lastInsertId();
    }

    public function listarPorSeccion(int $seccionId): array
    {
        $sentencia = Conexion::obtener()->prepare(
            'SELECT id, seccion_id, descripcion, monto, fecha FROM gastos WHERE seccion_id = :seccion ORDER BY fecha DESC, id DESC'
        );
        $sentencia->execute(['seccion' => $seccionId]);
        return $sentencia->fetchAll();
    }

    public function buscarDeUsuario(int $id, int $usuarioId): ?array
    {
        $sentencia = Conexion::obtener()->prepare(
            'SELECT g.id, g.seccion_id, g.descripcion, g.monto, g.fecha, s.presupuesto_id, p.anio, p.mes
               FROM gastos g
               JOIN secciones_presupuesto s ON s.id = g.seccion_id
               JOIN presupuestos_mensuales p ON p.id = s.presupuesto_id
              WHERE g.id = :id AND p.usuario_id = :usuario'
        );
        $sentencia->execute(['id' => $id, 'usuario' => $usuarioId]);
        return $sentencia->fetch() ?: null;
    }

    public function actualizar(int $id, string $descripcion, float $monto, string $fecha): void
    {
        Conexion::obtener()
            ->prepare('UPDATE gastos SET descripcion = :descripcion, monto = :monto, fecha = :fecha WHERE id = :id')
            ->execute(['descripcion' => $descripcion, 'monto' => $monto, 'fecha' => $fecha, 'id' => $id]);
    }

    public function eliminar(int $id): void
    {
        Conexion::obtener()->prepare('DELETE FROM gastos WHERE id = :id')->execute(['id' => $id]);
    }

    public function totalDelPresupuesto(int $presupuestoId): float
    {
        $sentencia = Conexion::obtener()->prepare(
            'SELECT COALESCE(SUM(g.monto), 0)
               FROM gastos g JOIN secciones_presupuesto s ON s.id = g.seccion_id
              WHERE s.presupuesto_id = :presupuesto'
        );
        $sentencia->execute(['presupuesto' => $presupuestoId]);
        return (float) $sentencia->fetchColumn();
    }

    public function listarPorPresupuesto(int $presupuestoId): array
    {
        $sentencia = Conexion::obtener()->prepare(
            'SELECT g.fecha, s.nombre AS seccion, g.descripcion, g.monto
               FROM gastos g
               JOIN secciones_presupuesto s ON s.id = g.seccion_id
              WHERE s.presupuesto_id = :presupuesto
              ORDER BY g.fecha ASC, s.nombre ASC, g.id ASC'
        );
        $sentencia->execute(['presupuesto' => $presupuestoId]);
        return $sentencia->fetchAll();
    }
}
