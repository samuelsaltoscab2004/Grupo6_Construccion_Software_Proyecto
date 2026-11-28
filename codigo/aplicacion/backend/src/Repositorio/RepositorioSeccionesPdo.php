<?php
declare(strict_types=1);

namespace App\Repositorio;

use App\Infraestructura\Conexion;

final class RepositorioSeccionesPdo implements RepositorioSecciones
{
    public function listarConGasto(int $presupuestoId): array
    {
        $sentencia = Conexion::obtener()->prepare(
            'SELECT s.id, s.catalogo_seccion_id, s.nombre, s.monto_limite, COALESCE(SUM(g.monto), 0) AS gastado
               FROM secciones_presupuesto s
               LEFT JOIN gastos g ON g.seccion_id = s.id
              WHERE s.presupuesto_id = :presupuesto
              GROUP BY s.id
              ORDER BY s.id'
        );
        $sentencia->execute(['presupuesto' => $presupuestoId]);
        return $sentencia->fetchAll();
    }

    public function contar(int $presupuestoId): int
    {
        $sentencia = Conexion::obtener()->prepare('SELECT COUNT(*) FROM secciones_presupuesto WHERE presupuesto_id = :presupuesto');
        $sentencia->execute(['presupuesto' => $presupuestoId]);
        return (int) $sentencia->fetchColumn();
    }

    public function sumaLimites(int $presupuestoId, ?int $excluirSeccionId = null): float
    {
        $sentencia = Conexion::obtener()->prepare(
            'SELECT COALESCE(SUM(monto_limite), 0) FROM secciones_presupuesto WHERE presupuesto_id = :presupuesto AND id <> :excluir'
        );
        $sentencia->execute(['presupuesto' => $presupuestoId, 'excluir' => $excluirSeccionId ?? 0]);
        return (float) $sentencia->fetchColumn();
    }

    public function existeNombre(int $presupuestoId, string $nombre, ?int $excluirSeccionId = null): bool
    {
        $sentencia = Conexion::obtener()->prepare(
            'SELECT COUNT(*) FROM secciones_presupuesto WHERE presupuesto_id = :presupuesto AND nombre = :nombre AND id <> :excluir'
        );
        $sentencia->execute(['presupuesto' => $presupuestoId, 'nombre' => $nombre, 'excluir' => $excluirSeccionId ?? 0]);
        return (int) $sentencia->fetchColumn() > 0;
    }

    public function crear(int $presupuestoId, ?int $catalogoId, string $nombre, float $montoLimite): int
    {
        $pdo = Conexion::obtener();
        $pdo->prepare(
            'INSERT INTO secciones_presupuesto (presupuesto_id, catalogo_seccion_id, nombre, monto_limite)
             VALUES (:presupuesto, :catalogo, :nombre, :limite)'
        )->execute(['presupuesto' => $presupuestoId, 'catalogo' => $catalogoId, 'nombre' => $nombre, 'limite' => $montoLimite]);
        return (int) $pdo->lastInsertId();
    }

    public function buscarDeUsuario(int $id, int $usuarioId): ?array
    {
        $sentencia = Conexion::obtener()->prepare(
            'SELECT s.id, s.presupuesto_id, s.catalogo_seccion_id, s.nombre, s.monto_limite,
                    p.anio, p.mes, p.ingreso_total, p.limite_gasto,
                    COALESCE((SELECT SUM(g.monto) FROM gastos g WHERE g.seccion_id = s.id), 0) AS gastado
               FROM secciones_presupuesto s
               JOIN presupuestos_mensuales p ON p.id = s.presupuesto_id
              WHERE s.id = :id AND p.usuario_id = :usuario'
        );
        $sentencia->execute(['id' => $id, 'usuario' => $usuarioId]);
        return $sentencia->fetch() ?: null;
    }

    public function actualizar(int $id, string $nombre, float $montoLimite): void
    {
        Conexion::obtener()
            ->prepare('UPDATE secciones_presupuesto SET nombre = :nombre, monto_limite = :limite WHERE id = :id')
            ->execute(['nombre' => $nombre, 'limite' => $montoLimite, 'id' => $id]);
    }

    public function eliminar(int $id): void
    {
        Conexion::obtener()->prepare('DELETE FROM secciones_presupuesto WHERE id = :id')->execute(['id' => $id]);
    }
}
