<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConstitucionCierre;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de una lista de saldos: los de una constitución o los que se
 * pueden constituir. Trae todos los clasificadores del rubro, que sirven para
 * adicionar las reservas al presupuesto siguiente.
 */
final readonly class ConstitucionSpreadsheet
{
    /**
     * @param  list<LineaConstitucion>  $lineas
     * @param  list<string>  $notas
     */
    public function __construct(
        private Issuer $issuer,
        private TipoConstitucion $tipo,
        private string $subtitulo,
        private array $lineas,
        private string $generatedAt,
        private string $logoPath = '',
        private array $notas = [],
    ) {
    }

    public function build(): Spreadsheet
    {
        $reservas = $this->tipo === TipoConstitucion::Reservas;
        $columna = static fn (string $titulo, int $ancho, string $tipo = ListingSpreadsheet::TEXT): array => ['title' => $titulo, 'width' => $ancho, 'type' => $tipo];
        $suma = fn (string $campo): float => round(array_sum(array_map(static fn (LineaConstitucion $linea): float => $linea->{$campo}, $this->lineas)), 2);

        return (new ListingSpreadsheet(
            $this->issuer,
            $this->tipo->nombre(),
            $this->subtitulo,
            [
                $columna('RP', 10, ListingSpreadsheet::CODE),
                $columna('Fecha RP', 13, ListingSpreadsheet::DATE),
                $columna('CDP', 10, ListingSpreadsheet::CODE),
                $columna('Contrato', 14, ListingSpreadsheet::CODE),
                $columna('Documento', 16, ListingSpreadsheet::CODE),
                $columna('Tercero', 38),
                $columna('Objeto', 55),
                $columna('Rubro', 42),
                $columna('Descripción', 50),
                $columna('Clase', 18),
                $columna('Cuenta', 22, ListingSpreadsheet::CODE),
                $columna('Fuente', 16, ListingSpreadsheet::CODE),
                $columna('Dependencia', 13, ListingSpreadsheet::CODE),
                $columna('Vigencia del gasto', 12, ListingSpreadsheet::CODE),
                $columna('Medio de pago', 11, ListingSpreadsheet::CODE),
                $columna('CPC', 14, ListingSpreadsheet::CODE),
                $columna('Compromiso', 19, ListingSpreadsheet::AMOUNT),
                $columna('Obligación', 19, ListingSpreadsheet::AMOUNT),
                $columna('Pago', 19, ListingSpreadsheet::AMOUNT),
                $columna($reservas ? 'Reserva' : 'Por pagar', 19, ListingSpreadsheet::AMOUNT),
                $columna($reservas ? 'Justificación' : 'Soporte', 50),
            ],
            array_map(static fn (LineaConstitucion $linea): array => ListingSpreadsheet::row([
                $linea->rp, substr($linea->fechaRp, 0, 10), $linea->cdp, $linea->contrato, $linea->documento, $linea->tercero, $linea->objeto,
                $linea->rubro, $linea->descripcion, $linea->clase(), $linea->cuenta, $linea->fuente, $linea->dependencia, $linea->vigenciaGasto, $linea->medioPago, $linea->cpc,
                $linea->compromiso, $linea->obligacion, $linea->pago, $linea->valor,
                $reservas ? $linea->justificacion : ($linea->anticipo ? 'Anticipo. ' : '').$linea->soporte,
            ]), $this->lineas),
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [16 => $suma('compromiso'), 17 => $suma('obligacion'), 18 => $suma('pago'), 19 => $suma('valor')]],
            notes: $this->notas,
            logoPath: $this->logoPath,
            sheetName: mb_substr($this->tipo->nombre(), 0, 31),
            subject: 'Presupuesto',
        ))->build();
    }
}
