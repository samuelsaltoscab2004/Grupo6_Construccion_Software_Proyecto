<?php
declare(strict_types=1);

namespace App\Repositorio;

use App\Infraestructura\Conexion;

final class RepositorioMetasPdo implements RepositorioMetas
{
    private const COLUMNAS_CON_APORTES =
        'm.*, COALESCE((SELECT SUM(a.monto) FROM aportes_meta a WHERE a.meta_id = m.id), 0) AS aportado';

    public function contarActivas(int $usuarioId): int
    {
        $sentencia = Conexion::obtener()->prepare("SELECT COUNT(*) FROM metas_ahorro WHERE usuario_id = :usuario AND estado = 'activa'");
        $sentencia->execute(['usuario' => $usuarioId]);
        return (int) $sentencia->fetchColumn();
    }

    public function crear(array $datos): int
    {
        $pdo = Conexion::obtener();
        $pdo->prepare(
            'INSERT INTO metas_ahorro
                (usuario_id, nombre, descripcion, motivacion, monto_objetivo, monto_inicial,
                 fecha_inicio, fecha_objetivo, meses_plazo, cuota_mensual)
             VALUES
                (:usuario_id, :nombre, :descripcion, :motivacion, :monto_objetivo, :monto_inicial,
                 :fecha_inicio, :fecha_objetivo, :meses_plazo, :cuota_mensual)'
        )->execute($datos);
        return (int) $pdo->lastInsertId();
    }

    public function listar(int $usuarioId): array
    {
        $sentencia = Conexion::obtener()->prepare(
            "SELECT " . self::COLUMNAS_CON_APORTES . "
               FROM metas_ahorro m
              WHERE m.usuario_id = :usuario AND m.estado <> 'cancelada'
              ORDER BY m.id DESC"
        );
        $sentencia->execute(['usuario' => $usuarioId]);
        return $sentencia->fetchAll();
    }

    public function buscarDeUsuario(int $id, int $usuarioId): ?array
    {
        $sentencia = Conexion::obtener()->prepare(
            "SELECT " . self::COLUMNAS_CON_APORTES . "
               FROM metas_ahorro m
              WHERE m.id = :id AND m.usuario_id = :usuario AND m.estado <> 'cancelada'"
        );
        $sentencia->execute(['id' => $id, 'usuario' => $usuarioId]);
        return $sentencia->fetch() ?: null;
    }

    public function cambiarEstado(int $id, string $estado): void
    {
        Conexion::obtener()->prepare('UPDATE metas_ahorro SET estado = :estado WHERE id = :id')
            ->execute(['estado' => $estado, 'id' => $id]);
    }

    public function crearAporte(int $metaId, float $monto, string $fecha): int
    {
        $pdo = Conexion::obtener();
        $pdo->prepare('INSERT INTO aportes_meta (meta_id, monto, fecha) VALUES (:meta, :monto, :fecha)')
            ->execute(['meta' => $metaId, 'monto' => $monto, 'fecha' => $fecha]);
        return (int) $pdo->lastInsertId();
    }

    public function listarAportes(int $metaId): array
    {
        $sentencia = Conexion::obtener()->prepare('SELECT id, monto, fecha FROM aportes_meta WHERE meta_id = :meta ORDER BY fecha DESC, id DESC');
        $sentencia->execute(['meta' => $metaId]);
        return $sentencia->fetchAll();
    }
}
