<?php
declare(strict_types=1);

namespace App\Controlador;

use App\Infraestructura\Respuesta;
use App\Infraestructura\Solicitud;
use App\Repositorio\RepositorioCatalogo;

/** Catalogo de secciones sugeridas (Estudio, Comida, Servicios basicos...). */
final class CatalogoControlador
{
    public function __construct(private readonly RepositorioCatalogo $catalogo)
    {
    }

    public function listar(Solicitud $s): Respuesta
    {
        return Respuesta::ok(array_map(
            fn (array $f) => ['id' => (int) $f['id'], 'nombre' => $f['nombre'], 'descripcion' => $f['descripcion'], 'icono' => $f['icono']],
            $this->catalogo->todos()
        ));
    }
}
