<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Pago;

/** Todo lo que se le pagó a una persona en una liquidación, en una sola fila: la del PDF y la del Excel. */
final readonly class PersonaPagada
{
    private const string SUELDO = '01';

    /**
     * @param  float  $salario  el mayor, si cambió de cargo en el mes
     * @param  int  $dias  los de sueldo; sin sueldo, los del primer pago
     * @param  array<array-key, float>  $pagos  por variable de pago
     * @param  float  $descuentos  los otros descuentos que se le restaron
     */
    private function __construct(
        public string $documento,
        public string $nombre,
        public string $cargo,
        public string $sector,
        public float $salario,
        public int $dias,
        public array $pagos,
        public float $salud,
        public float $pension,
        public float $fondo,
        public float $retencion,
        public float $descuentos,
    ) {
    }

    /**
     * @param  list<array<string, mixed>>  $filas  de PagoReader::filas()
     * @param  array<int, string>  $cargos  de PagoReader::cargos()
     * @return list<self>  en el orden de las filas; los días de vacaciones ya se pagaron y no van
     */
    public static function todas(array $filas, array $cargos): array
    {
        $personas = [];
        foreach ($filas as $fila) {
            if (! PagoReader::yaSePago($fila)) {
                $personas['d'.$fila['documento']][] = $fila;
            }
        }

        return array_values(array_map(static function (array $suyas) use ($cargos): self {
            $suma = static fn (string $campo): float => (float) array_sum(array_column($suyas, $campo));
            $sueldos = array_filter($suyas, static fn (array $fila): bool => $fila['tipo_pago'] === self::SUELDO);
            $pagos = [];
            foreach ($suyas as $fila) {
                $pagos[$fila['tipo_pago']] = ($pagos[$fila['tipo_pago']] ?? 0.0) + $fila['total'];
            }

            return new self(
                documento: $suyas[0]['documento'],
                nombre: $suyas[0]['nombre_tercero'],
                cargo: implode(' / ', array_unique(array_filter(array_map(static fn (int $contrato): string => $cargos[$contrato] ?? '', array_column($suyas, 'contrato_id'))))),
                sector: $suyas[0]['sector'],
                salario: (float) max(array_column($suyas, 'salario')),
                dias: $sueldos === [] ? $suyas[0]['dias'] : (int) array_sum(array_column($sueldos, 'dias')),
                pagos: $pagos,
                salud: $suma('valor_salud_empleado'),
                pension: $suma('valor_pension_empleado'),
                fondo: $suma('valor_fondo'),
                retencion: $suma('valor_retencion'),
                descuentos: $suma('valor_descuento'),
            );
        }, $personas));
    }

    public function devengado(): float
    {
        return (float) array_sum($this->pagos);
    }

    public function totalDescuentos(): float
    {
        return $this->salud + $this->pension + $this->fondo + $this->retencion + $this->descuentos;
    }

    public function neto(): float
    {
        return $this->devengado() - $this->totalDescuentos();
    }
}
