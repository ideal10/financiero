<?php

declare(strict_types=1);

namespace Modules\Almacen\SolicitudPaa;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Palette;
use App\Pdf\Signatory;

/**
 * Lays out a procurement plan request, to certify or to modify an entry, for
 * the employee who asks and the warehouse keeper to sign. Its title is yellow and
 * it says it is not the certificate, so nobody takes it for CertificadoPaaPdf.
 * An annulled one carries the voided stamp.
 *
 *     $pdf = new SolicitudPaaPdf($issuer, $request, '12', $fields, $products, $changes, Branding::logoPath(), 'jdoe', '10.0.0.1', 'assets/img/anulado.png', $keepers);
 *     $pdf->render()->Output('solicitud_paa_3.pdf', 'I');
 */
final class SolicitudPaaPdf extends DocumentPdf
{
    protected const float SIGNATURE_HEIGHT = 32.0;

    protected const bool SIGNATURES_AT_FOOT = true;

    protected const array TITLE_BAND = Palette::REQUEST_BAND;

    protected const array TITLE_TEXT = Palette::REQUEST_TEXT;

    private const float LABEL_WIDTH = 38.0;

    /** @var list<Signatory> */
    private readonly array $signatories;

    /**
     * @param  array<string, string>  $entryFields  the entry's data, label => value (CamposPaa::of()): as requested, or before the modification
     * @param  list<array{code: string, name: string}>  $products  what it asks to certify; none in a modification
     * @param  array{cambios: list<array{label: string, before: string, after: string}>, codigos_agregados: list<array{code: string, name: string}>, codigos_quitados: list<array{code: string, name: string}>}  $changes  what a modification changes
     * @param  list<Signatory>  $keepers  who signs for the warehouse; with none, a blank card
     */
    public function __construct(
        Issuer $issuer,
        private readonly SolicitudPaa $request,
        private readonly string $planNumber,
        private readonly array $entryFields,
        private readonly array $products,
        private readonly array $changes,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly ?string $voidedStamp = null,
        array $keepers = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->signatories = [
            new Signatory($request->employee->name ?? '', $request->employee->position ?? '', band: 'SOLICITA'),
            ...array_map(static fn (Signatory $keeper): Signatory => new Signatory($keeper->name, $keeper->position, $keeper->signatureImage, 'ALMACENISTA'), $keepers ?: [new Signatory('', '')]),
        ];
        $this->SetTitle($this->documentTitle().' '.$request->number);
        $this->SetSubject($this->documentTitle());
    }

