<?php

declare(strict_types=1);

namespace Modules\Planeacion\InformeSgp;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use Modules\Planeacion\MetasPlan\RecursoDeMeta;
use Modules\Planeacion\Poai\Poai;

/**
 * El PDF del informe, con lo que se ve en la pantalla. No lleva firmas: no está
 * en el catálogo de Firmas pdf.
 */
final readonly class InformeSgpPdf
{
    public function __construct(
        private Issuer $issuer,
        private InformeSgp $informe,
        private bool $porFuente,
        private string $logoPath = '',
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        return new ListingPdf(
            $this->issuer,
            'Informe del SGP',
            ['Vigencia' => $this->informe->search->vigencia] + ($this->porFuente
                ? ['Fuentes' => (string) count($this->informe->fuentes())]
                : ['Proyectos' => (string) count($this->informe->proyectos()), 'Recursos' => (string) count($this->informe->lineas())]),
            $this->porFuente ? $this->columnasDeFuentes() : $this->columnasDeMetas(),
            $this->porFuente ? $this->fuentes() : $this->metas(),
            ['label' => 'Total', 'values' => $this->porFuente
                ? array_map(self::dinero(...), array_values(FuenteSgp::sumar($this->informe->fuentes())))
                : self::valores(LineaSgp::sumar($this->informe->lineas()))],
            [['label' => 'Filtros', 'value' => $this->informe->descripcion($this->porFuente)]],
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
            ['label' => 'Programado', 'width' => 20.0, 'align' => 'R'],
            ['label' => 'Cumplimiento', 'width' => 22.0, 'align' => 'R'],
            ['label' => 'Fuente', 'width' => 44.0],
            ...array_map(static fn (string $titulo): array => ['label' => $titulo, 'width' => 22.0, 'align' => 'R'], ['Banco', 'Presupuesto', 'Comprometido', 'Obligado', 'Pagado']),
            ['label' => 'Ejecución', 'width' => 15.0, 'align' => 'R'],
        ];
    }

    /**
     * @return list<list<string>|array{cells: list<string>, kind: string}>
     */
    private function metas(): array
    {
        $filas = [];
        foreach ($this->informe->proyectos() as $lineas) {
            $datos = $lineas[0];
            $filas[] = ['cells' => ["{$datos->bpin} - {$datos->proyecto}\n".implode('   ·   ', array_filter([
                $datos->responsable,
                $datos->linea() === '' ? '' : 'Línea: '.$datos->linea(),
                "Sector: {$datos->sector} - {$datos->nombreSector}",
                "Programa: {$datos->programa} - {$datos->nombrePrograma}",
            ]))], 'kind' => 'group'];
            foreach ($lineas as $linea) {
                $filas[] = [
                    ($linea->meta === '' ? 'No está en el banco de proyectos' : trim("{$linea->meta} - {$linea->nombreMeta}", ' -'))."\n{$linea->indicador} - {$linea->nombreIndicador}",
                    trim(Poai::cantidad($linea->programado).' '.$linea->unidad),
                    self::porcentaje($linea->avance()),
                    "{$linea->fuente} - {$linea->nombreFuente} ({$linea->medioPago})",
                    ...self::valores($linea->valores),
                ];
            }
            $filas[] = ['cells' => ['Subtotal del proyecto', '', '', '', ...self::valores(LineaSgp::sumar($lineas))], 'kind' => 'subtotal'];
        }

        return $filas;
    }

    /**
     * @return list<array{label: string, width?: float, align?: string}>
     */
    private function columnasDeFuentes(): array
    {
        return [
            ['label' => 'Fuente'],
            ...array_map(static fn (string $titulo): array => ['label' => $titulo, 'width' => 25.0, 'align' => 'R'], ['Ingresos presupuestados', 'Recaudado', 'Inversión', 'Funcionamiento', 'Comprometido', 'Obligado', 'Pagado', 'Sin comprometer']),
        ];
    }

    /**
     * @return list<list<string>|array{cells: list<string>, kind: string}>
     */
    private function fuentes(): array
    {
        $filas = [];
        foreach ($this->informe->porParticipacion() as $participacion => $fuentes) {
            $nombre = ParticipacionSgp::from($participacion)->nombre();
            $filas[] = ['cells' => [$nombre], 'kind' => 'group'];
            foreach ($fuentes as $fuente) {
                $filas[] = ["{$fuente->codigo} - {$fuente->nombre}", ...array_map(self::dinero(...), array_values($fuente->valores()))];
            }
            $filas[] = ['cells' => ["Subtotal {$nombre}", ...array_map(self::dinero(...), array_values(FuenteSgp::sumar($fuentes)))], 'kind' => 'subtotal'];
        }

        return $filas;
    }

    /**
     * Los de la tabla por meta: los valores y lo ejecutado.
     *
     * @param  array<string, float>  $valores
     * @return list<string>
     */
    private static function valores(array $valores): array
    {
        return [...array_map(static fn (string $campo): string => self::dinero($valores[$campo]), ['banco', 'definitivo', 'rp', 'cxp', 'egreso']), self::porcentaje(RecursoDeMeta::ejecucion($valores))];
    }

    private static function dinero(float $valor): string
    {
        return number_format($valor, 2);
    }

    private static function porcentaje(?float $fraccion): string
    {
        return $fraccion === null ? '—' : number_format($fraccion * 100, 2).' %';
    }
}
