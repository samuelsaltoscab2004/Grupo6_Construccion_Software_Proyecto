<?php
declare(strict_types=1);

namespace App\Servicio;

use App\Dominio\Dinero;
use App\Dominio\Validador;
use App\Dominio\VistaSeccion;
use App\Excepcion\ExcepcionNoEncontrado;
use App\Excepcion\ExcepcionReglaNegocio;
use App\Excepcion\ExcepcionValidacion;
use App\Infraestructura\Transaccion;
use App\Repositorio\RepositorioCatalogo;
use App\Repositorio\RepositorioPresupuestos;
use App\Repositorio\RepositorioSecciones;

/**
 * Secciones de gasto de un mes (Comida, Servicios basicos...).
 * Reglas: el plan gratuito permite hasta 5 por mes y la suma de los limites
 * de las secciones no puede superar el limite de gasto del mes.
 */
class SeccionServicio
{
    public function __construct(
        private readonly RepositorioSecciones $secciones,
        private readonly RepositorioPresupuestos $presupuestos,
        private readonly RepositorioCatalogo $catalogo,
        private readonly PlanServicio $planes,
        private readonly Transaccion $transaccion
    ) {
    }

    public function crear(int $usuarioId, int $anio, int $mes, array $datos): array
    {
        Validador::periodo($anio, $mes);
        $v = new Validador($datos);
        $catalogoId = $v->entero('catalogo_seccion_id', 1, 65535, false);
        $nombre = $v->texto('nombre', 2, 60, $catalogoId === null);
        $limite = $v->monto('monto_limite');
        $v->validar();

        if ($catalogoId !== null) {
            $item = $this->catalogo->buscar($catalogoId)
                ?? throw new ExcepcionValidacion(['catalogo_seccion_id' => 'No existe esa sección en el catálogo.']);
            $nombre ??= $item['nombre'];
        }

        $presupuesto = $this->presupuestos->buscar($usuarioId, $anio, $mes)
            ?? throw new ExcepcionNoEncontrado('Primero define tu ingreso y límite de gasto para ese mes.');
        $presupuestoId = (int) $presupuesto['id'];
        $plan = $this->planes->planDe($usuarioId);

        $id = $this->transaccion->ejecutar(function () use ($presupuestoId, $presupuesto, $plan, $catalogoId, $nombre, $limite): int {
            $maximo = $plan['max_secciones'];
            if ($maximo !== null && $this->secciones->contar($presupuestoId) >= $maximo) {
                throw new ExcepcionReglaNegocio(
                    "Tu plan {$plan['nombre']} permite hasta $maximo secciones por mes. Contrata el plan mensual o anual para crear más.",
                    'LIMITE_PLAN_SECCIONES',
                    403
                );
            }
            if ($this->secciones->existeNombre($presupuestoId, $nombre)) {
                throw new ExcepcionReglaNegocio("Ya tienes una sección llamada \"$nombre\" este mes.", 'SECCION_DUPLICADA');
            }
            $this->validarQueNoSuperaElLimite($presupuestoId, $presupuesto, $limite, null);
            return $this->secciones->crear($presupuestoId, $catalogoId, $nombre, $limite);
        });

        return VistaSeccion::desdeFila($this->secciones->buscarDeUsuario($id, $usuarioId));
    }

    public function actualizar(int $usuarioId, int $seccionId, array $datos): array
    {
        $seccion = $this->secciones->buscarDeUsuario($seccionId, $usuarioId)
            ?? throw new ExcepcionNoEncontrado('Sección no encontrada.');

        $v = new Validador($datos);
        $nombre = $v->texto('nombre', 2, 60, false);
        $limite = $v->monto('monto_limite', false, false);
        if ($nombre === null && $limite === null && !$v->hayErrores()) {
            $v->agregarError('nombre', 'Envía "nombre" o "monto_limite" para modificar.');
        }
        $v->validar();

        $nombre ??= $seccion['nombre'];
        $limite ??= Dinero::redondear($seccion['monto_limite']);
        $presupuestoId = (int) $seccion['presupuesto_id'];

        if ($this->secciones->existeNombre($presupuestoId, $nombre, $seccionId)) {
            throw new ExcepcionReglaNegocio("Ya tienes una sección llamada \"$nombre\" este mes.", 'SECCION_DUPLICADA');
        }
        $this->validarQueNoSuperaElLimite($presupuestoId, $seccion, $limite, $seccionId);

        $this->secciones->actualizar($seccionId, $nombre, $limite);
        return VistaSeccion::desdeFila($this->secciones->buscarDeUsuario($seccionId, $usuarioId));
    }

    public function eliminar(int $usuarioId, int $seccionId): void
    {
        $this->secciones->buscarDeUsuario($seccionId, $usuarioId)
            ?? throw new ExcepcionNoEncontrado('Sección no encontrada.');
        $this->secciones->eliminar($seccionId);
    }

    /** La suma de limites de las secciones no puede pasar el limite de gasto del mes. */
    private function validarQueNoSuperaElLimite(int $presupuestoId, array $datosMes, float $limiteNuevo, ?int $excluirId): void
    {
        $otras = $this->secciones->sumaLimites($presupuestoId, $excluirId);
        $limiteMes = Dinero::redondear($datosMes['limite_gasto']);
        if (Dinero::esMayor($otras + $limiteNuevo, $limiteMes)) {
            throw new ExcepcionReglaNegocio(
                sprintf('Solo te quedan %.2f por repartir de tu límite mensual de %.2f.', max(0, $limiteMes - $otras), $limiteMes),
                'LIMITE_MENSUAL_SUPERADO'
            );
        }
    }
}
