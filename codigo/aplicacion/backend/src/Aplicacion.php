<?php
declare(strict_types=1);

namespace App;

use App\Controlador\AcumuladoControlador;
use App\Controlador\AutenticacionControlador;
use App\Controlador\CatalogoControlador;
use App\Controlador\ExportacionControlador;
use App\Controlador\GastoControlador;
use App\Controlador\MetaAhorroControlador;
use App\Controlador\PlanControlador;
use App\Controlador\PresupuestoControlador;
use App\Controlador\SeccionControlador;
use App\Dominio\CalculadoraAcumulado;
use App\Dominio\CalculadoraAhorro;
use App\Dominio\Reloj;
use App\Excepcion\ExcepcionApp;
use App\Infraestructura\Configuracion;
use App\Infraestructura\Enrutador;
use App\Infraestructura\Jwt;
use App\Infraestructura\Registro;
use App\Infraestructura\Respuesta;
use App\Infraestructura\Solicitud;
use App\Infraestructura\TransaccionPdo;
use App\Repositorio\RepositorioAcumuladoPdo;
use App\Repositorio\RepositorioCatalogoPdo;
use App\Repositorio\RepositorioGastosPdo;
use App\Repositorio\RepositorioMetasPdo;
use App\Repositorio\RepositorioPlanesPdo;
use App\Repositorio\RepositorioPresupuestosPdo;
use App\Repositorio\RepositorioSeccionesPdo;
use App\Repositorio\RepositorioUsuariosPdo;
use App\Servicio\AcumuladoServicio;
use App\Servicio\AutenticacionServicio;
use App\Servicio\GastoServicio;
use App\Servicio\MetaAhorroServicio;
use App\Servicio\PlanServicio;
use App\Servicio\PresupuestoServicio;
use App\Servicio\SeccionServicio;
use PDOException;
use Throwable;

/**
 * Punto de composicion: arma todas las dependencias (inyeccion manual),
 * registra las rutas y convierte cualquier excepcion en una respuesta JSON.
 */
final class Aplicacion
{
    public function __construct(private readonly string $raiz)
    {
        Configuracion::cargar($raiz . '/.env');
        date_default_timezone_set(Configuracion::obtener('ZONA_HORARIA', 'America/Lima'));
    }

