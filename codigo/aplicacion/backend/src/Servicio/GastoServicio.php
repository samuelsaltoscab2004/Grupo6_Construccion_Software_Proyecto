<?php
declare(strict_types=1);

namespace App\Servicio;

use App\Dominio\Dinero;
use App\Dominio\Reloj;
use App\Dominio\Validador;
use App\Excepcion\ExcepcionNoEncontrado;
use App\Repositorio\RepositorioGastos;
use App\Repositorio\RepositorioSecciones;

/**
 * Gastos dentro de una seccion (ej. Luz 45.00 dentro de "Servicios basicos").
 * Un gasto que pasa el limite se GUARDA igual, pero la respuesta trae advertencias.
 */
class GastoServicio
{
    public function __construct(
        private readonly RepositorioGastos $gastos,
        private readonly RepositorioSecciones $secciones,
        private readonly Reloj $reloj
    ) {
    }

    public function listar(int $usuarioId, int $seccionId): array
    {
        $this->secciones->buscarDeUsuario($seccionId, $usuarioId)
            ?? throw new ExcepcionNoEncontrado('Sección no encontrada.');
        return array_map([$this, 'mapear'], $this->gastos->listarPorSeccion($seccionId));
    }

    public function crear(int $usuarioId, int $seccionId, array $datos): array
    {
        $seccion = $this->secciones->buscarDeUsuario($seccionId, $usuarioId)
            ?? throw new ExcepcionNoEncontrado('Sección no encontrada.');

        [$descripcion, $monto, $fecha] = $this->leerDatos($datos, (int) $seccion['anio'], (int) $seccion['mes']);
        $id = $this->gastos->crear($seccionId, $descripcion, $monto, $fecha);

        return [
            'gasto'        => ['id' => $id, 'seccion_id' => $seccionId, 'descripcion' => $descripcion, 'monto' => $monto, 'fecha' => $fecha],
            'advertencias' => $this->advertencias($seccion, $monto),
        ];
    }

    public function actualizar(int $usuarioId, int $gastoId, array $datos): array
    {
        $gasto = $this->gastos->buscarDeUsuario($gastoId, $usuarioId)
            ?? throw new ExcepcionNoEncontrado('Gasto no encontrado.');

        [$descripcion, $monto, $fecha] = $this->leerDatos($datos, (int) $gasto['anio'], (int) $gasto['mes']);
        $this->gastos->actualizar($gastoId, $descripcion, $monto, $fecha);

        return ['id' => $gastoId, 'seccion_id' => (int) $gasto['seccion_id'], 'descripcion' => $descripcion, 'monto' => $monto, 'fecha' => $fecha];
    }

    public function eliminar(int $usuarioId, int $gastoId): void
    {
        $this->gastos->buscarDeUsuario($gastoId, $usuarioId)
            ?? throw new ExcepcionNoEncontrado('Gasto no encontrado.');
        $this->gastos->eliminar($gastoId);
    }

    /** @return array{0:string,1:float,2:string} descripcion, monto, fecha */
    private function leerDatos(array $datos, int $anio, int $mes): array
    {
        $v = new Validador($datos);
        $descripcion = $v->texto('descripcion', 2, 150);
        $monto = $v->monto('monto');
        $fecha = $v->fecha('fecha', false) ?? $this->fechaPorDefecto($anio, $mes);

        $mesDelGasto = sprintf('%04d-%02d', $anio, $mes);
        if (!$v->hayErrores() && substr($fecha, 0, 7) !== $mesDelGasto) {
            $v->agregarError('fecha', "La fecha debe estar dentro de $mesDelGasto, el mes de esta sección.");
        }
        $v->validar();

        return [$descripcion, $monto, $fecha];
    }

    /** Hoy si estamos en ese mes; si no, el dia 1 del mes del presupuesto. */
    private function fechaPorDefecto(int $anio, int $mes): string
    {
        $hoy = $this->reloj->hoy();
        return ((int) $hoy->format('Y') === $anio && (int) $hoy->format('n') === $mes)
            ? $hoy->format('Y-m-d')
            : sprintf('%04d-%02d-01', $anio, $mes);
    }

    /** Avisos despues de registrar un gasto (la seccion ya incluia el gasto anterior, no el nuevo). */
    private function advertencias(array $seccion, float $montoNuevo): array
    {
        $avisos = [];
        $gastadoSeccion = Dinero::redondear($seccion['gastado']) + $montoNuevo;
        if (Dinero::esMayor($gastadoSeccion, $seccion['monto_limite'])) {
            $avisos[] = sprintf('Superaste el límite de "%s" (%.2f de %.2f).', $seccion['nombre'], $gastadoSeccion, $seccion['monto_limite']);
        }

        $totalMes = $this->gastos->totalDelPresupuesto((int) $seccion['presupuesto_id']);
        if (Dinero::esMayor($totalMes, $seccion['limite_gasto'])) {
            $avisos[] = sprintf('Superaste tu límite de gasto mensual (%.2f de %.2f).', $totalMes, $seccion['limite_gasto']);
        }
        if (Dinero::esMayor($totalMes, $seccion['ingreso_total'])) {
            $avisos[] = 'Estás gastando más de lo que ingresaste este mes.';
        }
        return $avisos;
    }

    private function mapear(array $fila): array
    {
        return [
            'id' => (int) $fila['id'], 'seccion_id' => (int) $fila['seccion_id'], 'descripcion' => $fila['descripcion'],
            'monto' => Dinero::redondear($fila['monto']), 'fecha' => $fila['fecha'],
        ];
    }
}
