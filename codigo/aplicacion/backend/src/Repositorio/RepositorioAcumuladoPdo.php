<?php
declare(strict_types=1);

namespace App\Repositorio;

use App\Infraestructura\Conexion;

final class RepositorioAcumuladoPdo implements RepositorioAcumulado
{
    public function presupuestosConGasto(int $usuarioId): array
    {
        $sentencia = Conexion::obtener()->prepare(
            'SELECT p.anio, p.mes, p.ingreso_total,
                    COALESCE((SELECT SUM(g.monto)
                                FROM gastos g
                                JOIN secciones_presupuesto s ON s.id = g.seccion_id
                               WHERE s.presupuesto_id = p.id), 0) AS gastado
               FROM presupuestos_mensuales p
              WHERE p.usuario_id = :usuario
              ORDER BY p.anio, p.mes'
        );
        $sentencia->execute(['usuario' => $usuarioId]);
        return $sentencia->fetchAll();
    }

    public function aportesPorMes(int $usuarioId): array
    {
        $sentencia = Conexion::obtener()->prepare(
            "SELECT YEAR(a.fecha) AS anio, MONTH(a.fecha) AS mes, SUM(a.monto) AS aportado
               FROM aportes_meta a
               JOIN metas_ahorro m ON m.id = a.meta_id
              WHERE m.usuario_id = :usuario AND m.estado <> 'cancelada'
              GROUP BY YEAR(a.fecha), MONTH(a.fecha)"
        );
        $sentencia->execute(['usuario' => $usuarioId]);
        return $sentencia->fetchAll();
    }
}
