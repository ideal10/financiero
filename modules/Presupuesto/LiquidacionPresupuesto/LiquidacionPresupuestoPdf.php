<?php

declare(strict_types=1);

namespace Modules\Presupuesto\LiquidacionPresupuesto;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * El PDF de la liquidación del presupuesto inicial (ver
 * LiquidacionPresupuesto), en hojas horizontales: la base y la dependencia
 * como bandas con sus totales, cada grupo y sus agrupaciones en negrilla, los
 * rubros y el total. Reemplaza ccp-informeCapturaIngresosPdf.php y
 * ccp-informeCapturaGastosPdf.php.
 */
final readonly class LiquidacionPresupuestoPdf
{
    /**
     * @param  string  $estado  "Finalizado con el acto …" o "Sin finalizar"
     */
    public function __construct(
        private Issuer $issuer,
        private LiquidacionPresupuesto $liquidacion,
        private string $estado,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $money = static fn (?float $value): string => $value === null ? '' : number_format($value, 2);
        $kinds = [
            LiquidacionPresupuesto::BASE => 'group',
            LiquidacionPresupuesto::DEPENDENCIA => 'subtotal',
            LiquidacionPresupuesto::GRUPO => 'bold',
            LiquidacionPresupuesto::AGRUPACION => 'bold',
            LiquidacionPresupuesto::RUBRO => '',
        ];
        $totales = $this->liquidacion->totales();

        return new ListingPdf(
            $this->issuer,
            LiquidacionPresupuesto::TITULO,
            [
                'Vigencia' => $this->liquidacion->vigencia,
                'Estado' => $this->estado,
                'Diferencia' => $totales['diferencia'] == 0.0 ? 'Cuadra' : number_format($totales['diferencia'], 2),
            ],
            [
                ['label' => 'Rubro', 'width' => 90.0],
                ['label' => 'Nombre'],
                ['label' => 'Ingresos', 'width' => 34.0, 'align' => 'R'],
                ['label' => 'Gastos', 'width' => 34.0, 'align' => 'R'],
            ],
            array_map(fn (array $fila): array => [
                'cells' => [$fila['rubro'], self::sangria($fila['profundidad']).$fila['nombre'], $money($fila['ingresos']), $money($fila['gastos'])],
                'kind' => $kinds[$fila['tipo']],
            ], $this->liquidacion->filas()),
            ['label' => 'TOTAL', 'values' => [$money($totales['ingresos']), $money($totales['gastos'])]],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
        );
    }

    /**
     * La sangría del nombre según su nivel: dos espacios duros por nivel
     * (los espacios normales al comienzo de la celda se pierden).
     */
    public static function sangria(int $profundidad): string
    {
        return str_repeat("\u{00A0}\u{00A0}", max(0, $profundidad));
    }
}
