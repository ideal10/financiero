<?php

declare(strict_types=1);

namespace Modules\Mipg\AtencionCiudadano;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;

/**
 * The PDF of a filing. The report is what plan-acradicacionmirarpdf.php
 * printed: the filing, its responsibles, the answer, the process and the
 * attachments. The receipt is what plan-acradicacionpdf.php printed: the
 * citizen's copy and the entity's, which also names who answers; here one
 * page each.
 *
 * Both print the saved filing; the legacy receipt printed whatever the form
 * had, saved or not.
 */
final class RadicacionPdf extends DocumentPdf
{
    private const float LABEL_WIDTH = 32.0;

    private string $heading = 'Atención al ciudadano';

    public function __construct(
        Issuer $issuer,
        private readonly Radicacion $filing,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly string $watermark = '',
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Radicación '.$filing->number);
        $this->SetSubject('Atención al ciudadano');
    }

    public function report(): self
    {
        $filing = $this->filing;
        $width = $this->contentWidth();
        $this->AddPage();
        $this->filingRows();

        $this->Ln(2);
        $this->sectionTitle('Responsables');
        $this->table(
            [
                ['label' => 'Funcionario', 'width' => 76.0, 'align' => 'L'],
                ['label' => 'Cargo', 'width' => $width - 126.0, 'align' => 'L'],
                ['label' => 'Tipo', 'width' => 25.0, 'align' => 'C'],
                ['label' => 'Estado', 'width' => 25.0, 'align' => 'C'],
            ],
            array_map(fn (array $row): array => [$row['name'] !== '' ? $row['name'] : $row['document'], $row['position_name'], $row['kind'], $row['status_label']], $filing->responsibles),
        );

        $answer = array_filter($filing->responsibles, fn (array $row): bool => ! in_array($row['status'], ['LN', 'LS'], true));
        $answer = $answer === [] ? null : $answer[array_key_last($answer)];
        $this->Ln(2);
        $this->sectionTitle('Respuesta');
        $this->row('Respuesta', ($answer['answer'] ?? '') !== '' ? $answer['answer'] : 'Sin respuesta por ahora');
        $this->row('Proceso', ($answer['process'] ?? '') !== '' ? $answer['process'] : 'Sin proceso definido');

        $this->Ln(2);
        $this->sectionTitle('Archivos adjuntos');
        $this->table(
            [['label' => 'Item', 'width' => 14.0, 'align' => 'C'], ['label' => 'Nombre del archivo', 'width' => $width - 14.0, 'align' => 'L']],
            $filing->files === [] ? [['', 'Sin archivos adjuntos']] : array_map(fn (array $file, int $index): array => [(string) ($index + 1), $file['name']], $filing->files, array_keys($filing->files)),
        );

        return $this;
    }

    public function receipt(): self
    {
        $this->heading = 'Radicación de documentos';
        foreach (['Copia del ciudadano' => false, 'Copia de la entidad' => true] as $copy => $namesResponsible) {
            $this->AddPage();
            $this->sectionTitle($copy);
            $this->filingRows();
            if ($namesResponsible) {
                $answering = array_find($this->filing->responsibles, fn (array $row): bool => ! in_array($row['status'], ['LN', 'LS'], true));
                $this->row('Responsable', $answering === null ? 'Solo lectura' : trim($answering['name'].' - '.$answering['position_name'], ' -'));
            }
        }

        return $this;
    }

    protected function documentTitle(): string
    {
        return $this->heading;
    }

    protected function headerFields(): array
    {
        return ['No.' => (string) $this->filing->number, 'Fecha' => EstadoRadicado::displayDate($this->filing->date), 'Hora' => $this->filing->time];
    }

    protected function decoratePage(): void
    {
        if ($this->filing->status->annullable || ! is_file($this->watermark)) {
            return;
        }
        $this->SetAlpha(0.35);
        $this->Image($this->watermark, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
        $this->SetAlpha(1);
    }

    private function filingRows(): void
    {
        $filing = $this->filing;
        $this->row('Tipo de radicación', $filing->typeLabel());
        $this->pair('Radicado por', $filing->name, 'Documento', $filing->document === '' ? 'Sin documento' : $filing->document);
        $this->pair('Dirección', $filing->address, 'Correo', $filing->email);
        $this->pair('Teléfono', $filing->phone, 'Celular', $filing->mobile);
        $this->pair('Respuesta', $filing->answerLabel(), 'Fecha límite', $filing->status->limitLabel);
        $this->pair('Medio de recepción', $filing->receptionLabel(), 'Folios', $filing->folios);
        $this->pair('Recibido por', $filing->filedBy, 'Estado', $filing->status->label);
        $this->row('Descripción', $filing->description);
    }

    private function row(string $label, string $value): void
    {
        $this->fieldRow([['label' => $label, 'value' => $value, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $this->contentWidth() - self::LABEL_WIDTH]]);
    }

    private function pair(string $label, string $value, string $secondLabel, string $secondValue): void
    {
        $valueWidth = $this->contentWidth() / 2 - self::LABEL_WIDTH;
        $this->fieldRow([
            ['label' => $label, 'value' => $value, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $valueWidth],
            ['label' => $secondLabel, 'value' => $secondValue, 'labelWidth' => self::LABEL_WIDTH, 'valueWidth' => $valueWidth],
        ]);
    }
}