    public function ejecutar(): void
    {
        $this->enviarCabecerasCors();
        try {
            if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
                Respuesta::sinContenido()->enviar();
                return;
            }
            $solicitud = Solicitud::desdeGlobales();
            if ($solicitud->ruta === '/') {
                header('Location: /docs/');
                http_response_code(302);
                return;
            }
            $respuesta = $this->construirEnrutador()->despachar($solicitud);
        } catch (ExcepcionApp $e) {
            if ($e->estadoHttp() >= 500) {
                Registro::error($e->getMessage(), ['previa' => $e->getPrevious()?->getMessage()]);
            }
            $respuesta = Respuesta::error($e->estadoHttp(), $e->codigoError(), $e->getMessage(), $e->detalles());
        } catch (PDOException $e) {
            Registro::error('Error de base de datos', ['error' => $e->getMessage()]);
            $respuesta = Respuesta::error(500, 'ERROR_BASE_DATOS', 'No se pudo completar la operación. Intenta de nuevo.');
        } catch (Throwable $e) {
            Registro::error('Error inesperado', ['error' => $e->getMessage(), 'en' => $e->getFile() . ':' . $e->getLine()]);
            $respuesta = Respuesta::error(500, 'ERROR_INTERNO', 'Ocurrió un error inesperado.');
        }
        $respuesta->enviar();
    }

    private function enviarCabecerasCors(): void
    {
        header('Access-Control-Allow-Origin: ' . Configuracion::obtener('CORS_ORIGEN', '*'));
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    }

    private function construirEnrutador(): Enrutador
    {
        $jwt = $this->crearJwt();
        $controladores = $this->crearControladores($jwt);
        $enrutador = new Enrutador($jwt);

        $this->rutasAutenticacion($enrutador, $controladores);
        $this->rutasPlanes($enrutador, $controladores);
        $this->rutasPresupuesto($enrutador, $controladores);
        $this->rutasGastos($enrutador, $controladores);
        $this->rutasMetas($enrutador, $controladores);

        return $enrutador;
    }

    private function crearJwt(): Jwt
    {
        $secreto = Configuracion::obtener('JWT_SECRETO', '')
            ?: throw new ExcepcionApp('Falta JWT_SECRETO en el archivo .env', 500, 'CONFIGURACION');
        return new Jwt($secreto, (int) Configuracion::obtener('JWT_DURACION', '7200'));
    }

    /** Arma repositorios y servicios (inyeccion manual de dependencias) y devuelve los controladores. */
    private function crearControladores(Jwt $jwt): array
    {
        $reloj = new Reloj();
        $transaccion = new TransaccionPdo();

        $repoUsuarios = new RepositorioUsuariosPdo();
        $repoPlanes = new RepositorioPlanesPdo();
        $repoCatalogo = new RepositorioCatalogoPdo();
        $repoPresupuestos = new RepositorioPresupuestosPdo();
        $repoSecciones = new RepositorioSeccionesPdo();
        $repoGastos = new RepositorioGastosPdo();
        $repoMetas = new RepositorioMetasPdo();

        $planes = new PlanServicio($repoPlanes, $reloj);

        return [
            'autenticacion' => new AutenticacionControlador(new AutenticacionServicio($repoUsuarios, $jwt, $reloj)),
            'plan'          => new PlanControlador($planes),
            'catalogo'      => new CatalogoControlador($repoCatalogo),
            'presupuesto'   => new PresupuestoControlador(new PresupuestoServicio($repoPresupuestos, $repoSecciones, $planes)),
            'seccion'       => new SeccionControlador(new SeccionServicio($repoSecciones, $repoPresupuestos, $repoCatalogo, $planes, $transaccion)),
            'gasto'         => new GastoControlador(new GastoServicio($repoGastos, $repoSecciones, $reloj)),
            'acumulado'     => new AcumuladoControlador(new AcumuladoServicio(new RepositorioAcumuladoPdo(), new CalculadoraAcumulado(), $reloj)),
            'meta'          => new MetaAhorroControlador(new MetaAhorroServicio($repoMetas, new CalculadoraAhorro(), $reloj, $transaccion)),
            'exportacion'   => new ExportacionControlador($repoPresupuestos, $repoGastos),
        ];
    }

    private function rutasAutenticacion(Enrutador $r, array $c): void
    {
        $r->agregar('GET', '/api/salud', fn () => Respuesta::ok(['estado' => 'ok']), false);
        $r->agregar('POST', '/api/autenticacion/registro', [$c['autenticacion'], 'registrar'], false);
        $r->agregar('POST', '/api/autenticacion/ingreso', [$c['autenticacion'], 'ingresar'], false);
        $r->agregar('GET', '/api/autenticacion/perfil', [$c['autenticacion'], 'perfil']);
        $r->agregar('PUT', '/api/autenticacion/preferencias', [$c['autenticacion'], 'actualizarPreferencias']);
        // Recuperacion de contrasena con pregunta de seguridad.
        $r->agregar('GET', '/api/autenticacion/preguntas-seguridad', [$c['autenticacion'], 'preguntasSeguridad'], false);
        $r->agregar('PUT', '/api/autenticacion/pregunta-seguridad', [$c['autenticacion'], 'configurarPreguntaSeguridad']);
        $r->agregar('POST', '/api/autenticacion/recuperacion/pregunta', [$c['autenticacion'], 'preguntaDeRecuperacion'], false);
        $r->agregar('POST', '/api/autenticacion/recuperacion', [$c['autenticacion'], 'recuperarContrasena'], false);
    }

    private function rutasPlanes(Enrutador $r, array $c): void
    {
        $r->agregar('GET', '/api/planes', [$c['plan'], 'listarPlanes'], false);
        $r->agregar('GET', '/api/catalogo-secciones', [$c['catalogo'], 'listar'], false);
        $r->agregar('GET', '/api/suscripcion', [$c['plan'], 'miSuscripcion']);
        $r->agregar('POST', '/api/suscripcion', [$c['plan'], 'contratar']);
    }

    private function rutasPresupuesto(Enrutador $r, array $c): void
    {
        $r->agregar('PUT', '/api/presupuestos/{anio}/{mes}', [$c['presupuesto'], 'definir']);
        $r->agregar('GET', '/api/presupuestos/{anio}/{mes}', [$c['presupuesto'], 'resumen']);
        $r->agregar('GET', '/api/presupuestos/{anio}/{mes}/exportar', [$c['exportacion'], 'gastosCsv']);
        $r->agregar('GET', '/api/acumulado', [$c['acumulado'], 'resumen']);
        $r->agregar('POST', '/api/presupuestos/{anio}/{mes}/secciones', [$c['seccion'], 'crear']);
        $r->agregar('PUT', '/api/secciones/{id}', [$c['seccion'], 'actualizar']);
        $r->agregar('DELETE', '/api/secciones/{id}', [$c['seccion'], 'eliminar']);
    }

    private function rutasGastos(Enrutador $r, array $c): void
    {
        $r->agregar('GET', '/api/secciones/{id}/gastos', [$c['gasto'], 'listar']);
        $r->agregar('POST', '/api/secciones/{id}/gastos', [$c['gasto'], 'crear']);
        $r->agregar('PUT', '/api/gastos/{id}', [$c['gasto'], 'actualizar']);
        $r->agregar('DELETE', '/api/gastos/{id}', [$c['gasto'], 'eliminar']);
    }

    private function rutasMetas(Enrutador $r, array $c): void
    {
        $r->agregar('POST', '/api/metas/simulador', [$c['meta'], 'simular']);
        $r->agregar('POST', '/api/metas', [$c['meta'], 'empezar']);
        $r->agregar('GET', '/api/metas', [$c['meta'], 'listar']);
        $r->agregar('GET', '/api/metas/{id}', [$c['meta'], 'obtener']);
        $r->agregar('POST', '/api/metas/{id}/aportes', [$c['meta'], 'aportar']);
        $r->agregar('DELETE', '/api/metas/{id}', [$c['meta'], 'cancelar']);
    }
}
