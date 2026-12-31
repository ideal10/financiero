<?php

declare(strict_types=1);

namespace Modules\Presupuesto\RevisionRecaudo;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de la revisión: los documentos que se ven en la pantalla, con el
 * estado y el motivo de cada uno, y el total.
 */
final readonly class RevisionRecaudoSpreadsheet
{
    public function __construct(
        private Issuer $issuer,
        private RevisionRecaudo $revision,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columna = static fn (string $titulo, int $ancho, string $tipo = ListingSpreadsheet::TEXT): array => ['title' => $titulo, 'width' => $ancho, 'type' => $tipo];
        $total = $this->revision->total($this->revision->filas);

        return (new ListingSpreadsheet(
            $this->issuer,
            RevisionRecaudo::TITULO,
            $this->revision->filtros->descripcion(),
            [
                $columna('Recaudo', 28),
                $columna('Número', 12, ListingSpreadsheet::CODE),
                $columna('Fecha', 13, ListingSpreadsheet::DATE),
                $columna('Tercero', 40),
                $columna('Detalle', 50),
                $columna('Tesorería', 19, ListingSpreadsheet::AMOUNT),
                $columna('Sin rubro', 19, ListingSpreadsheet::AMOUNT),
                $columna('Presupuesto', 19, ListingSpreadsheet::AMOUNT),
                $columna('Falta por pasar', 19, ListingSpreadsheet::AMOUNT),
                $columna('Estado', 20),
                $columna('Motivo', 50),
            ],
            array_map(static fn (RecaudoRevisado $fila): array => ListingSpreadsheet::row([
                OrigenRecaudo::nombres()[$fila->origen], $fila->numero, $fila->fecha, $fila->tercero, $fila->detalle,
                $fila->tesoreria, $fila->noLleva(), $fila->presupuesto, $fila->diferencia(), $fila->estado()->etiqueta(), $fila->motivo(),
            ]), $this->revision->filas),
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [5 => $total['tesoreria'], 6 => $total['no_lleva'], 7 => $total['presupuesto'], 8 => $total['diferencia']]],
            notes: $this->revision->noLeidos === [] ? [] : ['No se pudo leer: '.implode(', ', $this->revision->noLeidos).'.'],
            logoPath: $this->logoPath,
            sheetName: 'Revisión recaudo',
            subject: 'Presupuesto',
        ))->build();
    }
}
