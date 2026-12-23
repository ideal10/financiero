<?php

declare(strict_types=1);

namespace Modules\Planeacion\ModificacionProyecto;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;
use App\Pdf\TitleCase;
use Modules\Presupuesto\Modificaciones\ActoModificable;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\TipoModificacion;

/**
 * El documento de una modificación al proyecto: el acto que la autoriza, sus
 * rubros y lo que suma cada fuente. Firman los de "Modificación a la
 * programación presupuestal" en Firmas pdf, como antes.
 */
final class ModificacionProyectoPdf extends DocumentPdf
{
    /** `adm_firma.id`. */
    public const int FIRMA = 4;

    private const float VALOR = 29.0;

    /**
     * @param  list<LineaModificacion>  $lineas  con los nombres de RubrosProyectoQuery::describir()
     * @param  list<Signatory>  $firmantes
     */
    public function __construct(
        Issuer $issuer,
        private readonly ActoModificable $acto,
        private readonly TipoModificacion $tipo,
        private readonly array $lineas,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $firmantes = [],
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle($this->documentTitle().' '.$acto->consecutivo);
        $this->SetSubject($this->documentTitle());
    }

    public function render(): self
    {
        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Acto administrativo', 'value' => $this->acto->descripcion],
            ['label' => 'Estado', 'value' => $this->acto->nombreEstado(), 'width' => 32.0, 'align' => 'C', 'emphasis' => true],
            ['label' => 'Valor autorizado', 'value' => $this->money($this->acto->valor($this->tipo)), 'width' => 50.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->Ln(1);

        $valores = $this->columnas();
        $ancho = $this->contentWidth() - count($valores) * self::VALOR;
        $this->sectionTitle('Rubros');
        $this->table(
            [
                ['label' => 'Proyecto', 'width' => $ancho * 0.36, 'align' => 'L'],
                ['label' => 'Indicador y meta', 'width' => $ancho * 0.38, 'align' => 'L'],
                ['label' => 'Fuente', 'width' => $ancho * 0.26, 'align' => 'L'],
                ...$valores,
            ],
            array_map(fn (LineaModificacion $linea): array => [
                self::par($linea->bpin, $linea->nombre('nombre_proyecto')),
                self::par($linea->indicador, $linea->nombre('nombre_indicador')).($linea->meta === '' ? '' : "\nMeta ".self::par($linea->meta, $linea->nombre('nombre_meta'))),
                self::par($linea->fuente, $linea->nombre('nombre_fuente')).' · '.$linea->medioPago,
                ...$this->valores([$linea]),
            ], $this->lineas),
            ['label' => 'TOTAL', 'values' => $this->valores($this->lineas)],
        );

        $fuentes = [];
        foreach ($this->lineas as $linea) {
            $fuentes[self::par($linea->fuente, $linea->nombre('nombre_fuente'))][] = $linea;
        }
        $this->sectionTitle('Resumen por fuente');
        $this->table(
            [['label' => 'Fuente', 'width' => $ancho, 'align' => 'L'], ...$valores],
            array_map(fn (string $fuente, array $lineas): array => [$fuente, ...$this->valores($lineas)], array_keys($fuentes), $fuentes),
            ['label' => 'TOTAL', 'values' => $this->valores($this->lineas)],
            keepAfter: $this->signaturesHeight(count($this->firmantes)),
        );
        $this->signatures($this->firmantes);

        return $this;
    }

    protected function documentTitle(): string
    {
        return $this->tipo->nombre().' al proyecto';
    }

    protected function headerFields(): array
    {
        return ['No.' => $this->acto->consecutivo, 'Fecha' => $this->acto->fechaFormato(), 'Vigencia' => $this->acto->vigencia];
    }

    /**
     * @return list<array{label: string, width: float, align: string}>
     */
    private function columnas(): array
    {
        $nombres = $this->tipo === TipoModificacion::Traslado ? ['Crédito', 'Contracrédito'] : ['Valor'];

        return array_map(static fn (string $nombre): array => ['label' => $nombre, 'width' => self::VALOR, 'align' => 'R'], $nombres);
    }

    /**
     * @param  list<LineaModificacion>  $lineas
     * @return list<string>  lo que suman, en cada columna de valor
     */
    private function valores(array $lineas): array
    {
        return array_map(fn (float $total): string => $this->money($total), array_values(NuevaModificacionProyecto::totales($this->tipo, $lineas)));
    }

    private static function par(string $codigo, string $nombre): string
    {
        return trim($codigo.' - '.TitleCase::fromUpperCase($nombre), ' -');
    }
}
