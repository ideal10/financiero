<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosCpc;

use DateTimeImmutable;
use Modules\Presupuesto\EjecucionGastos\InvalidEjecucionGastos;

/**
 * Los filtros de la ejecución de gastos por CPC: el rango de fechas, la
 * sección presupuestal de la red, la dependencia, el medio de pago, la
 * vigencia del gasto, las fuentes, el clasificador de gastos y la casilla "solo bienes y servicios
 * diferentes de activos" (las cuentas 2.1.2.02).
 */
final readonly class FiltrosGastosCpc
{
    /** Las cuentas de la casilla "Bienes y servicios diferentes de activos" de la legacy. */
    public const string BIENES_Y_SERVICIOS = '2.1.2.02';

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
        public array $fuentes = [],
        public bool $soloBienesYServicios = false,
        public string $clasificador = '',
    ) {
    }

    /**
     * Los filtros tal como llegan del formulario (POST de la pantalla o GET
     * del PDF y el Excel).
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
            array_values(array_unique($fuentes)),
            in_array($texto('solo_bienes_servicios'), ['1', 'true', 'on'], true),
            $clasificador,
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
     * @return array{fecha_inicial: string, fecha_final: string, unidad: string, seccion: string, medio_pago: string, vigencia_gasto: string, fuentes: list<string>, solo_bienes_servicios: bool, clasificador: string}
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
            'solo_bienes_servicios' => $this->soloBienesYServicios,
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
