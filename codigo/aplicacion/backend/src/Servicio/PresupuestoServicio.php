<?php
declare(strict_types=1);

namespace App\Servicio;

use App\Dominio\Dinero;
use App\Dominio\Validador;
use App\Dominio\VistaSeccion;
use App\Excepcion\ExcepcionNoEncontrado;
use App\Excepcion\ExcepcionReglaNegocio;
use App\Repositorio\RepositorioPresupuestos;
use App\Repositorio\RepositorioSecciones;

/** Ingreso total, limite de gasto y resumen de cada mes. */
class PresupuestoServicio
{
    public function __construct(
        private readonly RepositorioPresupuestos $presupuestos,
        private readonly RepositorioSecciones $secciones,
        private readonly PlanServicio $planes
    ) {
    }

    public function definir(int $usuarioId, int $anio, int $mes, array $datos): array
    {
        Validador::periodo($anio, $mes);
        $v = new Validador($datos);
        $ingreso = $v->monto('ingreso_total', true);
        $limite = $v->monto('limite_gasto');
        if (!$v->hayErrores() && Dinero::esMayor($limite, $ingreso)) {
            $v->agregarError('limite_gasto', 'El límite de gasto no puede superar tu ingreso total.');
        }
        $v->validar();

        $existente = $this->presupuestos->buscar($usuarioId, $anio, $mes);
        if ($existente !== null) {
            $asignado = $this->secciones->sumaLimites((int) $existente['id']);
            if (Dinero::esMayor($asignado, $limite)) {
                throw new ExcepcionReglaNegocio(
                    sprintf('Ya repartiste %.2f entre tus secciones; el límite no puede ser menor.', $asignado),
                    'LIMITE_MENOR_A_SECCIONES'
                );
            }
        }

        $this->presupuestos->guardar($usuarioId, $anio, $mes, $ingreso, $limite);
        return $this->resumen($usuarioId, $anio, $mes);
    }

    public function resumen(int $usuarioId, int $anio, int $mes): array
    {
        Validador::periodo($anio, $mes);
        $presupuesto = $this->presupuestos->buscar($usuarioId, $anio, $mes)
            ?? throw new ExcepcionNoEncontrado('Aún no defines tu ingreso y límite de gasto para ese mes.');

        $secciones = array_map([VistaSeccion::class, 'desdeFila'], $this->secciones->listarConGasto((int) $presupuesto['id']));
        $ingreso = Dinero::redondear($presupuesto['ingreso_total']);
        $limite = Dinero::redondear($presupuesto['limite_gasto']);
        $gastado = Dinero::redondear(array_sum(array_column($secciones, 'gastado')));
        $asignado = Dinero::redondear(array_sum(array_column($secciones, 'monto_limite')));
        $plan = $this->planes->planDe($usuarioId);

        return [
            'anio'                  => $anio,
            'mes'                   => $mes,
            'ingreso_total'         => $ingreso,
            'limite_gasto'          => $limite,
            'total_gastado'         => $gastado,
            'disponible_para_gastar' => Dinero::redondear($limite - $gastado),
            'saldo_del_ingreso'     => Dinero::redondear($ingreso - $gastado),
            'ahorro_estimado'       => Dinero::redondear($ingreso - $limite),
            'porcentaje_limite_usado' => Dinero::porcentaje($gastado, $limite),
            'limite_sin_asignar'    => Dinero::redondear($limite - $asignado),
            'supero_limite'         => Dinero::esMayor($gastado, $limite),
            'plan'                  => [
                'codigo'            => $plan['codigo'],
                'max_secciones'     => $plan['max_secciones'],
                'secciones_usadas'  => count($secciones),
            ],
            'secciones'             => $secciones,
        ];
    }
}
