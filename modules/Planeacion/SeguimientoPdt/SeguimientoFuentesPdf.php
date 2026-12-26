<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use Modules\Planeacion\MetasPlan\MetaPlan;
use Modules\Planeacion\MetasPlan\RecursoDeMeta;
use Modules\Planeacion\Poai\Poai;

/**
 * El PDF del seguimiento por fuentes, con lo que se ve en la pantalla. No lleva
 * firmas: no está en el catálogo de Firmas pdf.
 */
final readonly class SeguimientoFuentesPdf
{
    public function __construct(
        private Issuer $issuer,
        private SeguimientoFuentes $fuentes,
        private bool $porMeta,
        private string $logoPath = '',
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $total = $this->fuentes->total();

        return new ListingPdf(
            $this->issuer,
            'Plan de Desarrollo por fuentes',
            ['Vigencia' => $this->fuentes->seguimiento->periodo(), 'Metas' => (string) $total->metas(), 'Ejecución' => self::porcentaje(RecursoDeMeta::ejecucion($total->valores()))],
            $this->porMeta ? self::columnasDeMetas() : self::columnasDeFuentes(),
            $this->porMeta ? $this->metas() : $this->filasDeFuentes(),
            ['label' => 'Total', 'values' => $this->porMeta ? self::valores($total->valores()) : array_slice($this->fila($total), 1)],
            [
                ['label' => 'Plan de desarrollo', 'value' => $this->fuentes->seguimiento->plan['nombre']],
                ['label' => 'Filtros', 'value' => $this->fuentes->descripcion()],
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
    private static function columnasDeFuentes(): array
    {
        return [
            ['label' => 'Fuente'],
            ['label' => 'Metas', 'width' => 13.0, 'align' => 'C'],
            ['label' => 'Proyectos', 'width' => 16.0, 'align' => 'C'],
            ['label' => 'Del total', 'width' => 16.0, 'align' => 'R'],
            ...self::columnasDeValores(),
        ];
    }

    /**
     * @return list<array{label: string, width?: float, align?: string}>
     */
    private static function columnasDeMetas(): array
    {
        return [
            ['label' => 'Proyecto'],
            ['label' => 'Fuente', 'width' => 55.0],
            ['label' => 'Certificada', 'width' => 18.0, 'align' => 'R'],
            ['label' => 'Obligada', 'width' => 17.0, 'align' => 'R'],
            ...self::columnasDeValores(),
        ];
    }

    /**
     * @return list<array{label: string, width: float, align: string}>
     */
    private static function columnasDeValores(): array
    {
        return [
            ...array_map(static fn (string $titulo): array => ['label' => $titulo, 'width' => 23.0, 'align' => 'R'], ['Presupuesto', 'Comprometido', 'Obligado', 'Pagado']),
            ['label' => 'Ejecución', 'width' => 15.0, 'align' => 'R'],
        ];
    }

    /**
     * @return list<list<string>|array{cells: list<string>, kind: string}>
     */
    private function filasDeFuentes(): array
    {
        $filas = [];
        foreach ($this->fuentes->tipos() as ['tipo' => $tipo, 'fuentes' => $fuentes]) {
            array_push($filas, ['cells' => [$tipo->nombre, ...array_slice($this->fila($tipo), 1)], 'kind' => 'subtotal'], ...array_map($this->fila(...), $fuentes));
        }

        return $filas;
    }

    /**
     * @return list<string>
     */
    private function fila(ResumenFuentes $resumen): array
    {
        $valores = $resumen->valores();

        return [
            trim("{$resumen->codigo} - {$resumen->nombre}", ' -'), (string) $resumen->metas(), (string) $resumen->proyectos(),
            self::porcentaje(MetaPlan::fraccion($valores['definitivo'], $this->fuentes->total()->valores()['definitivo'])),
            ...self::valores($valores),
        ];
    }

    /**
     * Cada meta en su renglón, para no repetir su nombre en cada fuente.
     *
     * @return list<list<string>|array{cells: list<string>, kind: string}>
     */
    private function metas(): array
    {
        $filas = [];
        foreach ($this->fuentes->porMeta() as $recursos) {
            $meta = $recursos[0]->meta;
            $filas[] = ['cells' => ["{$meta->meta->codigo} - {$meta->meta->nombre} (programado: ".trim(Poai::cantidad($meta->programado()).' '.$meta->unidad()).', certificado: '.Poai::cantidad($meta->certificado()).')'], 'kind' => 'group'];
            foreach ($recursos as $recurso) {
                $filas[] = [
                    "{$recurso->proyecto->bpin} - {$recurso->proyecto->nombre}",
                    "{$recurso->fuente->codigo} ({$recurso->fuente->medioPago}) - {$recurso->fuente->nombre}",
                    Poai::cantidad($recurso->fuente->cantidad),
                    Poai::cantidad($recurso->fuente->cantidadDe('cxp')),
                    ...self::valores($recurso->fuente->valores),
                ];
            }
        }

        return $filas;
    }

    /**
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
