<?php

declare(strict_types=1);

namespace Modules\Planeacion\CertificadoProyecto;

use App\Pdf\Issuer;
use App\Pdf\Signatory;
use Modules\Planeacion\Documentos\ComponentesPdf;

/**
 * El certificado de proyecto BPIN impreso.
 */
final class CertificadoProyectoPdf extends ComponentesPdf
{
    /**
     * @param  list<Signatory>  $firmantes  los de Firmas pdf en la fecha del certificado
     */
    public function __construct(
        private readonly Issuer $entidad,
        private readonly CertificadoProyecto $certificado,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        ?string $selloAnulado = null,
        private readonly array $firmantes = [],
    ) {
        parent::__construct($entidad, $logoPath, $printedBy, $ipAddress, ($firmantes[0] ?? null)?->name ?? '', $selloAnulado, $certificado->anulado);

        $this->SetTitle('Certificado de proyecto '.$certificado->numero);
        $this->SetSubject('Certificado de proyecto BPIN');
    }

    public function render(): self
    {
        $certificado = $this->certificado;
        $firmante = $this->firmantes[0] ?? new Signatory('', '');
        $this->AddPage();
        $this->declaracion($certificado->declaracion($firmante->name, $firmante->position, $this->entidad->name));
        $this->summaryBoxes([
            ['label' => 'Fecha de certificado', 'value' => $certificado->fecha->format('d/m/Y'), 'align' => 'C'],
            ['label' => 'Fecha de solicitud', 'value' => $certificado->fechaSolicitud->format('d/m/Y'), 'align' => 'C'],
            ['label' => 'Total certificado', 'value' => $this->money($certificado->total), 'align' => 'R', 'emphasis' => true],
        ]);
        $this->componentes($certificado->componentes, false, true);
        $this->dato('Total general', $this->money($certificado->total), 'R');
        $this->Ln(2.5);
        $this->vigenciasFuturas($certificado->vigenciasFuturas);
        $this->dato('Responsable', 'Profesional Universitario');
        $this->cierre($certificado->fecha, $this->firmantes);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Certificado de proyecto BPIN';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => $this->certificado->numero,
            'Fecha' => $this->certificado->fecha->format('d/m/Y'),
            'Vigencia' => $this->certificado->vigencia,
        ];
    }
}
