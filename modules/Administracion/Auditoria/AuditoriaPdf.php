<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * El PDF del reporte: todos los registros que cumplen los filtros, hasta
 * MAX_RECORDS. Con más, el controlador pide usar el Excel.
 */
final readonly class AuditoriaPdf
{
    /** Un PDF más largo tarda demasiado en armarse y no es práctico de leer. */
    public const int MAX_RECORDS = 2000;

    /**
     * @param  string  $filters  los filtros en palabras (AuditoriaSearch::label())
     * @param  list<RegistroAuditoria>  $records
     */
    public function __construct(
        private Issuer $issuer,
        private string $filters,
        private array $records,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        return new ListingPdf(
            $this->issuer,
            AuditoriaSpreadsheet::TITLE,
            ['Fecha' => $this->printedAt, 'Registros' => number_format(count($this->records))],
            [
                ['label' => 'Módulo', 'width' => 26.0],
                ['label' => 'Opción', 'width' => 36.0],
                ['label' => 'Función'],
                ['label' => 'Usuario', 'width' => 40.0],
                ['label' => 'Rol', 'width' => 28.0],
                ['label' => 'Acción', 'width' => 18.0, 'align' => 'C'],
                ['label' => 'Consecutivo', 'width' => 20.0, 'align' => 'C'],
                ['label' => 'Fecha', 'width' => 28.0, 'align' => 'C'],
                ['label' => 'IP', 'width' => 24.0, 'align' => 'C'],
            ],
            array_map(static fn (RegistroAuditoria $record): array => [
                $record->module,
                $record->option,
                $record->function,
                $record->userName,
                $record->roleName,
                RegistroAuditoria::actionLabel($record->action),
                $record->reference,
                $record->dateTime(),
                $record->ipAddress,
            ], $this->records),
            summary: [['label' => 'Filtros', 'value' => $this->filters]],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
        );
    }
}
