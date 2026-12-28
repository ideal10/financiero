<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CuentaBancaria;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: las cuentas que encuentra el filtro; en gris las
 * inactivas y en negrilla las que tienen algo por revisar.
 */
final readonly class CuentaBancariaSpreadsheet
{
    public const string FILE_NAME = 'cuentas_bancarias.xlsx';

    private const array COLUMNS = [
        ['title' => 'Cuenta contable', 'width' => 18, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Nombre', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
        ['title' => 'NIT del banco', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Banco', 'width' => 36, 'type' => ListingSpreadsheet::TEXT],
        ['title' => 'Número', 'width' => 22, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Tipo', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Estado', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Saldo contable', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Observación', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
    ];

    /**
     * @param  list<array<string, mixed>>  $rows  como las da CuentaBancariaRepository::search()
     */
    public function __construct(
        private Issuer $issuer,
        private FiltroListado $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $count = count($this->rows);
        $bank = $this->search->propios['bank'] ?? '';
        $bankName = $this->rows[0]['bank_name'] ?? '';

        return (new ListingSpreadsheet(
            $this->issuer,
            'Cuentas bancarias',
            $this->search->label(['Banco' => $bank === '' || $bankName === '' ? $bank : $bankName, 'Tipo' => $this->search->propios['type'] ?? '']),
            self::COLUMNS,
            array_map(static fn (array $row): array => ListingSpreadsheet::row(
                [
                    $row['code'], $row['name'], $row['bank'], $row['bank_name'], $row['number'], $row['type'], $row['active'] ? 'Activa' : 'Inactiva', $row['balance'],
                    implode(' ', array_column($row['anomalies'], 'message')),
                ],
                match (true) {
                    ! $row['active'] => ListingSpreadsheet::MUTED,
                    $row['anomalies'] !== [] => ListingSpreadsheet::BOLD,
                    default => '',
                },
            ), $this->rows),
            $this->generatedAt,
            notes: [$count === 1 ? '1 cuenta.' : "{$count} cuentas."],
            logoPath: $this->logoPath,
            sheetName: 'Cuentas bancarias',
            subject: 'Tesorería',
        ))->build();
    }
}
