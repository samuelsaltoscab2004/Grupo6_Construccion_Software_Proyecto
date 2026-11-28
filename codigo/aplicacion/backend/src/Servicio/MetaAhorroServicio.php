<?php
declare(strict_types=1);

namespace App\Servicio;

use App\Dominio\CalculadoraAhorro;
use App\Dominio\Dinero;
use App\Dominio\Reloj;
use App\Dominio\Validador;
use App\Excepcion\ExcepcionNoEncontrado;
use App\Excepcion\ExcepcionReglaNegocio;
use App\Infraestructura\Transaccion;
use App\Repositorio\RepositorioMetas;
use DateTimeImmutable;

/**
 * Ahorro a largo plazo: simulador de cuota, "empezar a ahorrar" (guarda la meta),
 * aportes y cancelacion. Maximo 3 metas activas por usuario.
 */
class MetaAhorroServicio
{
    public const MAX_METAS_ACTIVAS = 3;

    public function __construct(
        private readonly RepositorioMetas $metas,
        private readonly CalculadoraAhorro $calculadora,
        private readonly Reloj $reloj,
        private readonly Transaccion $transaccion
    ) {
    }

    /** Calcula cuanto ahorrar SIN guardar nada. */
    public function simular(array $datos): array
    {
        $v = new Validador($datos);
        [$objetivo, $inicial, $fechaObjetivo] = $this->leerPlanDeAhorro($datos, $v);
        $v->validar();

        return $this->calculadora->calcular($objetivo, $inicial, $this->reloj->hoy(), $fechaObjetivo)
            + ['monto_objetivo' => $objetivo, 'monto_inicial' => $inicial];
    }

    /** Boton "Empezar a ahorrar": valida, calcula y guarda la meta en la base de datos. */
    public function empezar(int $usuarioId, array $datos): array
    {
        $v = new Validador($datos);
        $nombre = $v->texto('nombre', 3, 100);
        $descripcion = $v->texto('descripcion', 5, 500);
        $motivacion = $v->texto('motivacion', 5, 500);
        [$objetivo, $inicial, $fechaObjetivo] = $this->leerPlanDeAhorro($datos, $v);
        $v->validar();

        $calculo = $this->calculadora->calcular($objetivo, $inicial, $this->reloj->hoy(), $fechaObjetivo);

        $id = $this->transaccion->ejecutar(function () use ($usuarioId, $nombre, $descripcion, $motivacion, $objetivo, $inicial, $calculo): int {
            if ($this->metas->contarActivas($usuarioId) >= self::MAX_METAS_ACTIVAS) {
                throw new ExcepcionReglaNegocio(
                    'Solo puedes tener ' . self::MAX_METAS_ACTIVAS . ' metas de ahorro activas. Completa o cancela una para crear otra.',
                    'LIMITE_METAS'
                );
            }
            return $this->metas->crear([
                'usuario_id'     => $usuarioId,
                'nombre'         => $nombre,
                'descripcion'    => $descripcion,
                'motivacion'     => $motivacion,
                'monto_objetivo' => $objetivo,
                'monto_inicial'  => $inicial,
                'fecha_inicio'   => $calculo['fecha_inicio'],
                'fecha_objetivo' => $calculo['fecha_objetivo'],
                'meses_plazo'    => $calculo['meses'],
                'cuota_mensual'  => $calculo['cuota_mensual'],
            ]);
        });

        return $this->obtener($usuarioId, $id);
    }

    public function listar(int $usuarioId): array
    {
        return [
            'maximo_activas' => self::MAX_METAS_ACTIVAS,
            'metas'          => array_map([$this, 'mapear'], $this->metas->listar($usuarioId)),
        ];
    }

    public function obtener(int $usuarioId, int $metaId): array
    {
        $meta = $this->metas->buscarDeUsuario($metaId, $usuarioId)
            ?? throw new ExcepcionNoEncontrado('Meta de ahorro no encontrada.');
        return $this->mapear($meta) + ['aportes' => array_map(
            fn (array $a) => ['id' => (int) $a['id'], 'monto' => Dinero::redondear($a['monto']), 'fecha' => $a['fecha']],
            $this->metas->listarAportes($metaId)
        )];
    }

