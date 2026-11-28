<?php
declare(strict_types=1);

namespace App\Servicio;

use App\Dominio\Dinero;
use App\Dominio\Reloj;
use App\Dominio\Validador;
use App\Excepcion\ExcepcionValidacion;
use App\Repositorio\RepositorioPlanes;

/** Planes (gratuito, mensual, anual) y suscripcion simulada del usuario. */
class PlanServicio
{
    public function __construct(
        private readonly RepositorioPlanes $planes,
        private readonly Reloj $reloj
    ) {
    }

    public function listar(): array
    {
        return array_map([$this, 'mapear'], $this->planes->todos());
    }

    /** Plan vigente del usuario (gratuito si no tiene suscripcion activa). */
    public function planDe(int $usuarioId): array
    {
        return $this->mapear($this->planes->vigenteDeUsuario($usuarioId, $this->reloj->hoy()->format('Y-m-d')));
    }

    /** El pago es SIMULADO: no se cobra nada, solo se registra la suscripcion. */
    public function contratar(int $usuarioId, array $datos): array
    {
        $v = new Validador($datos);
        $codigo = $v->texto('plan', 3, 20);
        $v->validar();

        $plan = $this->planes->buscarPorCodigo($codigo);
        if ($plan === null || $plan['codigo'] === 'gratuito') {
            throw new ExcepcionValidacion(['plan' => 'Elige "mensual" o "anual".']);
        }

        $hoy = $this->reloj->hoy();
        $fin = $hoy->modify('+' . (int) $plan['duracion_dias'] . ' days');

        $this->planes->cancelarActivas($usuarioId);
        $this->planes->crearSuscripcion(
            $usuarioId,
            (int) $plan['id'],
            $hoy->format('Y-m-d'),
            $fin->format('Y-m-d'),
            Dinero::redondear($plan['precio'])
        );

        return ['mensaje' => 'Suscripción activada (pago simulado).', 'plan' => $this->planDe($usuarioId)];
    }

    private function mapear(array $plan): array
    {
        return [
            'codigo'          => $plan['codigo'],
            'nombre'          => $plan['nombre'],
            'descripcion'     => $plan['descripcion'],
            'precio'          => Dinero::redondear($plan['precio']),
            'duracion_dias'   => $plan['duracion_dias'] !== null ? (int) $plan['duracion_dias'] : null,
            'max_secciones'   => $plan['max_secciones'] !== null ? (int) $plan['max_secciones'] : null,
            'vence_el'        => $plan['suscripcion_fin'] ?? null,
        ];
    }
}
