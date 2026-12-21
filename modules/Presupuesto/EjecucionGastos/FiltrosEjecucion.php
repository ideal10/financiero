<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastos;

use DateTimeImmutable;

/**
 * Los filtros de la ejecución de gastos, como los de la pantalla legacy: el
 * rango de fechas (sus años son las vigencias que se leen), la base de la
 * red, la dependencia, el medio de pago (CSF o SSF), la vigencia del gasto,
 * el tipo de gasto (el inicio de la cuenta: 2.1, 2.2, 2.3…), las fuentes y
 * el clasificador. Vacío es "todos".
 */
final readonly class FiltrosEjecucion
{
    /**
     * @param  list<string>  $fuentes
     */
    public function __construct(
        public string $fechaInicial,
        public string $fechaFinal,
        public string $unidad = '',
        public string $seccion = '',
        public string $medioPago = '',
        public string $vigenciaGasto = '',
        public string $tipoGasto = '',
        public array $fuentes = [],
        public string $clasificador = '',
    ) {
    }

    /**
     * Los filtros del formulario (fechas `dd/mm/aaaa` o `aaaa-mm-dd`).
     *
     * @param  array<string, mixed>  $entrada
     *
     * @throws InvalidEjecucionGastos
     */
    public static function desde(array $entrada): self
    {
        $texto = static fn (string $clave): string => is_scalar($entrada[$clave] ?? null) ? trim((string) $entrada[$clave]) : '';
        $errores = [];
        $fechaInicial = self::fecha($texto('fecha_inicial'));
        $fechaFinal = self::fecha($texto('fecha_final'));
        if ($fechaInicial === null) {
            $errores['fecha_inicial'][] = 'Escriba la fecha inicial.';
        }
        if ($fechaFinal === null) {
            $errores['fecha_final'][] = 'Escriba la fecha final.';
        }
        if ($fechaInicial !== null && $fechaFinal !== null && $fechaInicial > $fechaFinal) {
            $errores['fecha_final'][] = 'La fecha final no puede ser anterior a la inicial.';
        }
        $medioPago = strtoupper($texto('medio_pago'));
        if (! in_array($medioPago, ['', 'CSF', 'SSF'], true)) {
            $errores['medio_pago'][] = 'El medio de pago es CSF o SSF.';
        }
        $tipoGasto = $texto('tipo_gasto');
        if ($tipoGasto !== '' && preg_match('/^\d+(\.\d+)*$/', $tipoGasto) !== 1) {
            $errores['tipo_gasto'][] = 'El tipo de gasto no es válido.';
        }
        $clasificador = $texto('clasificador');
        if ($clasificador !== '' && ! ctype_digit($clasificador)) {
            $errores['clasificador'][] = 'El clasificador no es válido.';
        }
        $codigos = ['unidad' => $texto('unidad'), 'seccion' => $texto('seccion'), 'vigencia_gasto' => $texto('vigencia_gasto')];
        foreach ($codigos as $campo => $valor) {
            if ($valor !== '' && preg_match('/^[\w.\-]{1,20}$/u', $valor) !== 1) {
                $errores[$campo][] = 'El valor no es válido.';
            }
        }
        $fuentes = [];
        foreach (is_array($entrada['fuentes'] ?? null) ? $entrada['fuentes'] : [] as $fuente) {
            $fuente = is_scalar($fuente) ? trim((string) $fuente) : '';
            if ($fuente === '') {
                continue;
            }
            if (preg_match('/^[\w.\-]{1,30}$/u', $fuente) !== 1) {
                $errores['fuentes'][] = 'Una de las fuentes no es válida.';

                continue;
            }
            $fuentes[] = $fuente;
        }
        if ($errores !== []) {
            throw new InvalidEjecucionGastos('Revise los filtros.', $errores);
        }

        return new self(
            (string) $fechaInicial,
            (string) $fechaFinal,
            $codigos['unidad'],
            $codigos['seccion'],
            $medioPago,
            $codigos['vigencia_gasto'],
            $tipoGasto,
            array_values(array_unique($fuentes)),
            $clasificador,
        );
    }

    /**
     * Las vigencias que se leen: los años de las dos fechas, como
     * `vigencia_ini` y `vigencia_fin` de la legacy.
     *
     * @return list<string>
     */
    public function vigencias(): array
    {
        return array_values(array_unique([substr($this->fechaInicial, 0, 4), substr($this->fechaFinal, 0, 4)]));
    }

    /**
     * Si el tipo de gasto deja entrar la inversión: todos, el 2 o el 2.3. La
     * legacy, con otro tipo, igual leía las adiciones y los traslados de
     * inversión, que solo sumaban en los sectores.
     */
    public function incluyeInversion(): bool
    {
        return $this->tipoGasto === '' || str_starts_with('2.3', $this->tipoGasto) || str_starts_with($this->tipoGasto, '2.3');
    }

    /**
     * @return array{fecha_inicial: string, fecha_final: string, unidad: string, seccion: string, medio_pago: string, vigencia_gasto: string, tipo_gasto: string, fuentes: list<string>, clasificador: string}
     */
    public function toArray(): array
    {
        return [
            'fecha_inicial' => $this->fechaInicial,
            'fecha_final' => $this->fechaFinal,
            'unidad' => $this->unidad,
            'seccion' => $this->seccion,
            'medio_pago' => $this->medioPago,
            'vigencia_gasto' => $this->vigenciaGasto,
            'tipo_gasto' => $this->tipoGasto,
            'fuentes' => $this->fuentes,
            'clasificador' => $this->clasificador,
        ];
    }

    private static function fecha(string $valor): ?string
    {
        foreach (['!d/m/Y', '!Y-m-d'] as $formato) {
            $fecha = DateTimeImmutable::createFromFormat($formato, $valor);
            if ($fecha !== false && $fecha->format(substr($formato, 1)) === $valor) {
                return $fecha->format('Y-m-d');
            }
        }

        return null;
    }
}
