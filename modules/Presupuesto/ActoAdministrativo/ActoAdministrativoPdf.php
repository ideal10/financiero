<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ActoAdministrativo;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;

/**
 * Un acto administrativo en hoja carta, con el formato común de documentos:
 * número, fecha y vigencia en el encabezado; tipo, estado y documento; sus
 * valores y su descripción, con el sello de anulado si lo está. Nuevo: las
 * pantallas legacy no imprimían nada.
 *
 *     $pdf = new ActoAdministrativoPdf($issuer, $act, Branding::logoPath(), 'jdoe', '10.0.0.1', ['assets/img/anulado.png']);
 *     $pdf->render()->Output('acto_administrativo_12.pdf', 'I');
 */
final class ActoAdministrativoPdf extends DocumentPdf
{
    /**
     * @param  list<string>  $watermarks  imágenes tenues sobre cada página (el sello de anulado)
     */
    public function __construct(
        Issuer $issuer,
        private readonly ActoAdministrativo $act,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $watermarks = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Acto administrativo '.$act->number);
        $this->SetSubject('Acto administrativo');
    }

    public function render(): self
    {
        $act = $this->act;
        $width = $this->contentWidth();
        $this->AddPage();

        $this->sectionTitle('Datos del acto');
        $this->fieldRow([
            ['label' => 'Tipo de acto', 'value' => $act->actTypeName(), 'labelWidth' => 24.0, 'valueWidth' => 36.0],
            ['label' => 'Tipo de acuerdo', 'value' => $act->agreementTypeName(), 'labelWidth' => 28.0, 'valueWidth' => 30.0],
            ['label' => 'Estado', 'value' => $act->statusName(), 'labelWidth' => 16.0, 'valueWidth' => $width - 134.0, 'align' => 'C'],
        ]);
        $this->fieldRow([
            ['label' => 'Documento', 'value' => $act->file === '' ? 'Sin documento' : $act->file, 'labelWidth' => 24.0, 'valueWidth' => $width - 24.0],
        ]);
        $this->Ln(2);

        $this->sectionTitle('Valores');
        if ($act->isInitial()) {
            $this->summaryBoxes([['label' => 'Presupuesto inicial', 'value' => $this->money($act->initial), 'emphasis' => true]]);
        } else {
            $this->summaryBoxes([
                ['label' => 'Adición', 'value' => $this->money($act->addition)],
                ['label' => 'Reducción', 'value' => $this->money($act->reduction)],
                ['label' => 'Traslado', 'value' => $this->money($act->transfer)],
            ]);
        }
        $this->Ln(2);

        $this->sectionTitle('Descripción');
        $this->SetFont('helvetica', '', 9);
        $this->MultiCell($width, 5, $act->description, 1, 'J', false, 1, self::MARGIN);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Acto administrativo';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => (string) $this->act->number,
            'Fecha' => implode('/', array_reverse(explode('-', $this->act->date))),
            'Vigencia' => $this->act->fiscalYear,
        ];
    }

    protected function decoratePage(): void
    {
        foreach ($this->watermarks as $watermark) {
            if (is_file($watermark)) {
                $this->SetAlpha(0.35);
                $this->Image($watermark, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
                $this->SetAlpha(1);
            }
        }
    }
}
