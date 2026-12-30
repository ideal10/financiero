<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** El Excel de Contratos laborales > Buscar: todos los que encuentran los filtros, y no solo la página. */
final readonly class ContratosSpreadsheet
{
    public const string FILE_NAME = 'contratos_laborales.xlsx';

    /**
     * @param  list<ContratoEncontrado>  $contratos
     * @param  string  $filtros  ContratoSearch::label()
     */
    public function __construct(
        private Issuer $issuer,
        private string $filtros,
        private array $contratos,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columnas = [
            ['title' => 'Contrato', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Documento', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Nombre', 'width' => 38, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Cargo', 'width' => 38, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Tipo de vinculación', 'width' => 20, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Tipo de contrato', 'width' => 16, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Ingreso', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Terminación', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Observación', 'width' => 20, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Periodo de pago', 'width' => 16, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Salario', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ];
        $filas = array_map(static fn (ContratoEncontrado $contrato): array => ListingSpreadsheet::row([
            $contrato->id, $contrato->documento, $contrato->nombre, $contrato->cargo, $contrato->vinculacion->nombre(), $contrato->contrato->nombre(), $contrato->ingreso ?? '', $contrato->termina() ?? '',
            $contrato->plazo(), $contrato->periodo, $contrato->salario, ContratoEncontrado::ESTADOS[$contrato->estado] ?? $contrato->estado,
        ], $contrato->terminado() ? ListingSpreadsheet::MUTED : ''), $this->contratos);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Contratos laborales',
            $this->filtros,
            $columnas,
            $filas,
            $this->generatedAt,
            notes: ['Contratos: '.count($this->contratos)],
            logoPath: $this->logoPath,
            sheetName: 'Contratos',
            subject: 'Gestión Humana',
        ))->build();
    }
}
