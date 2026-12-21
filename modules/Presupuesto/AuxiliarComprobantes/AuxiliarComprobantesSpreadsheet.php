<?php

declare(strict_types=1);

namespace Modules\Presupuesto\AuxiliarComprobantes;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel del auxiliar por comprobante: las columnas de
 * ccp-excelAuxiliarComprobante.php (número, fecha, objeto, tipo de
 * movimiento, cuenta, CPC, valor, valor reversado, CDP, RP, CxP y egreso),
 * con los valores como números y el total al final. La legacy armaba el
 * Excel con lo que mandaba la pantalla y dejaba las columnas CxP y Egreso
 * vacías cuando eran órdenes y egresos (solo copiaba los de nómina).
 */
final readonly class AuxiliarComprobantesSpreadsheet
{
    public function __construct(
        private Issuer $issuer,
        private AuxiliarComprobantes $auxiliar,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $lista = static fn (array $numeros): string => implode(' - ', $numeros);
        $filas = array_map(fn (Comprobante $c): array => ListingSpreadsheet::row([
            $c->numero,
            $c->fechaMostrada(),
            ($c->esNomina() ? 'Nómina: ' : '').$c->objeto,
            $c->tipoMovimiento,
            $c->cuentaMostrada(),
            $c->cpcMostrado(),
            $c->valor,
            $c->valorReversado,
            $lista($c->cdps),
            $lista($c->rps),
            $lista($c->cuentasPorPagar()),
            $lista($c->pagos()),
        ]), $this->auxiliar->comprobantes);
        $filas[] = ListingSpreadsheet::row(['Total', '', '', '', '', '', $this->auxiliar->valor(), $this->auxiliar->valorReversado(), '', '', '', ''], ListingSpreadsheet::SUBTOTAL);
        $texto = static fn (string $titulo, int $ancho, string $tipo = ListingSpreadsheet::TEXT): array => ['title' => $titulo, 'width' => $ancho, 'type' => $tipo];
        $valor = static fn (string $titulo): array => ['title' => $titulo, 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT];

        return (new ListingSpreadsheet(
            $this->issuer,
            $this->auxiliar->titulo(),
            $this->auxiliar->filtros->rango().' · '.$this->auxiliar->rubro().' · '.$this->auxiliar->clasificadores(),
            [
                $texto('Num. comprobante', 14, ListingSpreadsheet::CODE),
                $texto('Fecha', 12, ListingSpreadsheet::CODE),
                $texto('Objeto', 60),
                $texto('Tipo mov', 9, ListingSpreadsheet::CODE),
                $texto('Cuenta', 45),
                $texto('CPC', 35),
                $valor('Valor'),
                $valor('Valor reversado'),
                $texto('CDP', 14, ListingSpreadsheet::CODE),
                $texto('RP', 14, ListingSpreadsheet::CODE),
                $texto('CXP', 14, ListingSpreadsheet::CODE),
                $texto('Egreso', 14, ListingSpreadsheet::CODE),
            ],
            $filas,
            $this->generatedAt,
            logoPath: $this->logoPath,
            sheetName: 'Auxiliar por comprobante',
            subject: 'Presupuesto',
        ))->build();
    }
}
