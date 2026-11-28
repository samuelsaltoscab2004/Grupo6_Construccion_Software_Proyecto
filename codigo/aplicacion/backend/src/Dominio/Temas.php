<?php
declare(strict_types=1);

namespace App\Dominio;

/**
 * Paletas y modos de apariencia permitidos. Los colores concretos viven en el
 * frontend (src/utilidades/temas.js); aqui solo se valida lo que se guarda.
 */
final class Temas
{
    public const PALETA_PREDETERMINADA = 'esmeralda';
    public const MODO_PREDETERMINADO = 'sistema';

    public const PALETAS = [
        'esmeralda', 'zafiro', 'borgona', 'grafito', 'lavanda', 'atardecer',
        'oceano', 'bosque', 'peonia', 'medianoche', 'arena', 'onix',
    ];

    public const MODOS = ['claro', 'oscuro', 'sistema'];
}
