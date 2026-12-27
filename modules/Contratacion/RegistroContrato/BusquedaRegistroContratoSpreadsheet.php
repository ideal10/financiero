<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar registros de contratos: todos los que encuentran los
 * filtros (no solo la página en pantalla), los anulados en gris, y el total de los
 * que no están anulados.
 */
final readonly class BusquedaRegistroContratoSpreadsheet
{
    public const string FILE_NAME = 'registros_contratos.xlsx';

    private const array COLUMNS = [
        ['title' => 'Vigencia', 'width' => 9, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Consecutivo', 'width' => 11, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Adición al', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
        ['title' => 'CDP', 'width' => 8, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'RP', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Contrato', 'width' => 18, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Acto', 'width' => 9, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Código SECOP', 'width' => 22, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Documento', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Contratista', 'width' => 34],
        ['title' => 'Objeto', 'width' => 55],
        ['title' => 'Valor', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Estado', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
    ];

    /**
     * @param  list<RegistroContratoEncontrado>  $rows
     */
    public function __construct(
        private Issuer $issuer,
        private RegistroContratoSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $rows = array_map(static fn (RegistroContratoEncontrado $row): array => ListingSpreadsheet::row([
            $row->fiscalYear,
            $row->number,
            $row->principalNumber,
            $row->date,
            $row->cdp,
            $row->rps,
            $row->contractNumber,
            $row->actNumber,
            $row->secopCode,
            $row->thirdParty,
            $row->thirdPartyName,
            $row->purpose,
            $row->value,
            $row->statusName(),
        ], $row->status === RegistroContratoRecorder::ANNULLED ? ListingSpreadsheet::MUTED : ''), $this->rows);
        $active = array_filter($this->rows, static fn (RegistroContratoEncontrado $row): bool => $row->status !== RegistroContratoRecorder::ANNULLED);
        $count = count($this->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Registros de contratos',
            $this->search->label().'   ·   '.($count === 1 ? '1 registro' : number_format($count, 0, ',', '.').' registros'),
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL SIN ANULADOS', 'values' => [12 => array_sum(array_map(static fn (RegistroContratoEncontrado $row): float => $row->value, $active))]],
            logoPath: $this->logoPath,
            sheetName: 'Registros',
            subject: 'Presupuesto',
        ))->build();
    }
}
