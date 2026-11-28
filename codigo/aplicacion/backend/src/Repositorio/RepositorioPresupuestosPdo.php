<?php
declare(strict_types=1);

namespace App\Repositorio;

use App\Infraestructura\Conexion;

final class RepositorioPresupuestosPdo implements RepositorioPresupuestos
{
    public function buscar(int $usuarioId, int $anio, int $mes): ?array
    {
        $sentencia = Conexion::obtener()->prepare(
            'SELECT * FROM presupuestos_mensuales WHERE usuario_id = :usuario AND anio = :anio AND mes = :mes'
        );
        $sentencia->execute(['usuario' => $usuarioId, 'anio' => $anio, 'mes' => $mes]);
        return $sentencia->fetch() ?: null;
    }

    public function guardar(int $usuarioId, int $anio, int $mes, float $ingresoTotal, float $limiteGasto): array
    {
        Conexion::obtener()->prepare(
            'INSERT INTO presupuestos_mensuales (usuario_id, anio, mes, ingreso_total, limite_gasto)
             VALUES (:usuario, :anio, :mes, :ingreso, :limite) AS nuevo
             ON DUPLICATE KEY UPDATE ingreso_total = nuevo.ingreso_total, limite_gasto = nuevo.limite_gasto'
        )->execute([
            'usuario' => $usuarioId, 'anio' => $anio, 'mes' => $mes,
            'ingreso' => $ingresoTotal, 'limite' => $limiteGasto,
        ]);
        return $this->buscar($usuarioId, $anio, $mes);
    }
}
