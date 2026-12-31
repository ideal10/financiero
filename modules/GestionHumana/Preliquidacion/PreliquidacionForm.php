<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Preliquidacion;

use DateTimeImmutable;
use Modules\GestionHumana\Prestacion\Mes;

/**
 * Lo que se escribe en una preliquidación. El nombre, el salario, los días que quitan las
 * novedades y los valores del sueldo los pone CalculoPreliquidacion.
 */
final readonly class PreliquidacionForm
{
    /** La descripción se copia en cada renglón, donde caben 200 letras. */
    private const int MAX_DESCRIPCION = 200;

    private const int MAX_DIAS = 366;

    /**
     * @param  string  $fecha  Y-m-d
     * @param  list<array{contrato: int, cargo: int|null, dias: int|null, auxilios: bool|null, aportes: Aportes|null}>  $sueldos
     *     sin cargo, todos los que tuvo en el mes; un null se llena con lo que se propone
     * @param  list<array{contrato: int, cargo: int|null, horas: array<string, mixed>, aportes: Aportes|null}>  $horas
     * @param  list<array{variable: string, contrato: int, dias: int|null, valor: float|null, motivo: string, aportes: Aportes|null, anterior?: float}>  $pagos
     *     anterior, el valor que se deja si ya no se puede calcular
     */
    public function __construct(public string $fecha, public Mes $mes, public string $descripcion, public array $sueldos, public array $horas, public array $pagos)
    {
    }

    /**
     * @param  array<array-key, mixed>  $input  fecha, mes (AAAA-MM), descripcion, sueldos, horas y pagos
     * @param  bool  $completo  si se va a guardar; para calcular basta el mes
     *
     * @throws InvalidPreliquidacion
     */
    public static function fromInput(array $input, bool $completo = true): self
    {
        if (preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/', self::texto($input, 'mes'), $mes) !== 1) {
            throw new InvalidPreliquidacion('Escoja el mes que se paga.', 'mes');
        }
        $fecha = self::texto($input, 'fecha');
        $dia = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if ($completo && ($dia === false || $dia->format('Y-m-d') !== $fecha)) {
            throw new InvalidPreliquidacion('Escriba la fecha.', 'fecha');
        }
        $descripcion = self::texto($input, 'descripcion');
        if ($completo && ($descripcion === '' || mb_strlen($descripcion) > self::MAX_DESCRIPCION)) {
            throw new InvalidPreliquidacion($descripcion === '' ? 'Escriba la descripción.' : 'La descripción puede tener hasta '.self::MAX_DESCRIPCION.' letras.', 'descripcion');
        }

        $form = new self(
            $fecha,
            new Mes((int) $mes[1], (int) $mes[2]),
            $descripcion,
            array_map(static fn (array $fila): array => [
                'contrato' => self::contrato($fila), 'cargo' => self::entero($fila, 'cargo'), 'dias' => self::dias($fila), 'auxilios' => isset($fila['auxilios']) ? (bool) $fila['auxilios'] : null, 'aportes' => self::aportes($fila),
            ], self::filas($input, 'sueldos')),
            array_map(static fn (array $fila): array => ['contrato' => self::contrato($fila), 'cargo' => self::entero($fila, 'cargo'), 'horas' => is_array($fila['horas'] ?? null) ? $fila['horas'] : [], 'aportes' => self::aportes($fila)], self::filas($input, 'horas')),
            array_map(static fn (array $fila): array => [
                'variable' => self::texto($fila, 'variable'), 'contrato' => self::contrato($fila), 'dias' => self::dias($fila), 'valor' => self::valor($fila), 'motivo' => self::texto($fila, 'motivo'), 'aportes' => self::aportes($fila),
            ], self::filas($input, 'pagos')),
        );
        if ($completo && $form->sueldos === [] && $form->horas === [] && $form->pagos === []) {
            throw new InvalidPreliquidacion('Agregue al menos un pago.');
        }

        return $form;
    }

    /** @param  array<array-key, mixed>  $fila */
    private static function texto(array $fila, string $campo): string
    {
        return is_scalar($fila[$campo] ?? null) ? trim((string) $fila[$campo]) : '';
    }

    /**
     * @param  array<array-key, mixed>  $input
     * @return list<array<array-key, mixed>>
     */
    private static function filas(array $input, string $campo): array
    {
        return array_values(array_filter(is_array($input[$campo] ?? null) ? $input[$campo] : [], is_array(...)));
    }

    /** @param  array<array-key, mixed>  $fila */
    private static function contrato(array $fila): int
    {
        return self::entero($fila, 'contrato') ?? throw new InvalidPreliquidacion('Falta el contrato de un pago. Recargue la página.');
    }

    /** @param  array<array-key, mixed>  $fila */
    private static function entero(array $fila, string $campo): ?int
    {
        return (int) self::texto($fila, $campo) > 0 ? (int) self::texto($fila, $campo) : null;
    }

    /** @param  array<array-key, mixed>  $fila */
    private static function dias(array $fila): ?int
    {
        if (self::texto($fila, 'dias') === '') {
            return null;
        }
        $dias = filter_var(self::texto($fila, 'dias'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => self::MAX_DIAS]]);

        return $dias === false ? throw new InvalidPreliquidacion('Los días se escriben en números enteros, sin negativos.', 'dias') : $dias;
    }

    /** @param  array<array-key, mixed>  $fila */
    private static function valor(array $fila): ?float
    {
        $valor = self::texto($fila, 'valor');

        return match (true) {
            $valor === '' => null,
            ! is_numeric($valor) || $valor < 0 => throw new InvalidPreliquidacion('Los valores se escriben en números, sin negativos.', 'valor'),
            default => round((float) $valor),
        };
    }

    /** @param  array<array-key, mixed>  $fila */
    private static function aportes(array $fila): ?Aportes
    {
        return is_array($fila['aportes'] ?? null) ? Aportes::fromInput($fila['aportes']) : null;
    }
}
