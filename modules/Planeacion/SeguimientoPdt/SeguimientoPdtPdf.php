<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use Modules\Planeacion\MetasPlan\RecursoDeMeta;
use Modules\Planeacion\Poai\Poai;

/**
 * El PDF del seguimiento, con la pestaña que se ve en la pantalla. No lleva
 * firmas: no está en el catálogo de Firmas pdf.
 */
final readonly class SeguimientoPdtPdf
{
    /** Del presupuesto: su título y su campo. */
    private const array VALORES = ['Presupuesto' => 'definitivo', 'Comprometido' => 'rp', 'Obligado' => 'cxp', 'Pagado' => 'egreso'];

    public function __construct(
        private Issuer $issuer,
        private SeguimientoPdt $seguimiento,
        private ?GrupoSeguimiento $grupo,
        private ParteSeguimiento $parte,
        private string $logoPath = '',
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        [$columnas, $filas, $totales] = match ($this->parte) {
            ParteSeguimiento::Fisico => $this->grupo === null ? $this->metasFisicas() : $this->resumenFisico($this->grupo),
            ParteSeguimiento::Financiero => $this->grupo === null ? $this->metasFinancieras() : $this->resumenFinanciero($this->grupo),
        };

        return new ListingPdf(
            $this->issuer,
            'Seguimiento al Plan de Desarrollo',
            ['Vigencia' => $this->seguimiento->periodo(), 'Corte' => $this->seguimiento->corte(), 'Avance físico' => self::porcentaje($this->seguimiento->total()->avance())],
            $columnas,
            $filas,
            ['label' => 'Total', 'values' => $totales],
            [
                ['label' => $this->parte->nombre(), 'value' => $this->seguimiento->plan['nombre']],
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
     * @return array{list<array{label: string, width?: float, align?: string}>, list<list<string>>, list<string>}
     */
    private function metasFisicas(): array
    {
        return [
            [
                ['label' => 'Meta'],
                ['label' => 'Proyectos', 'width' => 72.0],
                ['label' => 'Programado', 'width' => 24.0, 'align' => 'R'],
                ['label' => 'Certificado', 'width' => 20.0, 'align' => 'R'],
                ['label' => 'Avance', 'width' => 18.0, 'align' => 'R'],
                ['label' => 'Rango', 'width' => 24.0, 'align' => 'C'],
            ],
            array_map(static fn (MetaSeguida $seguida): array => [
                ...self::identidad($seguida),
                trim(Poai::cantidad($seguida->programado()).' '.$seguida->unidad()),
                Poai::cantidad($seguida->certificado()),
                self::porcentaje($seguida->avance()),
                $seguida->rango()->nombre(),
            ], $this->seguimiento->metas()),
            [self::porcentaje($this->seguimiento->total()->avance()), ''],
        ];
    }

    /**
     * @return array{list<array{label: string, width?: float, align?: string}>, list<list<string>>, list<string>}
     */
    private function metasFinancieras(): array
    {
        return [
            [['label' => 'Meta'], ['label' => 'Proyectos', 'width' => 46.0], ...self::columnasDeValores()],
            array_map(static fn (MetaSeguida $seguida): array => [...self::identidad($seguida), ...self::valores($seguida->valores())], $this->seguimiento->metasConRecursos()),
            self::valores($this->seguimiento->total()->valores()),
        ];
    }

    /**
     * @return array{list<array{label: string, width?: float, align?: string}>, list<list<string>>, list<string>}
     */
    private function resumenFisico(GrupoSeguimiento $grupo): array
    {
        $fila = static fn (ResumenMetas $resumen): array => [$resumen->nombre, (string) $resumen->cantidad(), ...array_map(strval(...), array_values($resumen->rangos())), self::porcentaje($resumen->avance())];

        return [
            [
                ['label' => $grupo->nombre()],
                ['label' => 'Metas', 'width' => 16.0, 'align' => 'C'],
                ...array_map(static fn (string $nombre): array => ['label' => $nombre, 'width' => 24.0, 'align' => 'C'], array_values(RangoAvance::nombres())),
                ['label' => 'Avance', 'width' => 20.0, 'align' => 'R'],
            ],
            array_map($fila, $this->seguimiento->resumen($grupo)),
            array_slice($fila($this->seguimiento->total()), 1),
        ];
    }

    /**
     * @return array{list<array{label: string, width?: float, align?: string}>, list<list<string>>, list<string>}
     */
    private function resumenFinanciero(GrupoSeguimiento $grupo): array
    {
        $fila = static fn (ResumenMetas $resumen): array => [$resumen->nombre, (string) $resumen->conRecursos(), ...self::valores($resumen->valores())];
        $conRecursos = array_values(array_filter($this->seguimiento->resumen($grupo), static fn (ResumenMetas $resumen): bool => $resumen->conRecursos() > 0));

        return [
            [['label' => $grupo->nombre()], ['label' => 'Metas', 'width' => 14.0, 'align' => 'C'], ...self::columnasDeValores()],
            array_map($fila, $conRecursos),
            array_slice($fila($this->seguimiento->total()), 1),
        ];
    }

    /**
     * La meta con su indicador, y sus proyectos.
     *
     * @return list<string>
     */
    private static function identidad(MetaSeguida $seguida): array
    {
        return [
            trim("{$seguida->meta->codigo} - {$seguida->meta->nombre}", ' -')."\n{$seguida->meta->indicador} - {$seguida->clasificacion->nombreIndicador}",
            implode("\n", array_map(static fn (ProyectoDeMeta $proyecto): string => "{$proyecto->bpin} - {$proyecto->nombre}", $seguida->proyectos)) ?: 'Sin recursos',
        ];
    }

    /**
     * @return list<array{label: string, width: float, align: string}>
     */
    private static function columnasDeValores(): array
    {
        return [
            ...array_map(static fn (string $titulo): array => ['label' => $titulo, 'width' => 23.0, 'align' => 'R'], [...array_keys(self::VALORES), 'Por comprometer']),
            ...array_map(static fn (string $titulo): array => ['label' => $titulo, 'width' => 14.0, 'align' => 'R'], ['% Comp.', '% Oblig.', '% Pag.']),
        ];
    }

    /**
     * Los de columnasDeValores().
     *
     * @param  array<string, float>  $valores
     * @return list<string>
     */
    private static function valores(array $valores): array
    {
        return [
            ...array_map(static fn (string $campo): string => number_format($valores[$campo], 2), array_values(self::VALORES)),
            number_format(RecursoDeMeta::porComprometer($valores), 2),
            ...array_map(static fn (string $campo): string => self::porcentaje(RecursoDeMeta::delPresupuesto($valores, $campo)), ['rp', 'cxp', 'egreso']),
        ];
    }

    private static function porcentaje(?float $fraccion): string
    {
        return $fraccion === null ? '—' : number_format($fraccion * 100, 2).' %';
    }
}
