<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Aprobacion;

/**
 * Una liquidación con su solicitud, su CDP y sus RP, tal como están guardados.
 * Se aprueba cuando los tres valen lo mismo.
 */
final readonly class LiquidacionPorAprobar
{
    /** Tipo de la liquidación: los empleados (un RP por tercero) o la planilla (un solo tercero). */
    public const int EMPLEADOS = 1;

    public const int PLANILLA = 2;

    /** @param  list<array{rp: int, tercero: string}>  $rps */
    public function __construct(
        public int $nomina,
        public int $tipo,
        public string $descripcion,
        public int $mes,
        public int $vigencia,
        public int $solicitud,
        public int $cdp,
        public float $totalSolicitud,
        public float $totalCdp,
        public float $totalRp,
        public string $fechaRp,
        public array $rps,
    ) {
    }

    /** Lo que impide aprobarla en esa fecha (Y-m-d), o null si se puede. */
    public function impedimento(string $fecha): ?string
    {
        if ($this->rps === []) {
            return "La liquidación {$this->nomina} no tiene RP.";
        }
        if (abs($this->totalSolicitud - $this->totalCdp) >= 0.01) {
            return 'El CDP '.$this->cdp.' ('.self::pesos($this->totalCdp).') no es igual a la solicitud ('.self::pesos($this->totalSolicitud).').';
        }
        if (abs($this->totalSolicitud - $this->totalRp) >= 0.01) {
            return 'Los RP del CDP '.$this->cdp.' ('.self::pesos($this->totalRp).') no son iguales a la solicitud ('.self::pesos($this->totalSolicitud).').';
        }
        if ($fecha < $this->fechaRp) {
            return 'La fecha no puede ser menor a la fecha del RP.';
        }

        return null;
    }

    /**
     * La liquidación con los nombres que lee AprobarModel::insertData().
     *
     * @return array<string, mixed>
     */
    public function toLegacyRow(): array
    {
        return [
            'nomina' => $this->nomina,
            'descripcion' => $this->descripcion,
            'mes' => $this->mes,
            'vigencia' => $this->vigencia,
            'solicitud' => $this->solicitud,
            'cdp' => $this->cdp,
            'detalle_rp' => $this->rps,
        ];
    }

    private static function pesos(float $valor): string
    {
        return '$'.number_format($valor, $valor === floor($valor) ? 0 : 2, ',', '.');
    }
}
