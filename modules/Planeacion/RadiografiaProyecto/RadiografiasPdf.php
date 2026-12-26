<?php

declare(strict_types=1);

namespace Modules\Planeacion\RadiografiaProyecto;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/** El PDF del listado: un proyecto por fila, con el total de los encontrados. */
final readonly class RadiografiasPdf
{
    public const string FILE_NAME = 'radiografia_proyectos.pdf';

    private const array VALORES = [
        'Banco' => 'proyectado', 'Definitivo' => 'definitivo', 'Diferencia' => 'diferencia', 'Certificado' => 'certificado',
        'CDP' => 'cdp', 'Pagado' => 'egreso', 'Disponible' => 'disponible',
    ];

    /**
     * @param  list<Radiografia>  $proyectos
     */
    public function __construct(
        private Issuer $issuer,
        private RadiografiaSearch $search,
        private array $proyectos,
        private string $logoPath = '',
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $totales = array_map(static fn (Radiografia $proyecto): array => $proyecto->totales(), $this->proyectos);
        $numero = static fn (float $valor): string => number_format($valor, 2, '.', ',');

        return new ListingPdf(
            $this->issuer,
            'Radiografía de proyectos',
            ['Vigencia' => $this->search->vigencia, 'Proyectos' => (string) count($this->proyectos)],
            [
                ['label' => 'BPIN', 'width' => 24.0, 'align' => 'C'],
                ['label' => 'Proyecto'],
                ...array_map(static fn (string $titulo): array => ['label' => $titulo, 'width' => 23.0, 'align' => 'R'], array_keys(self::VALORES)),
                ['label' => 'Estado', 'width' => 19.0, 'align' => 'C'],
            ],
            [
                ...array_map(static fn (Radiografia $proyecto, array $valores): array => [
                    $proyecto->bpin,
                    $proyecto->nombre,
                    ...array_map(static fn (string $campo): string => $numero($valores[$campo]), array_values(self::VALORES)),
                    EstadoCuadre::de($proyecto->hallazgos())->nombre(),
                ], $this->proyectos, $totales),
                // Como fila y no como totales: después de los valores va el estado.
                ['cells' => ['', 'TOTAL', ...array_map(static fn (string $campo): string => $numero(round(array_sum(array_column($totales, $campo)), 2)), array_values(self::VALORES)), ''], 'kind' => 'subtotal'],
            ],
            summary: [['label' => 'Filtros', 'value' => $this->search->label()]],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
            fontSize: 6.5,
        );
    }
}
