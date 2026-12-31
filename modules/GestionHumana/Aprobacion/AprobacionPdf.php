<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Aprobacion;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;

/** La obligación de nómina en PDF: el comprobante por cuenta y los rubros de su RP. */
final class AprobacionPdf extends DocumentPdf
{
    /** El documento en "Firmas pdf" (adm_firma), el mismo de siempre. */
    public const int FIRMA = 3;

    /**
     * @param  array<string, mixed>  $aprobacion  de AprobacionReader::leer()
     * @param  list<Signatory>  $firmantes
     */
    public function __construct(
        Issuer $entidad,
        private readonly array $aprobacion,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $firmantes = [],
    ) {
        parent::__construct($entidad, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle("Obligación de nómina {$aprobacion['numero']}");
    }

    public function render(): self
    {
        $una = $this->aprobacion;
        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Liquidación', 'value' => (string) $una['liquidacion'], 'width' => 24.0, 'align' => 'C'],
            ['label' => 'Mes', 'value' => implode('/', array_reverse(explode('-', $una['mes']))), 'width' => 22.0, 'align' => 'C'],
            ['label' => 'CDP', 'value' => (string) $una['cdp'], 'width' => 20.0, 'align' => 'C'],
            ['label' => 'RP', 'value' => (string) $una['rp'], 'width' => 20.0, 'align' => 'C'],
            ['label' => 'Estado', 'value' => EstadoAprobacion::from($una['estado'])->label(), 'align' => 'C'],
            ['label' => 'Neto a pagar', 'value' => $this->money($una['neto']), 'width' => 44.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->Ln(3);
        $ancho = $this->contentWidth() - 24.0;
        $this->fieldRow([['label' => 'Tercero', 'value' => "{$una['tercero']} - {$una['nombre']}", 'labelWidth' => 24.0, 'valueWidth' => $ancho]]);
        $this->fieldRow([['label' => 'Descripción', 'value' => $una['liquidacion_descripcion'], 'labelWidth' => 24.0, 'valueWidth' => $ancho]]);
        $this->Ln(3);

        $this->table(
            [
                ['label' => 'Cuenta', 'width' => 24.0, 'align' => 'L'],
                ['label' => 'Afectación contable', 'width' => $this->contentWidth() - 88.0, 'align' => 'L'],
                ['label' => 'Débito', 'width' => 32.0, 'align' => 'R'],
                ['label' => 'Crédito', 'width' => 32.0, 'align' => 'R'],
            ],
            array_map(fn (array $linea): array => [$linea['cuenta'], $linea['nombre'], $this->money($linea['debito']), $this->money($linea['credito'])], $una['contabilidad']),
            ['label' => 'TOTAL', 'values' => [$this->money(array_sum(array_column($una['contabilidad'], 'debito'))), $this->money(array_sum(array_column($una['contabilidad'], 'credito')))]],
        );
        $this->Ln(4);
        $this->table(
            [
                ['label' => 'Rubro', 'width' => 62.0, 'align' => 'L'],
                ['label' => 'Afectación presupuestal', 'width' => $this->contentWidth() - 94.0, 'align' => 'L'],
                ['label' => 'Valor', 'width' => 32.0, 'align' => 'R'],
            ],
            array_map(fn (array $linea): array => [$linea['rubro'], $linea['nombre'], $this->money($linea['valor'])], $una['presupuesto']),
            ['label' => 'TOTAL', 'values' => [$this->money(array_sum(array_column($una['presupuesto'], 'valor')))]],
            keepAfter: $this->signaturesHeight(max(1, count($this->firmantes))),
        );
        $this->signatures($this->firmantes);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Obligación de nómina';
    }

    protected function headerFields(): array
    {
        return ['No.' => (string) $this->aprobacion['numero'], 'Fecha' => $this->aprobacion['fecha'], 'Vigencia' => $this->aprobacion['vigencia']];
    }
}
