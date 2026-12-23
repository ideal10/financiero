<?php

declare(strict_types=1);

namespace Modules\Planeacion\SolicitudProyecto;

use App\Pdf\Issuer;
use App\Pdf\Signatory;
use Modules\Planeacion\Documentos\ComponentesPdf;

/**
 * La solicitud de proyecto BPIN impresa.
 */
final class SolicitudProyectoPdf extends ComponentesPdf
{
    /**
     * @param  list<Signatory>  $firmantes  de FirmanteSolicitud
     */
    public function __construct(
        Issuer $issuer,
        private readonly SolicitudProyecto $solicitud,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        string $hechoPor = '',
        ?string $selloAnulado = null,
        private readonly array $firmantes = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress, $hechoPor, $selloAnulado, $solicitud->anulada);

        $this->SetTitle('Solicitud de proyecto '.$solicitud->numero);
        $this->SetSubject('Solicitud de proyecto BPIN');
    }

    public function render(): self
    {
        $solicitud = $this->solicitud;
        $this->AddPage();
        $this->declaracion("Se expide esta solicitud de proyecto a petición de {$solicitud->area} con el objeto contractual '{$solicitud->objeto}' con fundamento de los siguientes componentes:");
        $this->summaryBoxes([
            ['label' => 'Fecha de solicitud', 'value' => $solicitud->fecha->format('d/m/Y'), 'align' => 'C'],
            ['label' => 'Fecha de vencimiento', 'value' => $solicitud->vencimiento->format('d/m/Y'), 'align' => 'C'],
            ['label' => 'Total solicitado', 'value' => $this->money($solicitud->total), 'align' => 'R', 'emphasis' => true],
        ]);
        $this->componentes($solicitud->componentes, true, false);
        $this->vigenciasFuturas($solicitud->vigenciasFuturas);
        $this->cierre($solicitud->fecha, $this->firmantes);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Solicitud de proyecto BPIN';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => (string) $this->solicitud->numero,
            'Fecha' => $this->solicitud->fecha->format('d/m/Y'),
            'Vigencia' => $this->solicitud->fecha->format('Y'),
        ];
    }
}
