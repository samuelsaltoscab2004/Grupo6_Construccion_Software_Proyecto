<?php
declare(strict_types=1);

namespace App\Repositorio;

use App\Infraestructura\Conexion;

final class RepositorioPlanesPdo implements RepositorioPlanes
{
    public function todos(): array
    {
        return Conexion::obtener()->query('SELECT * FROM planes ORDER BY precio')->fetchAll();
    }

    public function buscarPorCodigo(string $codigo): ?array
    {
        $sentencia = Conexion::obtener()->prepare('SELECT * FROM planes WHERE codigo = :codigo');
        $sentencia->execute(['codigo' => $codigo]);
        return $sentencia->fetch() ?: null;
    }

    public function vigenteDeUsuario(int $usuarioId, string $hoy): array
    {
        $sentencia = Conexion::obtener()->prepare(
            "SELECT p.*, s.fecha_fin AS suscripcion_fin
               FROM suscripciones s
               JOIN planes p ON p.id = s.plan_id
              WHERE s.usuario_id = :usuario AND s.estado = 'activa' AND s.fecha_fin >= :hoy
              ORDER BY s.fecha_fin DESC
              LIMIT 1"
        );
        $sentencia->execute(['usuario' => $usuarioId, 'hoy' => $hoy]);
        $plan = $sentencia->fetch();
        if ($plan) {
            return $plan;
        }
        $gratuito = $this->buscarPorCodigo('gratuito');
        $gratuito['suscripcion_fin'] = null;
        return $gratuito;
    }

    public function cancelarActivas(int $usuarioId): void
    {
        Conexion::obtener()
            ->prepare("UPDATE suscripciones SET estado = 'cancelada' WHERE usuario_id = :usuario AND estado = 'activa'")
            ->execute(['usuario' => $usuarioId]);
    }

    public function crearSuscripcion(int $usuarioId, int $planId, string $inicio, string $fin, float $monto): int
    {
        $pdo = Conexion::obtener();
        $pdo->prepare(
            'INSERT INTO suscripciones (usuario_id, plan_id, fecha_inicio, fecha_fin, monto_pagado)
             VALUES (:usuario, :plan, :inicio, :fin, :monto)'
        )->execute(['usuario' => $usuarioId, 'plan' => $planId, 'inicio' => $inicio, 'fin' => $fin, 'monto' => $monto]);
        return (int) $pdo->lastInsertId();
    }
}
