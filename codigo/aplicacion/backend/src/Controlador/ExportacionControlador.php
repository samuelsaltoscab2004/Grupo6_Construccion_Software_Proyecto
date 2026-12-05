<?php
declare(strict_types=1);

namespace App\Controlador;

use App\Dominio\Validador;
use App\Excepcion\ExcepcionNoEncontrado;
use App\Infraestructura\Respuesta;
use App\Infraestructura\Solicitud;
use App\Repositorio\RepositorioGastos;
use App\Repositorio\RepositorioPresupuestos;

/** Exporta datos del mes en formato CSV. */
final class ExportacionControlador
{
    public function __construct(
        private readonly RepositorioPresupuestos $presupuestos,
        private readonly RepositorioGastos $gastos
    ) {
    }

    /** GET /api/presupuestos/{anio}/{mes}/exportar → descarga CSV con todos los gastos del mes. */
    public function gastosCsv(Solicitud $s): Respuesta
    {
        $anio = $s->parametroEntero('anio');
        $mes  = $s->parametroEntero('mes');
        Validador::periodo($anio, $mes);

        $presupuesto = $this->presupuestos->buscar($s->usuarioId, $anio, $mes)
            ?? throw new ExcepcionNoEncontrado('No hay presupuesto definido para ese mes.');

        $filas = $this->gastos->listarPorPresupuesto((int) $presupuesto['id']);

        $nombreArchivo = sprintf('gastos_%04d_%02d.csv', $anio, $mes);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Access-Control-Expose-Headers: Content-Disposition');

        $salida = fopen('php://output', 'w');

        // BOM UTF-8 para que Excel reconozca los acentos.
        fwrite($salida, "\xEF\xBB\xBF");

        fputcsv($salida, ['Fecha', 'Sección', 'Descripción', 'Monto']);

        $total = 0.0;
        foreach ($filas as $fila) {
            fputcsv($salida, [
                $fila['fecha'],
                $fila['seccion'],
                $fila['descripcion'],
                number_format((float) $fila['monto'], 2, '.', ''),
            ]);
            $total += (float) $fila['monto'];
        }

        fputcsv($salida, ['', '', 'TOTAL', number_format($total, 2, '.', '')]);

        fclose($salida);

        // Devuelve 204 para que Respuesta::enviar() no escriba JSON encima del CSV.
        return Respuesta::sinContenido();
    }
}