    public function render(): self
    {
        $this->AddPage();
        $this->requestBand();
        $this->request->type === TipoSolicitudPaa::Certificate ? $this->certificate() : $this->modification();
        $this->entryData();
        $this->signatures($this->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return $this->request->type === TipoSolicitudPaa::Certificate ? 'Solicitud de certificado del PAA' : 'Solicitud de modificación del PAA';
    }

    protected function headerFields(): array
    {
        return [
            'Solicitud' => $this->request->number,
            'Fecha' => self::date(substr($this->request->createdAt, 0, 10)),
            'Vigencia' => $this->request->fiscalYear,
        ];
    }

    protected function decoratePage(): void
    {
        if ($this->request->status === EstadoSolicitudPaa::Annulled && $this->voidedStamp !== null && is_file($this->voidedStamp)) {
            $this->SetAlpha(0.35);
            $this->Image($this->voidedStamp, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
            $this->SetAlpha(1);
        }
    }

    private function requestBand(): void
    {
        $this->SetFillColor(...Palette::HEADER_FILL);
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 8.5);
        $notice = $this->request->type === TipoSolicitudPaa::Certificate ? 'NO ES EL CERTIFICADO NI LO REEMPLAZA' : 'EL PAA SOLO CAMBIA CUANDO SE APRUEBE';
        $this->Cell($this->contentWidth(), 6, "ESTE DOCUMENTO ES UNA SOLICITUD. {$notice}", 0, 1, 'C', true);
        $this->Ln(1.5);
    }

    private function certificate(): void
    {
        $this->summaryBoxes([
            ['label' => 'PAA', 'value' => "{$this->planNumber} de {$this->request->fiscalYear}", 'align' => 'C'],
            ['label' => 'Fecha pedida para el certificado', 'value' => self::date($this->request->certificateDate), 'align' => 'C'],
            ['label' => 'Valor a certificar', 'value' => $this->money($this->request->value), 'align' => 'C', 'emphasis' => true],
        ]);
        $this->codes('Códigos UNSPSC que se piden certificar', $this->products);
        $this->labelledText('Información complementaria', $this->request->complement);
    }

    private function modification(): void
    {
        $this->summaryBoxes([
            ['label' => 'PAA', 'value' => "{$this->planNumber} de {$this->request->fiscalYear}", 'align' => 'C', 'width' => 45.0],
            ['label' => 'Motivo de la modificación', 'value' => $this->request->reason],
        ]);
        if ($this->changes['cambios'] !== []) {
            $width = ($this->contentWidth() - 44.0) / 2;
            $this->sectionTitle('Datos que se piden cambiar');
            $this->table(
                [
                    ['label' => 'Dato', 'width' => 44.0, 'align' => 'L'],
                    ['label' => 'Actual', 'width' => $width, 'align' => 'L'],
                    ['label' => 'Solicitado', 'width' => $width, 'align' => 'L'],
                ],
                array_map(static fn (array $change): array => [$change['label'], self::readable($change['before']), self::readable($change['after'])], $this->changes['cambios']),
            );
        }
        $this->codes('Códigos UNSPSC que se piden agregar', $this->changes['codigos_agregados']);
        $this->codes('Códigos UNSPSC que se piden quitar', $this->changes['codigos_quitados']);
    }

    /**
     * @param  list<array{code: string, name: string}>  $products
     */
    private function codes(string $title, array $products): void
    {
        if ($products === []) {
            return;
        }
        $this->sectionTitle($title);
        $this->table(
            [
                ['label' => 'Código', 'width' => 30.0, 'align' => 'C'],
                ['label' => 'Descripción', 'width' => $this->contentWidth() - 30.0, 'align' => 'L'],
            ],
            array_map(static fn (array $product): array => [$product['code'], $product['name']], $products),
        );
    }

    private function labelledText(string $title, string $text): void
    {
        if ($text !== '') {
            $this->fieldRow([['label' => $title, 'value' => $text, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $this->contentWidth() - self::LABEL_WIDTH]]);
            $this->Ln(2);
        }
    }

    /**
     * The entry's data two by row, the description on its own. The last row
     * stays with the signatures.
     */
    private function entryData(): void
    {
        $half = $this->contentWidth() / 2 - self::LABEL_WIDTH;
        $fields = $this->entryFields;
        $description = $fields['Descripción'] ?? '';
        unset($fields['Descripción']);

        $this->sectionTitle($this->request->type === TipoSolicitudPaa::Certificate ? 'Datos del PAA' : 'Datos del PAA antes de la modificación', 30.0);
        $this->fieldRow([['label' => 'Descripción', 'value' => $description, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $this->contentWidth() - self::LABEL_WIDTH]]);
        $rows = array_chunk($fields, 2, true);
        foreach ($rows as $index => $row) {
            $cells = [];
            foreach ($row as $label => $value) {
                $cells[] = ['label' => $label, 'value' => self::readable($value), 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => count($row) === 1 ? $this->contentWidth() - self::LABEL_WIDTH : $half];
            }
            $this->fieldRow($cells, $index === array_key_last($rows) ? $this->signaturesHeight(count($this->signatories)) : 0.0);
        }
    }

    /** The audit's fields give dates as they are stored. */
    private static function readable(string $value): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) === 1 ? self::date($value) : $value;
    }

    private static function date(string $date): string
    {
        return implode('/', array_reverse(explode('-', $date)));
    }
}
