<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use Modules\Planeacion\MetasPlan\RecursoDeMeta;
use Modules\Planeacion\Poai\Poai;

/**
 * El PDF del seguimiento, con lo que se ve en la pantalla. No lleva firmas: no
 * está en el catálogo de Firmas pdf.
 */
final readonly class SeguimientoPdtPdf
{
    public function __construct(
        private Issuer $issuer,
        private SeguimientoPdt $seguimiento,
        private ?GrupoSeguimiento $grupo,
        private string $logoPath = '',
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $total = $this->seguimiento->total();

        return new ListingPdf(
            $this->issuer,
            'Seguimiento al Plan de Desarrollo',
            ['Vigencia' => $this->seguimiento->periodo(), 'Metas' => (string) $total->cantidad(), 'Avance' => self::porcentaje($total->avance())],
            $this->grupo === null ? $this->columnasDeMetas() : $this->columnasDeResumen($this->grupo),
            $this->grupo === null ? $this->metas() : array_map(self::filaDeResumen(...), $this->seguimiento->resumen($this->grupo)),
            ['label' => 'Total', 'values' => $this->grupo === null ? self::valores($total->valores()) : array_slice(self::filaDeResumen($total), 1)],
            [
                ['label' => 'Plan de desarrollo', 'value' => $this->seguimiento->plan['nombre']],
                ['label' => 'Filtros', 'value' => $this->seguimiento->descripcion()],
            ],
            $this->logoPath,
            $this->printedBy,
            $this->ipAddress,
            $this->printedAt,
            6.5,
        );
    }

    /**
     * @return list<array{label: string, width?: float, align?: string}>
     */
    private function columnasDeMetas(): array
    {
        return [
            ['label' => 'Meta'],
            ['label' => 'Proyectos', 'width' => 46.0],
            ['label' => 'Programado', 'width' => 19.0, 'align' => 'R'],
            ['label' => 'Certificado', 'width' => 17.0, 'align' => 'R'],
            ['label' => 'Avance', 'width' => 14.0, 'align' => 'R'],
            ['label' => 'Estado', 'width' => 15.0, 'align' => 'C'],
            ...array_map(static fn (string $titulo): array => ['label' => $titulo, 'width' => 22.0, 'align' => 'R'], ['Presupuesto', 'Comprometido', 'Obligado', 'Pagado']),
            ['label' => 'Ejecución', 'width' => 15.0, 'align' => 'R'],
        ];
    }

    /**
     * @return list<list<string>>
     */
    private function metas(): array
    {
        return array_map(static fn (MetaSeguida $seguida): array => [
            trim("{$seguida->meta->codigo} - {$seguida->meta->nombre}", ' -')."\n{$seguida->meta->indicador} - {$seguida->clasificacion->nombreIndicador}",
            implode("\n", array_map(static fn (ProyectoDeMeta $proyecto): string => "{$proyecto->bpin} - {$proyecto->nombre}", $seguida->proyectos)) ?: 'Sin proyecto',
            trim(Poai::cantidad($seguida->programado()).' '.$seguida->unidad()),
            Poai::cantidad($seguida->certificado()),
            self::porcentaje($seguida->avance()),
            $seguida->estado()->nombre(),
            ...self::valores($seguida->valores()),
        ], $this->seguimiento->metas());
    }

    /**
     * @return list<array{label: string, width?: float, align?: string}>
     */
    private function columnasDeResumen(GrupoSeguimiento $grupo): array
    {
        return [
            ['label' => $grupo->nombre()],
            ['label' => 'Metas', 'width' => 12.0, 'align' => 'C'],
            ...array_map(static fn (string $nombre): array => ['label' => $nombre, 'width' => 17.0, 'align' => 'C'], array_values(EstadoMeta::nombres())),
            ['label' => 'Avance', 'width' => 15.0, 'align' => 'R'],
            ...array_map(static fn (string $titulo): array => ['label' => $titulo, 'width' => 24.0, 'align' => 'R'], ['Presupuesto', 'Comprometido', 'Obligado', 'Pagado']),
            ['label' => 'Ejecución', 'width' => 15.0, 'align' => 'R'],
        ];
    }

    /**
     * @return list<string>
     */
    private static function filaDeResumen(ResumenMetas $resumen): array
    {
        return [$resumen->nombre, (string) $resumen->cantidad(), ...array_map(strval(...), array_values($resumen->estados())), self::porcentaje($resumen->avance()), ...self::valores($resumen->valores())];
    }

    /**
     * Los de la tabla: presupuesto, comprometido, obligado, pagado y lo ejecutado.
     *
     * @param  array<string, float>  $valores
     * @return list<string>
     */
    private static function valores(array $valores): array
    {
        return [...array_map(static fn (string $campo): string => number_format($valores[$campo], 2), ['definitivo', 'rp', 'cxp', 'egreso']), self::porcentaje(RecursoDeMeta::ejecucion($valores))];
    }

    private static function porcentaje(?float $fraccion): string
    {
        return $fraccion === null ? '—' : number_format($fraccion * 100, 2).' %';
    }
}
