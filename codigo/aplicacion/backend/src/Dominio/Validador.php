<?php
declare(strict_types=1);

namespace App\Dominio;

use App\Excepcion\ExcepcionValidacion;
use DateTimeImmutable;

/**
 * Valida los datos de entrada. Acumula todos los errores y los lanza juntos
 * con validar(), para que el usuario vea todo lo que debe corregir de una vez.
 */
final class Validador
{
    public const MONTO_MAXIMO = 9_999_999_999.99;

    /** @var array<string,string> */
    private array $errores = [];

    public function __construct(private readonly array $datos)
    {
    }

    public function texto(string $campo, int $min = 1, int $max = 255, bool $obligatorio = true): ?string
    {
        $valor = $this->datos[$campo] ?? null;
        if ($valor === null || $valor === '') {
            if ($obligatorio) {
                $this->errores[$campo] = 'Este campo es obligatorio.';
            }
            return null;
        }
        if (!is_string($valor)) {
            $this->errores[$campo] = 'Debe ser un texto.';
            return null;
        }
        $valor = trim($valor);
        $largo = mb_strlen($valor);
        if ($largo < $min || $largo > $max) {
            $this->errores[$campo] = "Debe tener entre $min y $max caracteres.";
            return null;
        }
        return $valor;
    }

    public function correo(string $campo): ?string
    {
        $valor = $this->texto($campo, 5, 150);
        if ($valor !== null && !filter_var($valor, FILTER_VALIDATE_EMAIL)) {
            $this->errores[$campo] = 'Debe ser un correo válido.';
            return null;
        }
        return $valor !== null ? mb_strtolower($valor) : null;
    }

    public function monto(string $campo, bool $permitirCero = false, bool $obligatorio = true): ?float
    {
        $valor = $this->datos[$campo] ?? null;
        if ($valor === null || $valor === '') {
            if ($obligatorio) {
                $this->errores[$campo] = 'Este campo es obligatorio.';
            }
            return null;
        }
        if (is_bool($valor) || !is_numeric($valor)) {
            $this->errores[$campo] = 'Debe ser un número.';
            return null;
        }
        $numero = Dinero::redondear($valor);
        if ($numero < 0 || (!$permitirCero && $numero == 0.0)) {
            $this->errores[$campo] = $permitirCero ? 'No puede ser negativo.' : 'Debe ser mayor que cero.';
            return null;
        }
        if ($numero > self::MONTO_MAXIMO) {
            $this->errores[$campo] = 'El monto es demasiado grande.';
            return null;
        }
        return $numero;
    }

    public function entero(string $campo, int $min, int $max, bool $obligatorio = true): ?int
    {
        $valor = $this->datos[$campo] ?? null;
        if ($valor === null || $valor === '') {
            if ($obligatorio) {
                $this->errores[$campo] = 'Este campo es obligatorio.';
            }
            return null;
        }
        if (is_bool($valor) || filter_var($valor, FILTER_VALIDATE_INT) === false) {
            $this->errores[$campo] = 'Debe ser un número entero.';
            return null;
        }
        $numero = (int) $valor;
        if ($numero < $min || $numero > $max) {
            $this->errores[$campo] = "Debe estar entre $min y $max.";
            return null;
        }
        return $numero;
    }

    /** @return string|null fecha en formato Y-m-d */
    public function fecha(string $campo, bool $obligatorio = true): ?string
    {
        $valor = $this->datos[$campo] ?? null;
        if ($valor === null || $valor === '') {
            if ($obligatorio) {
                $this->errores[$campo] = 'Este campo es obligatorio.';
            }
            return null;
        }
        $fecha = is_string($valor) ? DateTimeImmutable::createFromFormat('!Y-m-d', $valor) : false;
        if ($fecha === false || $fecha->format('Y-m-d') !== $valor) {
            $this->errores[$campo] = 'Debe tener formato AAAA-MM-DD (ej. 2026-12-31).';
            return null;
        }
        return $valor;
    }

    /** Valida que el valor sea uno de los permitidos (ej. paletas de color). */
    public function opcion(string $campo, array $permitidas, bool $obligatorio = true): ?string
    {
        $valor = $this->datos[$campo] ?? null;
        if ($valor === null || $valor === '') {
            if ($obligatorio) {
                $this->errores[$campo] = 'Este campo es obligatorio.';
            }
            return null;
        }
        if (!is_string($valor) || !in_array($valor, $permitidas, true)) {
            $this->errores[$campo] = 'Debe ser uno de: ' . implode(', ', $permitidas) . '.';
            return null;
        }
        return $valor;
    }

    public function agregarError(string $campo, string $mensaje): void
    {
        $this->errores[$campo] = $mensaje;
    }

    public function hayErrores(): bool
    {
        return $this->errores !== [];
    }

    /** @throws ExcepcionValidacion si hubo algun error */
    public function validar(): void
    {
        if ($this->errores) {
            throw new ExcepcionValidacion($this->errores);
        }
    }

    /** Valida anio y mes que vienen en la URL. */
    public static function periodo(int $anio, int $mes): void
    {
        $errores = [];
        if ($anio < 2000 || $anio > 2100) {
            $errores['anio'] = 'El año debe estar entre 2000 y 2100.';
        }
        if ($mes < 1 || $mes > 12) {
            $errores['mes'] = 'El mes debe estar entre 1 y 12.';
        }
        if ($errores) {
            throw new ExcepcionValidacion($errores);
        }
    }
}
