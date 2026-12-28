<?php

declare(strict_types=1);

namespace Modules\Tesoreria\FuenteBanco;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** Toda la relación en Excel: una fila por fuente y cuenta. */
final readonly class FuenteBancoSpreadsheet
{
    public const string FILE_NAME = 'relacion_fuente_banco.xlsx';

    public function __construct(private Issuer $issuer, private FuenteBancoRepository $repository, private string $generatedAt, private string $logoPath = '')
    {
    }

    public function build(): Spreadsheet
    {
        $sources = array_column($this->repository->sources(), null, 'code');
        $accounts = array_column($this->repository->accounts(), null, 'code');

        return (new ListingSpreadsheet(
            $this->issuer,
            'Relación fuente - banco',
            'Cuentas desde las que se gira cada fuente por transferencia',
            [
                ['title' => 'Fuente', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Nombre de la fuente', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Cuenta bancaria', 'width' => 22, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Banco', 'width' => 36, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Cuenta contable', 'width' => 18, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Nombre de la cuenta', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Tipo', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Se puede usar', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ],
            array_map(static function (array $pair) use ($sources, $accounts): array {
                $source = $sources[$pair['source']];
                $account = $accounts[$pair['account']];
                $isUsable = $source['active'] && $account['active'];

                return ListingSpreadsheet::row(
                    [$source['code'], $source['name'], $account['number'], $account['holder_name'], $account['code'], $account['name'], $account['type'], $isUsable ? 'Sí' : 'No'],
                    $isUsable ? '' : ListingSpreadsheet::MUTED,
                );
            }, $this->repository->pairs()),
            $this->generatedAt,
            logoPath: $this->logoPath,
            sheetName: 'Fuente - banco',
            subject: 'Tesorería',
        ))->build();
    }
}
