<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresos;

use DateTimeImmutable;

/**
 * Los filtros de la ejecución de ingresos, como los de la pantalla legacy: el
 * rango de fechas (sus años son las vigencias que se leen), la base de la
 * red, la dependencia, el medio de pago (CSF o SSF), la vigencia del gasto,
 * las fuentes, el clasificador de ingresos y el nivel de las cuentas (de 1 a
 * 9). Vacío es "todos".
 */
final readonly class FiltrosIngresos
{
    public const array NIVELES = ['1', '2', '3', '4', '5', '6', '7', '8', '9'];

    /**
     * @param  list<string>  $fuentes
     * @param  list<string>  $vigenciasGasto  varias vigencias del gasto, para el reporte PAC; esta pantalla filtra por una
     */
    public function __construct(
        public string $fechaInicial,
        public string $fechaFinal,
        public string $unidad = '',
        public string $seccion = '',
        public string $medioPago = '',
        public string $vigenciaGasto = '',
        public array $fuentes = [],
        public string $clasificador = '',
        public string $nivel = '',
        public array $vigenciasGasto = [],
    ) {
    }

    /**
     * Los filtros del formulario (fechas `dd/mm/aaaa` o `aaaa-mm-dd`).
     *
     * @param  array<string, mixed>  $entrada
     *
     * @throws InvalidEjecucionIngresos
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
        $clasificador = $texto('clasificador');
        if ($clasificador !== '' && ! ctype_digit($clasificador)) {
            $errores['clasificador'][] = 'El clasificador no es válido.';
        }
        $nivel = $texto('nivel');
        if ($nivel !== '' && ! in_array($nivel, self::NIVELES, true)) {
            $errores['nivel'][] = 'El nivel va de 1 a 9.';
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
            throw new InvalidEjecucionIngresos('Revise los filtros.', $errores);
        }

        return new self(
            (string) $fechaInicial,
            (string) $fechaFinal,
            $codigos['unidad'],
            $codigos['seccion'],
            $medioPago,
            $codigos['vigencia_gasto'],
            array_values(array_unique($fuentes)),
            $clasificador,
            $nivel,
        );
    }

    /**
     * Las vigencias que se leen: los años de las dos fechas, como la legacy
     * (`vigencia = año inicial OR vigencia = año final`).
     *
     * @return list<string>
     */
    public function vigencias(): array
    {
        return array_values(array_unique([substr($this->fechaInicial, 0, 4), substr($this->fechaFinal, 0, 4)]));
    }

    /**
     * @return array{fecha_inicial: string, fecha_final: string, unidad: string, seccion: string, medio_pago: string, vigencia_gasto: string, fuentes: list<string>, clasificador: string, nivel: string}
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
            'fuentes' => $this->fuentes,
            'clasificador' => $this->clasificador,
            'nivel' => $this->nivel,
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
