<?php

declare(strict_types=1);

namespace Modules\Planeacion\Poai;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel del POAI. Resumido: las columnas de la pantalla, con una banda y un
 * subtotal por proyecto. Detallado: cada recurso en una fila con toda su
 * clasificación, sin subtotales, para filtrar y sumar.
 */
final readonly class PoaiSpreadsheet
{
    public function __construct(
        private Issuer $issuer,
        private Poai $poai,
        private bool $detallado,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columnas = $this->detallado ? $this->columnasDetalladas() : $this->columnasResumidas();

        return (new ListingSpreadsheet(
            $this->issuer,
            Poai::TITULO,
            $this->poai->plan.'   ·   '.$this->poai->descripcion(),
            $columnas,
            $this->detallado ? array_map(self::filaDetallada(...), $this->poai->renglones) : $this->filasResumidas(),
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [count($columnas) - 1 => $this->poai->total()]],
            notes: $this->poai->avisos,
            logoPath: $this->logoPath,
            sheetName: 'POAI '.$this->poai->filtros->vigencia,
            subject: 'Planeación',
        ))->build();
    }

    /**
     * @return list<array{title: string, width: int, type?: string}>
     */
    private function columnasResumidas(): array
    {
        return [
            ['title' => 'Meta', 'width' => 50],
            ['title' => 'Indicador de producto', 'width' => 45],
            ...$this->cantidades(),
            ['title' => 'Fuente', 'width' => 45],
            ['title' => 'Medio de pago', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Valor', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
        ];
    }

    /**
     * Las del reporte anterior, en su orden.
     *
     * @return list<array{title: string, width: int, type?: string}>
     */
    private function columnasDetalladas(): array
    {
        [$unidad, $lineaBase, $cuatrienio, $vigencia] = $this->cantidades();

        return [
            ['title' => 'Línea estratégica', 'width' => 24],
            ['title' => 'Sector', 'width' => 24],
            ['title' => 'Programa', 'width' => 34],
            ['title' => 'Subprograma', 'width' => 30],
            ['title' => 'Producto', 'width' => 34],
            ['title' => 'Actividades', 'width' => 40],
            ['title' => 'Indicador de producto', 'width' => 34],
            $unidad,
            ['title' => 'BPIN', 'width' => 18, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Proyecto', 'width' => 50],
            ['title' => 'Meta', 'width' => 40],
            $lineaBase,
            $cuatrienio,
            $vigencia,
            ['title' => 'Dependencia responsable', 'width' => 26],
            ['title' => 'Fuente', 'width' => 40],
            ['title' => 'Medio de pago', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Valor', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
        ];
    }

    /**
     * @return array{array{title: string, width: int, type: string}, array{title: string, width: int, type: string}, array{title: string, width: int, type: string}, array{title: string, width: int, type: string}}
     */
    private function cantidades(): array
    {
        return [
            ['title' => 'Unidad', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Línea base', 'width' => 12, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Meta cuatrienio', 'width' => 12, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Meta '.$this->poai->filtros->vigencia, 'width' => 12, 'type' => ListingSpreadsheet::AMOUNT],
        ];
    }

    /**
     * @return list<array{cells: list<string|int|float|null>, kind: string}>
     */
    private function filasResumidas(): array
    {
        $filas = [];
        foreach ($this->poai->proyectos() as $proyecto) {
            $datos = $proyecto->datos();
            $filas[] = ListingSpreadsheet::row([implode('   ·   ', array_filter([
                self::conNombre($datos->bpin, $datos->objeto),
                $datos->nombreDependencia,
                $datos->linea(),
                self::conNombre($datos->sector, $datos->nombreSector),
                self::conNombre($datos->programa, $datos->nombrePrograma),
            ]))], ListingSpreadsheet::GROUP);
            foreach ($proyecto->renglones as $renglon) {
                $filas[] = ListingSpreadsheet::row([
                    self::conNombre($renglon->meta, $renglon->nombreMeta),
                    self::conNombre($renglon->indicador, $renglon->nombreIndicador),
                    $renglon->unidad,
                    $renglon->lineaBase,
                    $renglon->cuatrienio,
                    $renglon->programado,
                    self::conNombre($renglon->fuente, $renglon->nombreFuente),
                    $renglon->medioPago,
                    $renglon->valor,
                ]);
            }
            $filas[] = ListingSpreadsheet::row(['Subtotal del proyecto', '', '', '', '', '', '', '', $proyecto->total()], ListingSpreadsheet::SUBTOTAL);
        }

        return $filas;
    }

    /**
     * @return array{cells: list<string|int|float|null>, kind: string}
     */
    private static function filaDetallada(RenglonPoai $renglon): array
    {
        return ListingSpreadsheet::row([
            $renglon->linea(),
            self::conNombre($renglon->sector, $renglon->nombreSector),
            self::conNombre($renglon->programa, $renglon->nombrePrograma),
            self::conNombre($renglon->subprograma, $renglon->nombreSubprograma),
            self::conNombre($renglon->producto, $renglon->nombreProducto),
            implode("\n", $renglon->actividades),
            self::conNombre($renglon->indicador, $renglon->nombreIndicador),
            $renglon->unidad,
            $renglon->bpin,
            $renglon->objeto,
            self::conNombre($renglon->meta, $renglon->nombreMeta),
            $renglon->lineaBase,
            $renglon->cuatrienio,
            $renglon->programado,
            $renglon->nombreDependencia,
            self::conNombre($renglon->fuente, $renglon->nombreFuente),
            $renglon->medioPago,
            $renglon->valor,
        ]);
    }

    private static function conNombre(string $codigo, string $nombre): string
    {
        return trim($codigo.' - '.$nombre, ' -');
    }
}
