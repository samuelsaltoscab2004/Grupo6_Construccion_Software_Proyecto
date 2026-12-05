<?php
declare(strict_types=1);

namespace App\Dominio;

/**
 * Preguntas de seguridad para recuperar la contrasena.
 * La respuesta se normaliza (minusculas, sin tildes, espacios simples) antes de
 * guardarla con password_hash, para que "Lima" y " lima " cuenten como iguales.
 */
final class PreguntasSeguridad
{
    public const PREGUNTAS = [
        '¿Cuál fue el nombre de tu primera mascota?',
        '¿En qué ciudad naciste?',
        '¿Cuál es el segundo nombre de tu madre?',
        '¿Cómo se llamaba tu colegio de primaria?',
        '¿Cuál es tu comida favorita?',
        '¿Cómo se llamaba tu mejor amigo de la infancia?',
    ];

    /** Intentos fallidos permitidos antes de bloquear la recuperacion. */
    public const MAX_INTENTOS = 5;

    /** Minutos que dura el bloqueo. */
    public const MINUTOS_BLOQUEO = 15;

    public static function normalizarRespuesta(string $respuesta): string
    {
        $texto = mb_strtolower(trim($respuesta));
        $texto = strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']);
        return (string) preg_replace('/\s+/u', ' ', $texto);
    }
}
