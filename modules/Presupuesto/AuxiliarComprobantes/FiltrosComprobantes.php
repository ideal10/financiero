<?php

declare(strict_types=1);

namespace Modules\Presupuesto\AuxiliarComprobantes;

use DateTimeImmutable;

/**
 * Lo que pide el auxiliar por comprobante: el tipo de comprobante, el rango
 * de fechas y el rubro de la fila de la ejecución desde la que se abrió.
 *
 * Los nombres de los parámetros son los de ccp-auxiliarporcomprobante.php
 * (`tipo_comprobante`, `fechaIni`, `fechaFin`, `seccion_presupuestal`,
 * `medio_pago`, `vigencia_gasto`, `fuente`, `cuenta_f`, `bpim_inv`,
 * `programatico_inv`), porque los arman las ejecuciones de gastos e
 * inversión, también las legacy que siguen abiertas. Una dependencia, medio
 * de pago o vigencia del gasto vacío, `-1` o `todos` no filtra.
 * `vigencia_fiscal` ya no se usa: la legacy la reemplazaba por el año de la
 * fecha inicial. Una fila de proyecto (con BPIN o indicador) sin cuenta lee
 * la cuenta 2.3, como la ejecución de inversión.
 */
final readonly class FiltrosComprobantes
{
    public const string DISPONIBILIDAD = 'disponibilidad';

    public const string COMPROMISO = 'compromiso';

    public const string OBLIGACION = 'obligacion';

    public const string EGRESO = 'egreso';

    /** La cuenta de la inversión. */
    public const string INVERSION = '2.3';

    /** El tipo de comprobante y su nombre en plural, para el título. */
    public const array TIPOS = [
        self::DISPONIBILIDAD => 'Disponibilidades',
        self::COMPROMISO => 'Compromisos',
        self::OBLIGACION => 'Obligaciones',
        self::EGRESO => 'Egresos',
    ];

    public function __construct(
        public string $tipo,
        public string $fechaInicial,
        public string $fechaFinal,
        public string $dependencia = '',
        public string $medioPago = '',
        public string $vigenciaGasto = '',
        public string $fuente = '',
        public string $cuenta = '',
        public string $bpin = '',
        public string $indicador = '',
        public bool $porCuenta = false,
    ) {
    }

    /**
     * @param  array<string, mixed>  $entrada  la URL o el formulario
     *
     * @throws InvalidAuxiliarComprobantes
     */
    public static function desde(array $entrada): self
    {
        $texto = static fn (string $clave): string => is_scalar($entrada[$clave] ?? null) ? trim((string) $entrada[$clave]) : '';
        $todos = static fn (string $clave): string => in_array(mb_strtolower($texto($clave)), ['', '-1', 'todos'], true) ? '' : $texto($clave);

        $errores = [];
        $tipo = $texto('tipo_comprobante');
        if (! isset(self::TIPOS[$tipo])) {
            $errores['tipo_comprobante'][] = 'El tipo de comprobante es disponibilidad, compromiso, obligacion o egreso.';
        }
        $inicial = self::fecha($texto('fechaIni'));
        $final = self::fecha($texto('fechaFin'));
        if ($inicial === null) {
            $errores['fechaIni'][] = 'La fecha inicial no es válida.';
        }
        if ($final === null) {
            $errores['fechaFin'][] = 'La fecha final no es válida.';
        } elseif ($inicial !== null && $final < $inicial) {
            $errores['fechaFin'][] = 'La fecha final es anterior a la inicial.';
        }
        if ($errores !== []) {
            throw new InvalidAuxiliarComprobantes('Revise los filtros.', $errores);
        }

        $bpin = $texto('bpim_inv');
        $indicador = $texto('programatico_inv');
        $cuenta = $texto('cuenta_f');
        if ($cuenta === '' && ($bpin !== '' || $indicador !== '')) {
            $cuenta = self::INVERSION;
        }

        return new self(
            $tipo,
            (string) $inicial,
            (string) $final,
            $todos('seccion_presupuestal'),
            mb_strtoupper($todos('medio_pago')),
            $todos('vigencia_gasto'),
            $texto('fuente'),
            $cuenta,
            $bpin,
            $indicador,
            in_array($texto('por_cuenta'), ['1', 'true', 'checked'], true),
        );
    }

    /**
     * Una fecha `d/m/Y` (la de los enlaces) o `Y-m-d`, como `Y-m-d`.
     */
    public static function fecha(string $valor): ?string
    {
        foreach (['!d/m/Y', '!Y-m-d'] as $formato) {
            $fecha = DateTimeImmutable::createFromFormat($formato, $valor);
            if ($fecha !== false && DateTimeImmutable::getLastErrors() === false) {
                return $fecha->format('Y-m-d');
            }
        }

        return null;
    }

    /**
     * Los años de las dos fechas: la vigencia de los documentos.
     *
     * @return list<string>
     */
    public function vigencias(): array
    {
        return array_values(array_unique([substr($this->fechaInicial, 0, 4), substr($this->fechaFinal, 0, 4)]));
    }

    /**
     * Una fila de proyecto: con BPIN o indicador, o de la cuenta 2.3.
     */
    public function esInversion(): bool
    {
        return $this->bpin !== '' || $this->indicador !== '' || str_starts_with($this->cuenta, self::INVERSION);
    }

    public function rango(): string
    {
        $mostrar = static fn (string $fecha): string => implode('/', array_reverse(explode('-', $fecha)));

        return $mostrar($this->fechaInicial).' a '.$mostrar($this->fechaFinal);
    }

    /**
     * Los filtros con los nombres de la URL, para el PDF y el Excel.
     *
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        return [
            'tipo_comprobante' => $this->tipo,
            'fechaIni' => $this->fechaInicial,
            'fechaFin' => $this->fechaFinal,
            'seccion_presupuestal' => $this->dependencia,
            'medio_pago' => $this->medioPago,
            'vigencia_gasto' => $this->vigenciaGasto,
            'fuente' => $this->fuente,
            'cuenta_f' => $this->cuenta,
            'bpim_inv' => $this->bpin,
            'programatico_inv' => $this->indicador,
            'por_cuenta' => $this->porCuenta ? '1' : '0',
        ];
    }
}
