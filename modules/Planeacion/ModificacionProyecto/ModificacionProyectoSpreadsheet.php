<?php

declare(strict_types=1);

namespace Modules\Planeacion\ModificacionProyecto;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Presupuesto\Modificaciones\ActoModificable;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\TipoModificacion;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de una modificación al proyecto: sus rubros, con cada clasificador
 * en su columna.
 */
final readonly class ModificacionProyectoSpreadsheet
{
    /**
     * @param  list<LineaModificacion>  $lineas  con los nombres de RubrosProyectoQuery::describir()
     */
    public function __construct(
        private Issuer $issuer,
        private ActoModificable $acto,
        private TipoModificacion $tipo,
        private array $lineas,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function fileName(): string
    {
        return strtr(mb_strtolower($this->tipo->nombre()), ['ó' => 'o']).'_proyecto_'.$this->acto->consecutivo.'.xlsx';
    }

    public function build(): Spreadsheet
    {
        $traslado = $this->tipo === TipoModificacion::Traslado;
        $texto = static fn (string $titulo, int $ancho): array => ['title' => $titulo, 'width' => $ancho, 'type' => ListingSpreadsheet::TEXT];
        $codigo = static fn (string $titulo, int $ancho): array => ['title' => $titulo, 'width' => $ancho, 'type' => ListingSpreadsheet::CODE];
        $columnas = [
            $codigo('BPIN', 20), $texto('Proyecto', 50), $codigo('Indicador', 14), $texto('Nombre del indicador', 40), $codigo('Meta', 10), $texto('Nombre de la meta', 40),
            $codigo('Fuente', 18), $texto('Nombre de la fuente', 40), $codigo('Dependencia', 14), $codigo('Medio de pago', 14),
        ];
        $primera = count($columnas);
        foreach ($traslado ? ['Crédito', 'Contracrédito'] : ['Valor'] as $titulo) {
            $columnas[] = ['title' => $titulo, 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT];
        }
        $totales = array_values(NuevaModificacionProyecto::totales($this->tipo, $this->lineas));

        return (new ListingSpreadsheet(
            $this->issuer,
            $this->tipo->nombre().' al proyecto',
            implode('   ·   ', [
                'Acto '.$this->acto->nombre(),
                'Fecha '.$this->acto->fechaFormato(),
                'Autorizado $'.number_format($this->acto->valor($this->tipo), 2),
                $this->acto->nombreEstado(),
            ]),
            $columnas,
            array_map(static fn (LineaModificacion $linea): array => ListingSpreadsheet::row([
                $linea->bpin, $linea->nombre('nombre_proyecto'), $linea->indicador, $linea->nombre('nombre_indicador'), $linea->meta, $linea->nombre('nombre_meta'),
                $linea->fuente, $linea->nombre('nombre_fuente'), $linea->dependencia, $linea->medioPago,
                ...($traslado ? [$linea->credito(), $linea->contracredito()] : [$linea->valor]),
            ]), $this->lineas),
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => array_combine(range($primera, $primera + count($totales) - 1), $totales)],
            logoPath: $this->logoPath,
            sheetName: $this->tipo->nombre(),
            subject: 'Planeación',
        ))->build();
    }
}
