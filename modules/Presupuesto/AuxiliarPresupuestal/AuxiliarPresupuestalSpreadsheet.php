<?php

declare(strict_types=1);

namespace Modules\Presupuesto\AuxiliarPresupuestal;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel del auxiliar de un rubro, con las columnas de la pantalla (las de
 * auxiliar-excel.php de la legacy) y los valores como números; los totales
 * van en negrilla.
 */
final readonly class AuxiliarPresupuestalSpreadsheet
{
    public function __construct(
        private Issuer $issuer,
        private AuxiliarPresupuestal $auxiliar,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $filas = array_map(
            fn (FilaAuxiliar $fila): array => $fila->esTotal()
            ? ListingSpreadsheet::row([$fila->comprobante, '', '', '', '', '', $fila->valor], ListingSpreadsheet::SUBTOTAL)
            : ListingSpreadsheet::row([$fila->comprobante, $fila->consecutivo, $fila->tercero, $fila->objeto, $fila->fechaMostrada(), $fila->estado, $fila->valor]),
            $this->auxiliar->filas
        );
        $texto = static fn (string $titulo, int $ancho, string $tipo = ListingSpreadsheet::TEXT): array => ['title' => $titulo, 'width' => $ancho, 'type' => $tipo];

        return (new ListingSpreadsheet(
            $this->issuer,
            $this->auxiliar->titulo(),
            $this->auxiliar->filtros->rango().' · '.$this->auxiliar->nombreRubro().' · '.AuxiliarPresupuestalPdf::clasificadores($this->auxiliar),
            [
                $texto('Tipo comprobante', 30),
                $texto('Consecutivo', 22, ListingSpreadsheet::CODE),
                $texto('Tercero', 40),
                $texto('Objeto', 60),
                $texto('Fecha', 12, ListingSpreadsheet::CODE),
                $texto('Estado', 10, ListingSpreadsheet::CODE),
                ['title' => 'Valor', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ],
            $filas,
            $this->generatedAt,
            logoPath: $this->logoPath,
            sheetName: $this->auxiliar->titulo(),
            subject: 'Presupuesto',
        ))->build();
    }
}
