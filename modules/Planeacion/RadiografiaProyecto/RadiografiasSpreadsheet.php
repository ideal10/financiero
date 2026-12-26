<?php

declare(strict_types=1);

namespace Modules\Planeacion\RadiografiaProyecto;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** El Excel del listado: un proyecto por fila. */
final readonly class RadiografiasSpreadsheet
{
    public const string FILE_NAME = 'radiografia_proyectos.xlsx';

    private const array VALORES = [
        'Banco de proyectos' => 'proyectado', 'Presupuesto inicial' => 'inicial', 'Definitivo' => 'definitivo', 'Diferencia' => 'diferencia', 'Certificado' => 'certificado',
        'CDP' => 'cdp', 'RP' => 'rp', 'Obligado' => 'cxp', 'Pagado' => 'egreso', 'Disponible para solicitar' => 'disponible',
    ];

    /**
     * @param  list<Radiografia>  $proyectos
     */
    public function __construct(
        private Issuer $issuer,
        private RadiografiaSearch $search,
        private array $proyectos,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $totales = array_map(static fn (Radiografia $proyecto): array => $proyecto->totales(), $this->proyectos);
        $sumas = [];
        foreach (array_values(self::VALORES) as $posicion => $campo) {
            $sumas[3 + $posicion] = round(array_sum(array_column($totales, $campo)), 2);
        }

        return (new ListingSpreadsheet(
            $this->issuer,
            'Radiografía de proyectos',
            $this->search->label(),
            [
                ['title' => 'BPIN', 'width' => 18, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Proyecto', 'width' => 55, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Programa', 'width' => 34, 'type' => ListingSpreadsheet::TEXT],
                ...array_map(static fn (string $titulo): array => ['title' => $titulo, 'width' => 19, 'type' => ListingSpreadsheet::AMOUNT], array_keys(self::VALORES)),
                ['title' => 'Estado', 'width' => 18, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Qué revisar', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
            ],
            array_map(static function (Radiografia $proyecto, array $valores): array {
                $hallazgos = $proyecto->hallazgos();

                return ListingSpreadsheet::row([
                    $proyecto->bpin, $proyecto->nombre, $proyecto->programa,
                    ...array_map(static fn (string $campo): float => $valores[$campo], array_values(self::VALORES)),
                    mb_strtoupper(EstadoCuadre::de($hallazgos)->nombre()),
                    implode('. ', array_unique(array_map(static fn (Hallazgo $hallazgo): string => $hallazgo->titulo, $hallazgos))),
                ]);
            }, $this->proyectos, $totales),
            $this->generatedAt,
            totals: ['label' => 'TOTAL: '.count($this->proyectos), 'values' => $sumas],
            logoPath: $this->logoPath,
            sheetName: 'Proyectos',
            subject: 'Planeación',
        ))->build();
    }
}
