<?php

declare(strict_types=1);

namespace Modules\Planeacion\RadiografiaProyecto;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** El Excel de un proyecto: sus recursos comparados y, en las notas, lo que hay que revisar. */
final readonly class RadiografiaSpreadsheet
{
    private const array VALORES = [
        'Banco de proyectos' => 'proyectado', 'Presupuesto inicial' => 'inicial', 'Adiciones' => 'adicion', 'Reducciones' => 'reduccion', 'Créditos' => 'credito', 'Contracréditos' => 'contracredito',
        'Definitivo' => 'definitivo', 'Diferencia' => 'diferencia', 'Por certificar' => 'solicitado', 'Certificado' => 'certificado', 'CDP' => 'cdp', 'RP' => 'rp', 'Obligado' => 'cxp', 'Pagado' => 'egreso',
        'Disponible para solicitar' => 'disponible',
    ];

    public function __construct(
        private Issuer $issuer,
        private Radiografia $proyecto,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function fileName(): string
    {
        return "radiografia_{$this->proyecto->bpin}_{$this->proyecto->vigencia}.xlsx";
    }

    public function build(): Spreadsheet
    {
        $totales = $this->proyecto->totales();
        $sumas = [];
        foreach (array_values(self::VALORES) as $posicion => $campo) {
            $sumas[3 + $posicion] = $totales[$campo];
        }

        return (new ListingSpreadsheet(
            $this->issuer,
            'Radiografía del proyecto '.$this->proyecto->bpin,
            $this->proyecto->nombre.'   ·   Vigencia '.$this->proyecto->vigencia,
            [
                ['title' => 'Indicador', 'width' => 40, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Fuente', 'width' => 40, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Medio de pago', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
                ...array_map(static fn (string $titulo): array => ['title' => $titulo, 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT], array_keys(self::VALORES)),
            ],
            array_map(static function (RubroProyecto $rubro): array {
                $valores = $rubro->toArray();

                return ListingSpreadsheet::row([
                    trim("{$rubro->indicador} - {$rubro->nombreIndicador}", ' -'), trim("{$rubro->fuente} - {$rubro->nombreFuente}", ' -'), $rubro->medioPago,
                    ...array_map(static fn (string $campo): float => (float) $valores[$campo], array_values(self::VALORES)),
                ]);
            }, $this->proyecto->rubros),
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => $sumas],
            notes: array_map(static fn (Hallazgo $hallazgo): string => implode(' ', array_filter([$hallazgo->titulo.'.', $hallazgo->rubro === '' ? '' : $hallazgo->rubro.'.', $hallazgo->porque, $hallazgo->solucion])), $this->proyecto->hallazgos()),
            logoPath: $this->logoPath,
            sheetName: 'Recursos',
            subject: 'Planeación',
        ))->build();
    }
}
