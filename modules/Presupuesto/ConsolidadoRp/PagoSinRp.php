<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConsolidadoRp;

/**
 * Un egreso del rango que no se puede poner en ninguna fila del reporte,
 * porque no lleva a un RP con rubros. El reporte lo avisa: su RP, si lo tiene,
 * sale como pendiente de pago.
 */
final readonly class PagoSinRp
{
    public const string SIN_APROBACION = 'La nómina no tiene una aprobación vigente con ese número';

    public const string SIN_RP = 'El RP no existe';

    public const string SIN_RUBROS = 'El RP no tiene rubros';

    public function __construct(
        public bool $esNomina,
        public string $egreso,
        public string $fecha,
        public string $concepto,
        public string $motivo,
        public float $valor,
    ) {
    }

    /**
     * "2 egresos del rango por $950.00 sin un RP con rubros", o '' si no hay.
     *
     * @param  list<self>  $pagos
     */
    public static function resumen(array $pagos, string $decimales = '.', string $miles = ','): string
    {
        $valor = array_sum(array_map(static fn (self $pago): float => $pago->valor, $pagos));

        return $pagos === [] ? '' : count($pagos).(count($pagos) === 1 ? ' egreso' : ' egresos').' del rango por $'.number_format($valor, 2, $decimales, $miles).' sin un RP con rubros';
    }

    /**
     * Las notas del Excel: el aviso y un egreso por línea.
     *
     * @param  list<self>  $pagos
     * @return list<string>
     */
    public static function notas(string $aviso, array $pagos): array
    {
        return $pagos === [] ? [] : [
            $aviso,
            ...array_map(static fn (self $pago): string => ($pago->esNomina ? 'Egreso de nómina ' : 'Egreso ').$pago->egreso.' · $'.number_format($pago->valor, 2).' · '.$pago->motivo, $pagos),
        ];
    }

    /**
     * @return array{nomina: bool, egreso: string, fecha: string, concepto: string, motivo: string, valor: float}
     */
    public function toArray(): array
    {
        return [
            'nomina' => $this->esNomina,
            'egreso' => $this->egreso,
            'fecha' => implode('/', array_reverse(explode('-', substr($this->fecha, 0, 10)))),
            'concepto' => $this->concepto,
            'motivo' => $this->motivo,
            'valor' => $this->valor,
        ];
    }
}
