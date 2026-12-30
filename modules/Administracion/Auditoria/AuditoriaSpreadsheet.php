<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel del reporte: todos los registros que cumplen los filtros, no solo
 * los de la página que se ve.
 */
final readonly class AuditoriaSpreadsheet
{
    public const string TITLE = 'Reporte de auditoría';

    /**
     * @param  string  $filters  los filtros en palabras (AuditoriaSearch::label())
     * @param  list<RegistroAuditoria>  $records
     */
    public function __construct(
        private Issuer $issuer,
        private string $filters,
        private array $records,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->filters,
            [
                ['title' => 'Id', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
                ['title' => 'Módulo', 'width' => 20],
                ['title' => 'Opción', 'width' => 30],
                ['title' => 'Función', 'width' => 30],
                ['title' => 'Usuario', 'width' => 30],
                ['title' => 'Rol', 'width' => 22],
                ['title' => 'Acción', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Consecutivo', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Hora', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'IP', 'width' => 18, 'type' => ListingSpreadsheet::CODE],
            ],
            array_map(static fn (RegistroAuditoria $record): array => ListingSpreadsheet::row([
                $record->id,
                $record->module,
                $record->option,
                $record->function,
                $record->userName,
                $record->roleName,
                RegistroAuditoria::actionLabel($record->action),
                $record->reference,
                $record->recordedAt,
                $record->time(),
                $record->ipAddress,
            ]), $this->records),
            $this->generatedAt,
            notes: [count($this->records) === 1 ? '1 registro' : number_format(count($this->records)).' registros'],
            logoPath: $this->logoPath,
            sheetName: 'Auditoría',
            subject: 'Administración',
        ))->build();
    }
}
