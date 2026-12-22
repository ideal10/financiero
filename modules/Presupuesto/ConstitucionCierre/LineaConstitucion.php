<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConstitucionCierre;

/**
 * Un rubro de un RP con lo que queda de él al cierre: `valor` es lo que se
 * constituye, el saldo por obligar (reservas) o por pagar (cuentas por pagar).
 */
final readonly class LineaConstitucion
{
    public const string FUNCIONAMIENTO = 'Funcionamiento';

    public const string DEUDA = 'Servicio de la deuda';

    public const string INVERSION = 'Inversión';

    /**
     * Las vigencias del gasto de reservas y de cuentas por pagar (también las
     * de vigencias futuras). Su saldo no se vuelve a constituir: fenece.
     */
    private const array VIGENCIAS_DEL_REZAGO = ['2', '3', '5', '6'];

    public function __construct(
        public string $llave,
        public string $rp,
        public string $cdp,
        public string $fechaRp,
        public string $documento,
        public string $tercero,
        public string $objeto,
        public string $contrato,
        public string $rubro,
        public string $descripcion,
        public string $cuenta,
        public string $bpim,
        public string $indicador,
        public string $meta,
        public string $cpc,
        public string $fuente,
        public string $dependencia,
        public string $vigenciaGasto,
        public string $medioPago,
        public float $compromiso,
        public float $obligacion,
        public float $pago,
        public float $valor,
        public string $soporte = '',
        public bool $anticipo = false,
        public string $justificacion = '',
    ) {
    }

    /** Una fila de `ccpet_cierre_constitucion_det`. */
    public static function fromRow(object $fila): self
    {
        return new self(
            (string) $fila->llave,
            (string) $fila->rp,
            (string) $fila->cdp,
            (string) $fila->fecha_rp,
            (string) $fila->documento,
            (string) $fila->tercero,
            (string) $fila->objeto,
            (string) $fila->contrato,
            (string) $fila->rubro,
            (string) $fila->descripcion,
            (string) $fila->cuenta,
            (string) $fila->bpim,
            (string) $fila->indicador,
            (string) $fila->meta,
            (string) $fila->cpc,
            (string) $fila->fuente,
            (string) $fila->dependencia,
            (string) $fila->vigencia_gasto,
            (string) $fila->medio_pago,
            (float) $fila->compromiso,
            (float) $fila->obligacion,
            (float) $fila->pago,
            (float) $fila->valor,
            (string) $fila->soporte,
            (bool) $fila->anticipo,
            (string) $fila->justificacion,
        );
    }

    public function con(string $justificacion): self
    {
        return new self(...['justificacion' => $justificacion] + get_object_vars($this));
    }

    /**
     * Si ya venía de una reserva o de una cuenta por pagar: a 31 de diciembre
     * expira sin excepción (Decreto 1068 de 2015, arts. 2.8.1.7.3.2 y
     * 2.8.1.7.3.3) y no se puede constituir otra vez.
     */
    public function fenece(): bool
    {
        return in_array($this->vigenciaGasto, self::VIGENCIAS_DEL_REZAGO, true);
    }

    public function clase(): string
    {
        return match (true) {
            str_starts_with($this->cuenta, '2.3') || $this->bpim !== '' => self::INVERSION,
            str_starts_with($this->cuenta, '2.2') => self::DEUDA,
            default => self::FUNCIONAMIENTO,
        };
    }

    /**
     * Las columnas de `ccpet_cierre_constitucion_det`, sin la constitución.
     *
     * @return array<string, string|float|int|null>
     */
    public function toRow(): array
    {
        return [
            'llave' => $this->llave, 'rp' => $this->rp, 'cdp' => $this->cdp, 'fecha_rp' => $this->fechaRp === '' ? null : $this->fechaRp,
            'documento' => $this->documento, 'tercero' => mb_substr($this->tercero, 0, 300), 'objeto' => $this->objeto, 'contrato' => $this->contrato,
            'rubro' => $this->rubro, 'descripcion' => $this->descripcion, 'cuenta' => $this->cuenta, 'bpim' => $this->bpim, 'indicador' => $this->indicador,
            'meta' => $this->meta, 'cpc' => $this->cpc, 'fuente' => $this->fuente, 'dependencia' => $this->dependencia, 'vigencia_gasto' => $this->vigenciaGasto,
            'medio_pago' => $this->medioPago, 'compromiso' => $this->compromiso, 'obligacion' => $this->obligacion, 'pago' => $this->pago, 'valor' => $this->valor,
            'soporte' => mb_substr($this->soporte, 0, 500), 'anticipo' => (int) $this->anticipo, 'justificacion' => $this->justificacion,
        ];
    }

    /**
     * @return array<string, string|float|bool>
     */
    public function toArray(): array
    {
        return [
            'llave' => $this->llave, 'rp' => $this->rp, 'cdp' => $this->cdp, 'fecha' => self::fecha($this->fechaRp),
            'documento' => $this->documento, 'tercero' => $this->tercero, 'objeto' => $this->objeto, 'contrato' => $this->contrato,
            'rubro' => $this->rubro, 'descripcion' => $this->descripcion, 'cpc' => $this->cpc, 'fuente' => $this->fuente, 'dependencia' => $this->dependencia,
            'vigencia_gasto' => $this->vigenciaGasto, 'medio_pago' => $this->medioPago, 'clase' => $this->clase(),
            'compromiso' => $this->compromiso, 'obligacion' => $this->obligacion, 'pago' => $this->pago, 'valor' => $this->valor,
            'soporte' => $this->soporte, 'anticipo' => $this->anticipo, 'justificacion' => $this->justificacion,
        ];
    }

    /** aaaa-mm-dd como dd/mm/aaaa. */
    public static function fecha(string $fecha): string
    {
        return implode('/', array_reverse(explode('-', substr($fecha, 0, 10))));
    }
}
