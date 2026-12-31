<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Descuento;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * La plantilla vacía que lee CargaDescuentos, con las mismas columnas de siempre, y otra
 * hoja con los códigos que se pueden escribir.
 */
final readonly class PlantillaDescuentosSpreadsheet
{
    public const string FILE_NAME = 'plantilla_descuentos_nomina.xlsx';

    /** Título => ancho. */
    private const array COLUMNAS = ['Contrato laboral' => 17, 'Valor' => 17, 'Cuotas' => 10, 'Modo de pago' => 15, 'Variable de descuento' => 22, 'Tipo de pago' => 14, 'Descripción' => 60];

    /** @param  array{contratos: list<array<string, mixed>>, variables: array<string, list<array<string, mixed>>>, pagos: list<array<string, mixed>>}  $listas  CatalogoDescuento::listas() */
    public function __construct(private array $listas)
    {
    }

    public function build(): Spreadsheet
    {
        $libro = new Spreadsheet();
        $libro->getProperties()->setCreator('IDEAL 10')->setTitle('Plantilla de descuentos de nómina');
        $hoja = $libro->getActiveSheet()->setTitle('Descuentos');
        $hoja->mergeCells('A1:G1')->setCellValue('A1', 'PLANTILLA DESCUENTOS DE NÓMINA');
        $hoja->mergeCells('A2:G2')->setCellValue('A2', 'Un descuento por fila, desde la 4. La primera cuota es la de este mes. Los códigos están en la hoja Códigos.');
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $hoja->getStyle('A2')->getFont()->setItalic(true);
        $this->titulos($hoja, 'A', CargaDescuentos::PRIMERA_FILA - 1, self::COLUMNAS);
        $hoja->getStyle('B4:B1000')->getNumberFormat()->setFormatCode('#,##0.00');
        // Como texto: un código "02" no pierde el cero.
        $hoja->getStyle('D4:F1000')->getNumberFormat()->setFormatCode('@');
        $hoja->freezePane('A'.CargaDescuentos::PRIMERA_FILA);

        $codigos = $libro->createSheet()->setTitle('Códigos');
        $activos = static fn (array $lista): array => array_values(array_filter($lista, static fn (array $opcion): bool => $opcion['activo']));
        $this->lista($codigos, 'A', ['Contrato' => 11, 'Persona' => 40], array_map(static fn (array $contrato): array => [$contrato['code'], $contrato['name']], $this->listas['contratos']));
        $this->lista($codigos, 'D', ['Variable CSF' => 14, 'Nombre' => 40], array_map(static fn (array $variable): array => [$variable['codigo'], $variable['nombre']], $activos($this->listas['variables'][CatalogoDescuento::CSF])));
        $this->lista($codigos, 'G', ['Variable SSF' => 14, 'Nombre' => 30], array_map(static fn (array $variable): array => [$variable['codigo'], $variable['nombre']], $activos($this->listas['variables'][CatalogoDescuento::SSF])));
        $this->lista($codigos, 'J', ['Tipo de pago' => 14, 'Nombre' => 50], array_map(static fn (array $pago): array => [$pago['codigo'], $pago['nombre']], $activos($this->listas['pagos'])));
        $codigos->freezePane('A2');

        return $libro;
    }

    /**
     * @param  array<string, int>  $titulos
     * @param  list<list<string>>  $filas
     */
    private function lista(Worksheet $hoja, string $columna, array $titulos, array $filas): void
    {
        $this->titulos($hoja, $columna, 1, $titulos);
        foreach ($filas as $indice => [$codigo, $nombre]) {
            $siguiente = str_increment($columna);
            $hoja->setCellValueExplicit($columna.($indice + 2), $codigo, DataType::TYPE_STRING);
            $hoja->setCellValueExplicit($siguiente.($indice + 2), $nombre, DataType::TYPE_STRING);
        }
    }

    /** @param  array<string, int>  $titulos */
    private function titulos(Worksheet $hoja, string $columna, int $fila, array $titulos): void
    {
        foreach ($titulos as $titulo => $ancho) {
            $hoja->setCellValue($columna.$fila, $titulo);
            $hoja->getColumnDimension($columna)->setWidth($ancho);
            $estilo = $hoja->getStyle($columna.$fila);
            $estilo->getFont()->setBold(true);
            $estilo->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9EAD3');
            $estilo->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $columna = str_increment($columna);
        }
    }
}
