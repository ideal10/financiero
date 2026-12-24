<?php

declare(strict_types=1);

namespace Modules\Planeacion\Poai;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * El PDF del POAI. Resumido: una banda por proyecto, con su dependencia y su
 * clasificación, sus metas y fuentes, y su subtotal. Detallado: cada recurso con
 * su clasificación en columnas. No lleva firmas: no está en el catálogo de
 * Firmas pdf.
 */
final readonly class PoaiPdf
{
    public function __construct(
        private Issuer $issuer,
        private Poai $poai,
        private bool $detallado = false,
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
            Poai::TITULO,
            [
                'Vigencia' => (string) $this->poai->filtros->vigencia,
                'Proyectos' => (string) count($this->poai->proyectos()),
                'Metas' => (string) $this->poai->metas(),
            ],
            $this->detallado ? $this->columnasDetalladas() : $this->columnasResumidas(),
            $this->detallado ? array_map(self::filaDetallada(...), $this->poai->renglones) : $this->filasResumidas(),
            ['label' => 'Total', 'values' => [self::dinero($this->poai->total())]],
            [
                ['label' => 'Plan de desarrollo', 'value' => $this->poai->plan],
                ['label' => 'Filtros', 'value' => $this->poai->descripcion()],
            ],
            $this->logoPath,
            $this->printedBy,
            $this->ipAddress,
            $this->printedAt,
            $this->detallado ? 4.5 : 6.5,
        );
    }

    /**
     * @return list<array{label: string, width?: float, align?: string}>
     */
    private function columnasResumidas(): array
    {
        return [
            ['label' => 'Meta'],
            ['label' => 'Indicador de producto'],
            ['label' => 'Unidad', 'width' => 17.0, 'align' => 'C'],
            ['label' => 'Línea base', 'width' => 13.0, 'align' => 'R'],
            ['label' => 'Meta cuatrienio', 'width' => 16.0, 'align' => 'R'],
            ['label' => 'Meta '.$this->poai->filtros->vigencia, 'width' => 13.0, 'align' => 'R'],
            ['label' => 'Fuente', 'width' => 58.0],
            ['label' => 'Valor', 'width' => 27.0, 'align' => 'R'],
        ];
    }

    /**
     * @return list<list<string>|array{cells: list<string>, kind: string}>
     */
    private function filasResumidas(): array
    {
        $filas = [];
        foreach ($this->poai->proyectos() as $proyecto) {
            $filas[] = ['cells' => [self::banda($proyecto->datos())], 'kind' => 'group'];
            foreach ($proyecto->renglones as $renglon) {
                $filas[] = [
                    $renglon->meta.' - '.$renglon->nombreMeta,
                    $renglon->indicador.' - '.$renglon->nombreIndicador,
                    $renglon->unidad,
                    Poai::cantidad($renglon->lineaBase),
                    Poai::cantidad($renglon->cuatrienio),
                    Poai::cantidad($renglon->programado),
                    $renglon->fuente.' - '.$renglon->nombreFuente,
                    self::dinero($renglon->valor),
                ];
            }
            $filas[] = ['cells' => ['Subtotal del proyecto', '', '', '', '', '', '', self::dinero($proyecto->total())], 'kind' => 'subtotal'];
        }

        return $filas;
    }

    /**
     * @return list<array{label: string, width?: float, align?: string}>
     */
    private function columnasDetalladas(): array
    {
        return [
            ['label' => 'Línea estratégica', 'width' => 15.0],
            ['label' => 'Sector', 'width' => 14.0],
            ['label' => 'Programa', 'width' => 17.0],
            ['label' => 'Subprograma', 'width' => 15.0],
            ['label' => 'Producto', 'width' => 18.0],
            ['label' => 'Actividades', 'width' => 20.0],
            ['label' => 'Indicador de producto', 'width' => 19.0],
            ['label' => 'Unidad', 'width' => 10.0, 'align' => 'C'],
            ['label' => 'Proyecto'],
            ['label' => 'Meta', 'width' => 24.0],
            ['label' => 'Línea base', 'width' => 8.0, 'align' => 'R'],
            ['label' => 'Meta cuatr.', 'width' => 9.0, 'align' => 'R'],
            ['label' => 'Meta '.$this->poai->filtros->vigencia, 'width' => 8.0, 'align' => 'R'],
            ['label' => 'Dependencia responsable', 'width' => 17.0],
            ['label' => 'Fuente', 'width' => 19.0],
            ['label' => 'Valor', 'width' => 17.0, 'align' => 'R'],
        ];
    }

    /**
     * @return list<string>
     */
    private static function filaDetallada(RenglonPoai $renglon): array
    {
        return [
            $renglon->linea(),
            "{$renglon->sector} - {$renglon->nombreSector}",
            "{$renglon->programa} - {$renglon->nombrePrograma}",
            "{$renglon->subprograma} - {$renglon->nombreSubprograma}",
            "{$renglon->producto} - {$renglon->nombreProducto}",
            implode("\n", $renglon->actividades),
            "{$renglon->indicador} - {$renglon->nombreIndicador}",
            $renglon->unidad,
            "{$renglon->bpin} - {$renglon->objeto}",
            "{$renglon->meta} - {$renglon->nombreMeta}",
            Poai::cantidad($renglon->lineaBase),
            Poai::cantidad($renglon->cuatrienio),
            Poai::cantidad($renglon->programado),
            $renglon->nombreDependencia,
            "{$renglon->fuente} - {$renglon->nombreFuente}",
            self::dinero($renglon->valor),
        ];
    }

    private static function dinero(float $valor): string
    {
        return number_format($valor, 2);
    }

    private static function banda(RenglonPoai $datos): string
    {
        return "{$datos->bpin} - {$datos->objeto}\n".implode('   ·   ', array_filter([
            $datos->nombreDependencia,
            $datos->linea() === '' ? '' : 'Línea: '.$datos->linea(),
            "Sector: {$datos->sector} - {$datos->nombreSector}",
            "Programa: {$datos->programa} - {$datos->nombrePrograma}",
        ]));
    }
}
