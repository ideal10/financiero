<?php

declare(strict_types=1);

namespace Modules\Planeacion\InscripcionProyecto;

use App\Pdf\Issuer;
use DateTimeImmutable;
use Modules\Planeacion\Documentos\DocumentoPlaneacionPdf;

/**
 * La inscripción de proyecto BPIN impresa. Se conserva que "Se firma a los…"
 * lleve la fecha en que se imprime, no la de la inscripción.
 */
final class InscripcionProyectoPdf extends DocumentoPlaneacionPdf
{
    public function __construct(
        private readonly Issuer $entidad,
        private readonly InscripcionProyecto $inscripcion,
        private readonly DateTimeImmutable $hoy,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        string $hechoPor = '',
        ?string $selloAnulado = null,
    ) {
        parent::__construct($entidad, $logoPath, $printedBy, $ipAddress, $hechoPor, $selloAnulado, $inscripcion->anulada);

        $this->SetTitle('Inscripción de proyecto '.$inscripcion->numero);
        $this->SetSubject('Inscripción de proyecto BPIN');
    }

    public function render(): self
    {
        $this->AddPage();
        $this->declaracion($this->inscripcion->declaracion($this->entidad->name));
        $this->summaryBoxes([
            ['label' => 'Fecha de registro del BPIN', 'value' => $this->inscripcion->registro, 'align' => 'C'],
            ['label' => 'Fecha de última actualización', 'value' => $this->inscripcion->actualizacion, 'align' => 'C'],
            ['label' => 'Valor del proyecto', 'value' => $this->money($this->inscripcion->valor), 'align' => 'R', 'emphasis' => true],
        ]);
        $this->proyecto();
        $this->recursos();
        $this->cierre($this->hoy, []);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Inscripción de proyecto BPIN';
    }

    protected function headerFields(): array
    {
        return [
            'No.' => $this->inscripcion->numero,
            'Fecha' => $this->inscripcion->fecha->format('d/m/Y'),
            'Vigencia' => $this->inscripcion->fecha->format('Y'),
        ];
    }

    private function proyecto(): void
    {
        $inscripcion = $this->inscripcion;
        $this->sectionTitle('Datos del proyecto');
        $this->optionRow('Estado actual', 32.0, $inscripcion->estados());
        $this->dato('Plan de desarrollo', $inscripcion->plan);
        $this->dato('Línea estratégica', $inscripcion->lineas);
        $this->dato('Sector', $inscripcion->sector);
        $this->dato('Programa', $inscripcion->programa);
        $ancho = $this->contentWidth() / 2 - 32.0;
        $this->fieldRow([
            ['label' => 'Sección', 'value' => $inscripcion->seccion, 'labelWidth' => 32.0, 'valueWidth' => $ancho],
            ['label' => 'Dependencia', 'value' => $inscripcion->dependencia, 'labelWidth' => 32.0, 'valueWidth' => $ancho],
        ]);
        $this->dato('Responsable', $inscripcion->responsable);
        $this->Ln(2.5);
    }

    private function recursos(): void
    {
        $this->sectionTitle('Indicadores');
        $ancho = ($this->contentWidth() - 14.0 - 28.0) / 5;
        $filas = [];
        foreach ($this->inscripcion->recursos as $indice => $fila) {
            $filas[] = [...$fila, $this->money($this->inscripcion->valores[$indice])];
        }
        $this->table(
            [
                ['label' => 'Producto', 'width' => $ancho, 'align' => 'L'],
                ['label' => 'Indicador', 'width' => $ancho, 'align' => 'L'],
                ['label' => 'Meta', 'width' => $ancho, 'align' => 'L'],
                ['label' => 'Fuente', 'width' => $ancho, 'align' => 'L'],
                ['label' => 'Medio pago', 'width' => 14.0, 'align' => 'C'],
                ['label' => 'Actividades', 'width' => $ancho, 'align' => 'L'],
                ['label' => 'Valor', 'width' => 28.0, 'align' => 'R'],
            ],
            $filas,
            fontSize: 6.5,
            keepAfter: $this->altoCierre(0),
        );
    }
}
