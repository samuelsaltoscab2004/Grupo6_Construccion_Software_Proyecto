<?php
declare(strict_types=1);

namespace App\Infraestructura;

use Throwable;

final class TransaccionPdo implements Transaccion
{
    public function ejecutar(callable $operacion): mixed
    {
        $pdo = Conexion::obtener();
        $pdo->beginTransaction();
        try {
            $resultado = $operacion();
            $pdo->commit();
            return $resultado;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
