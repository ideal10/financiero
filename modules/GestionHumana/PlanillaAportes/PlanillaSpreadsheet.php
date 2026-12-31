<?php

declare(strict_types=1);

namespace Modules\GestionHumana\PlanillaAportes;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\GestionHumana\Pago\EstadoPago;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** El Excel de una planilla: una hoja con cada pago y otra con una fila por persona. */
final readonly class PlanillaSpreadsheet
{
    /** Las bases, que solo van por pago. */
    private const array BASES = ['valor_ibc' => 'IBC', 'valor_ibc_para' => 'Base parafiscales', 'valor_ibc_arl' => 'Base ARL'];

    /**
     * @param  array<string, mixed>  $planilla  de PlanillaReader::leer()
     * @param  list<PersonaCotizante>  $personas
     */
    public function __construct(
        private Issuer $issuer,
        private array $planilla,
        private array $personas,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $libro = $this->porPago()->build();
        $libro->addExternalSheet($this->porPersona()->build()->getActiveSheet());
        $libro->setActiveSheetIndex(0);

        return $libro;
    }

    private function porPago(): ListingSpreadsheet
    {
        $grupos = [];
        foreach ($this->planilla['filas'] as $fila) {
            $grupos['d'.$fila['documento']][] = $fila;
        }
        $valores = [...array_keys(self::BASES), ...array_keys(PersonaCotizante::VALORES)];
        $filas = [];
        foreach ($grupos as $suyas) {
            foreach ($suyas as $fila) {
                $filas[] = ListingSpreadsheet::row([$fila['nombre'], $fila['nombre_tercero'], $fila['documento'], $fila['salario'], $fila['dias'], ...array_map(static fn (string $campo): float => $fila[$campo], $valores)]);
            }
            $filas[] = ListingSpreadsheet::row(['Subtotal', $suyas[0]['nombre_tercero'], $suyas[0]['documento'], null, null, null, null, null, ...PersonaCotizante::sumas($suyas)], ListingSpreadsheet::SUBTOTAL);
        }

        return $this->hoja('Pagos', [
            self::columna('Tipo', 40, ListingSpreadsheet::TEXT), self::columna('Persona', 36, ListingSpreadsheet::TEXT), self::columna('Documento', 14, ListingSpreadsheet::CODE),
            self::columna('Básico', 15, ListingSpreadsheet::AMOUNT), self::columna('Días', 7, ListingSpreadsheet::NUMBER), ...array_map(self::columna(...), array_values(self::BASES)),
        ], $filas);
    }

    private function porPersona(): ListingSpreadsheet
    {
        return $this->hoja('Personas', [
            self::columna('Documento', 14, ListingSpreadsheet::CODE), self::columna('Nombre', 36, ListingSpreadsheet::TEXT), self::columna('Cargo', 34, ListingSpreadsheet::TEXT), self::columna('Sector', 26, ListingSpreadsheet::TEXT),
            self::columna('Básico', 15, ListingSpreadsheet::AMOUNT), self::columna('Días', 7, ListingSpreadsheet::NUMBER),
        ], array_map(static fn (PersonaCotizante $una): array => ListingSpreadsheet::row([$una->documento, $una->nombre, $una->cargo, $una->sector, $una->salario, $una->dias, ...$una->valores]), $this->personas));
    }

    /** @return array{title: string, width: int, type: string} */
    private static function columna(string $titulo, int $ancho = 15, string $tipo = ListingSpreadsheet::AMOUNT): array
    {
        return ['title' => $titulo, 'width' => $ancho, 'type' => $tipo];
    }

    /**
     * @param  list<array{title: string, width: int, type: string}>  $datos  las columnas de antes de los aportes
     * @param  list<array<string, mixed>>  $filas
     */
    private function hoja(string $nombre, array $datos, array $filas): ListingSpreadsheet
    {
        $subtitulo = "Planilla {$this->planilla['id']}   ·   Mes ".implode('/', array_reverse(explode('-', $this->planilla['mes'])))."   ·   {$this->planilla['descripcion']}".($this->planilla['estado'] === EstadoPago::Anulado->value ? '   ·   ANULADA' : '');
        $totales = [];
        foreach (PersonaCotizante::sumas($this->planilla['filas']) as $indice => $suma) {
            $totales[$indice + count($datos)] = $suma;
        }

        return new ListingSpreadsheet($this->issuer, 'Planilla de aportes', $subtitulo, [...$datos, ...array_map(self::columna(...), array_values(PersonaCotizante::VALORES))], $filas, $this->generatedAt, ['label' => 'TOTAL', 'values' => $totales], [], $this->logoPath, $nombre, 'Gestión Humana');
    }
}
