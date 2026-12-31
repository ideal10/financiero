<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Descuento;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** El Excel de Descuentos > Buscar: todos los que encuentran los filtros, y no solo la página. */
final readonly class DescuentosSpreadsheet
{
    public const string FILE_NAME = 'descuentos_nomina.xlsx';

    /**
     * @param  string  $filtros  DescuentoSearch::label()
     * @param  list<DescuentoEncontrado>  $descuentos
     */
    public function __construct(
        private Issuer $issuer,
        private string $filtros,
        private array $descuentos,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columnas = [
            ['title' => 'Descuento', 'width' => 11, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Contrato', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Documento', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Nombre', 'width' => 38, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Variable', 'width' => 34, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Descripción', 'width' => 50, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Cuotas pagadas', 'width' => 11, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Valor', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Pagado', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 11, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Por revisar', 'width' => 26, 'type' => ListingSpreadsheet::TEXT],
        ];
        $filas = array_map(static function (DescuentoEncontrado $descuento): array {
            $fila = $descuento->fila();

            return ListingSpreadsheet::row([
                $descuento->id, $descuento->fecha, $descuento->contrato, $descuento->documento, $descuento->nombre, $descuento->nombreVariable, $descuento->descripcion,
                $fila['cuotas'], $descuento->valor, $fila['pagado'], DescuentoEncontrado::ESTADOS[$descuento->estado] ?? $descuento->estado, $fila['aviso'],
            ], $descuento->estado === 'N' ? ListingSpreadsheet::MUTED : '');
        }, $this->descuentos);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Descuentos de nómina',
            $this->filtros,
            $columnas,
            $filas,
            $this->generatedAt,
            notes: ['Descuentos: '.count($this->descuentos)],
            logoPath: $this->logoPath,
            sheetName: 'Descuentos',
            subject: 'Gestión Humana',
        ))->build();
    }
}
