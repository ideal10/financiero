<?php

declare(strict_types=1);

namespace Modules\Presupuesto\AuxiliarComprobantes;

/**
 * Una fila del auxiliar por comprobante: un documento (o un movimiento suyo,
 * el 201 o una reversión), con la cuenta y el CPC de su primera línea del
 * rubro (o de esa cuenta, con el detalle por cuenta), su valor y la cadena de
 * documentos a la que pertenece (CDP, RP, cuentas por pagar y egresos).
 */
final readonly class Comprobante
{
    public const string DOCUMENTO = 'documento';

    /** Una obligación o un egreso de nómina. */
    public const string NOMINA = 'nomina';

    /**
     * @param  list<string>  $cdps
     * @param  list<string>  $rps
     * @param  list<string>  $obligaciones  órdenes de pago
     * @param  list<string>  $nominas  nóminas (sus cuentas por pagar)
     * @param  list<string>  $egresos
     * @param  list<string>  $egresosNomina
     */
    public function __construct(
        public string $clase,
        public string $numero,
        public string $vigencia,
        public string $fecha,
        public string $objeto,
        public string $tipoMovimiento,
        public string $cuenta,
        public string $nombreCuenta,
        public string $cpc,
        public string $nombreCpc,
        public float $valor,
        public float $valorReversado,
        public array $cdps = [],
        public array $rps = [],
        public array $obligaciones = [],
        public array $nominas = [],
        public array $egresos = [],
        public array $egresosNomina = [],
    ) {
    }

    public function esNomina(): bool
    {
        return $this->clase === self::NOMINA;
    }

    public function fechaMostrada(): string
    {
        $fecha = substr($this->fecha, 0, 10);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) === 1 ? implode('/', array_reverse(explode('-', $fecha))) : $fecha;
    }

    public function cuentaMostrada(): string
    {
        return trim($this->cuenta.' - '.$this->nombreCuenta, ' -');
    }

    public function cpcMostrado(): string
    {
        return trim($this->cpc.' - '.$this->nombreCpc, ' -');
    }

    /**
     * Las cuentas por pagar: las órdenes de pago o, si no hay, las nóminas,
     * como la columna CXP de la legacy.
     *
     * @return list<string>
     */
    public function cuentasPorPagar(): array
    {
        return $this->obligaciones !== [] ? $this->obligaciones : $this->nominas;
    }

    /**
     * Los egresos o, si no hay, los egresos de nómina.
     *
     * @return list<string>
     */
    public function pagos(): array
    {
        return $this->egresos !== [] ? $this->egresos : $this->egresosNomina;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'clase' => $this->clase,
            'numero' => $this->numero,
            'vigencia' => $this->vigencia,
            'fecha' => $this->fechaMostrada(),
            'objeto' => $this->objeto,
            'tipo_movimiento' => $this->tipoMovimiento,
            'cuenta' => $this->cuentaMostrada(),
            'cpc' => $this->cpcMostrado(),
            'valor' => $this->valor,
            'valor_reversado' => $this->valorReversado,
            'cdps' => $this->cdps,
            'rps' => $this->rps,
            'obligaciones' => $this->obligaciones,
            'nominas' => $this->nominas,
            'egresos' => $this->egresos,
            'egresos_nomina' => $this->egresosNomina,
        ];
    }
}
