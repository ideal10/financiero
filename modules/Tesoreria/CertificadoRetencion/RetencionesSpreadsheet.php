<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CertificadoRetencion;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Crear y de Ver: los documentos donde se practicó cada retención,
 * con un subtotal por retención. Reemplaza al CSV, que traía los valores
 * corridos de columna.
 */
final readonly class RetencionesSpreadsheet
{
    /**
     * @param  string  $title  'Certificado de retención 12', o el de la consulta
     * @param  string  $thirdParty  documento y nombre
     */
    public function __construct(
        private Issuer $issuer,
        private string $title,
        private string $thirdParty,
        private ConsultaRetenciones $request,
        private RetencionesPracticadas $withheld,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $date = static fn (string $value): string => implode('/', array_reverse(explode('-', $value)));
        $rows = [];
        foreach ($this->withheld->byRetention() as $retention) {
            $rows[] = ListingSpreadsheet::row(["{$retention['code']} - {$retention['name']}"], ListingSpreadsheet::GROUP);
            foreach ($this->withheld->documents as $document) {
                if ($document->code === $retention['code']) {
                    $rows[] = ListingSpreadsheet::row([
                        $document->sourceLabel(), (string) $document->number, $document->order === 0 ? '' : (string) $document->order, $document->date, $document->concept, $document->base, $document->value,
                    ]);
                }
            }
            $rows[] = ListingSpreadsheet::row(['Subtotal', '', '', '', '', $retention['base'], $retention['value']], ListingSpreadsheet::SUBTOTAL);
        }

        return (new ListingSpreadsheet(
            $this->issuer,
            $this->title,
            "{$this->thirdParty}   ·   {$this->request->type->label()}   ·   Del {$date($this->request->from)} al {$date($this->request->until)}",
            [
                ['title' => 'Documento', 'width' => 24, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Número', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
                ['title' => 'Obligación', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
                ['title' => 'Fecha', 'width' => 13, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Concepto', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Pago sujeto a retención', 'width' => 22, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Valor retenido', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ],
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL RETENIDO', 'values' => [6 => $this->withheld->total()]],
            logoPath: $this->logoPath,
            sheetName: 'Retenciones',
            subject: 'Tesorería',
        ))->build();
    }
}