    public function aportar(int $usuarioId, int $metaId, array $datos): array
    {
        $v = new Validador($datos);
        $monto = $v->monto('monto');
        $fecha = $v->fecha('fecha', false) ?? $this->reloj->hoy()->format('Y-m-d');
        $v->validar();

        $meta = $this->metas->buscarDeUsuario($metaId, $usuarioId)
            ?? throw new ExcepcionNoEncontrado('Meta de ahorro no encontrada.');
        if ($meta['estado'] !== 'activa') {
            throw new ExcepcionReglaNegocio('Solo puedes aportar a metas activas.', 'META_NO_ACTIVA');
        }

        $this->transaccion->ejecutar(function () use ($meta, $metaId, $monto, $fecha): void {
            $this->metas->crearAporte($metaId, $monto, $fecha);
            $ahorrado = Dinero::redondear($meta['monto_inicial']) + Dinero::redondear($meta['aportado']) + $monto;
            if (!Dinero::esMayor($meta['monto_objetivo'], $ahorrado)) {
                $this->metas->cambiarEstado($metaId, 'completada');
            }
        });

        return $this->obtener($usuarioId, $metaId);
    }

    /** Cancelar libera el cupo: ya no cuenta dentro de las 3 metas activas. */
    public function cancelar(int $usuarioId, int $metaId): void
    {
        $meta = $this->metas->buscarDeUsuario($metaId, $usuarioId)
            ?? throw new ExcepcionNoEncontrado('Meta de ahorro no encontrada.');
        if ($meta['estado'] !== 'activa') {
            throw new ExcepcionReglaNegocio('Solo se pueden cancelar metas activas.', 'META_NO_ACTIVA');
        }
        $this->metas->cambiarEstado($metaId, 'cancelada');
    }

    /** @return array{0:float,1:float,2:DateTimeImmutable} objetivo, inicial, fecha objetivo */
    private function leerPlanDeAhorro(array $datos, Validador $v): array
    {
        $objetivo = $v->monto('monto_objetivo');
        $inicial = $v->monto('monto_inicial', true, false) ?? 0.0;
        $fecha = $v->fecha('fecha_objetivo', false);
        $meses = $v->entero('meses', 1, 600, false);

        if ($fecha === null && $meses === null && !$v->hayErrores()) {
            $v->agregarError('meses', 'Indica en cuántos meses ("meses") o una fecha límite ("fecha_objetivo").');
        }

        $hoy = $this->reloj->hoy();
        $fechaObjetivo = $fecha !== null
            ? new DateTimeImmutable($fecha)
            : $hoy->modify('+' . ($meses ?? 1) . ' months');

        return [$objetivo ?? 0.0, $inicial, $fechaObjetivo];
    }

    private function mapear(array $meta): array
    {
        $hoy = $this->reloj->hoy();
        $objetivo = Dinero::redondear($meta['monto_objetivo']);
        $ahorrado = Dinero::redondear($meta['monto_inicial']) + Dinero::redondear($meta['aportado']);
        $falta = max(0.0, Dinero::redondear($objetivo - $ahorrado));
        $fechaObjetivo = new DateTimeImmutable($meta['fecha_objetivo']);
        $mesesRestantes = $fechaObjetivo > $hoy ? $this->calculadora->mesesHasta($hoy, $fechaObjetivo) : 0;

        return [
            'id'                  => (int) $meta['id'],
            'nombre'              => $meta['nombre'],
            'descripcion'         => $meta['descripcion'],
            'motivacion'          => $meta['motivacion'],
            'monto_objetivo'      => $objetivo,
            'monto_inicial'       => Dinero::redondear($meta['monto_inicial']),
            'fecha_inicio'        => $meta['fecha_inicio'],
            'fecha_objetivo'      => $meta['fecha_objetivo'],
            'meses_plazo'         => (int) $meta['meses_plazo'],
            'cuota_mensual'       => Dinero::redondear($meta['cuota_mensual']),
            'estado'              => $meta['estado'],
            'ahorrado'            => $ahorrado,
            'falta'               => $falta,
            'porcentaje'          => min(100.0, Dinero::porcentaje($ahorrado, $objetivo)),
            'meses_restantes'     => $mesesRestantes,
            'cuota_sugerida_hoy'  => $mesesRestantes > 0 ? Dinero::redondear($falta / $mesesRestantes) : $falta,
        ];
    }
}
