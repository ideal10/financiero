<?php

declare(strict_types=1);

namespace Modules\Planeacion\InformeSgp;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use Modules\Planeacion\MetasPlan\RecursoDeMeta;
use Modules\Planeacion\Poai\Poai;

/**
 * El PDF del reporte, con lo que se ve en la pantalla. No lleva firmas: no está
 * en el catálogo de Firmas pdf.
 */
final readonly class InformeSgpPdf
{
    /** Los títulos de lo que devuelve valores(), sin la ejecución. */
    private const array VALORES = ['Banco', 'Presupuesto', 'Comprometido', 'Obligado', 'Pagado', 'Saldo por comprometer'];

    public function __construct(
        private Issuer $issuer,
        private InformeSgp $informe,
        private ModoSgp $modo,
        private string $logoPath = '',
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $porFuente = $this->modo === ModoSgp::PorFuente;

        return new ListingPdf(
            $this->issuer,
            'Reporte SGP',
            ['Vigencia' => $this->informe->search->vigencia, 'Corte' => $this->informe->corte()] + ($porFuente
                ? ['Fuentes' => (string) count($this->informe->fuentes())]
                : ['Proyectos' => (string) count($this->informe->proyectos())]),
            match ($this->modo) {
                ModoSgp::Resumido => $this->columnasResumidas(),
                ModoSgp::Detallado => $this->columnasDetalladas(),
                ModoSgp::PorFuente => $this->columnasDeFuentes(),
            },
            match ($this->modo) {
                ModoSgp::Resumido => $this->resumidas(),
                ModoSgp::Detallado => array_map(self::detallada(...), $this->informe->lineas()),
                ModoSgp::PorFuente => $this->fuentes(),
            },
            ['label' => 'Total', 'values' => $porFuente
                ? array_map(self::dinero(...), array_values(FuenteSgp::sumar($this->informe->fuentes())))
                : self::valores(LineaSgp::sumar($this->informe->lineas()))],
            [['label' => 'Filtros', 'value' => $this->informe->descripcion($porFuente)]],
            $this->logoPath,
            $this->printedBy,
            $this->ipAddress,
            $this->printedAt,
            match ($this->modo) {
                ModoSgp::Resumido => 6.5,
                ModoSgp::Detallado => 4.5,
                ModoSgp::PorFuente => 6.0,
            },
        );
    }

    /**
     * @return list<array{label: string, width?: float, align?: string}>
     */
    private function columnasResumidas(): array
    {
        return [
            ['label' => 'Meta'],
            ['label' => 'Programado', 'width' => 19.0, 'align' => 'R'],
            ['label' => 'Cumplimiento', 'width' => 21.0, 'align' => 'R'],
            ['label' => 'Fuente', 'width' => 34.0],
            ...array_map(static fn (string $titulo): array => ['label' => $titulo, 'width' => 21.0, 'align' => 'R'], self::VALORES),
            ['label' => 'Ejecución', 'width' => 15.0, 'align' => 'R'],
        ];
    }

    /**
     * @return list<list<string>|array{cells: list<string>, kind: string}>
     */
    private function resumidas(): array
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
                    self::meta($linea)."\n{$linea->indicador} - {$linea->nombreIndicador}",
                    self::programado($linea),
                    self::porcentaje($linea->avance()),
                    self::fuente($linea),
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
    private function columnasDetalladas(): array
    {
        return [
            ['label' => 'Línea estratégica', 'width' => 15.0],
            ['label' => 'Sector', 'width' => 14.0],
            ['label' => 'Programa', 'width' => 16.0],
            ['label' => 'Proyecto'],
            ['label' => 'Meta', 'width' => 18.0],
            ['label' => 'Indicador de producto', 'width' => 16.0],
            ['label' => 'Programado', 'width' => 14.0, 'align' => 'R'],
            ['label' => 'Cumplimiento', 'width' => 15.5, 'align' => 'R'],
            ['label' => 'Responsable', 'width' => 16.0],
            ['label' => 'Fuente', 'width' => 16.0],
            ...array_map(static fn (string $titulo): array => ['label' => $titulo, 'width' => $titulo === 'Comprometido' ? 16.5 : 14.5, 'align' => 'R'], self::VALORES),
            ['label' => 'Ejecución', 'width' => 12.5, 'align' => 'R'],
        ];
    }

    /**
     * @return list<string>
     */
    private static function detallada(LineaSgp $linea): array
    {
        return [
            $linea->linea(),
            "{$linea->sector} - {$linea->nombreSector}",
            "{$linea->programa} - {$linea->nombrePrograma}",
            "{$linea->bpin} - {$linea->proyecto}",
            self::meta($linea),
            "{$linea->indicador} - {$linea->nombreIndicador}",
            self::programado($linea),
            self::porcentaje($linea->avance()),
            $linea->responsable,
            self::fuente($linea),
            ...self::valores($linea->valores),
        ];
    }

    private static function meta(LineaSgp $linea): string
    {
        return $linea->meta === '' ? 'No está en el banco de proyectos' : trim("{$linea->meta} - {$linea->nombreMeta}", ' -');
    }

    private static function programado(LineaSgp $linea): string
    {
        return trim(Poai::cantidad($linea->programado).' '.$linea->unidad);
    }

    private static function fuente(LineaSgp $linea): string
    {
        return "{$linea->fuente} - {$linea->nombreFuente} ({$linea->medioPago})";
    }

    /**
     * @return list<array{label: string, width?: float, align?: string}>
     */
    private function columnasDeFuentes(): array
    {
        return [
            ['label' => 'Fuente'],
            ...array_map(static fn (string $titulo): array => ['label' => $titulo, 'width' => 21.5, 'align' => 'R'], ['Ingresos presupuestados', 'Recaudado', 'Banco', 'Inversión', 'Funcionamiento', 'Comprometido', 'Obligado', 'Pagado', 'Saldo por comprometer', 'Recaudado sin comprometer']),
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
     * Los de VALORES y lo ejecutado.
     *
     * @param  array<string, float>  $valores
     * @return list<string>
     */
    private static function valores(array $valores): array
    {
        return [...array_map(static fn (string $campo): string => self::dinero($valores[$campo]), ['banco', 'definitivo', 'rp', 'cxp', 'egreso']), self::dinero(LineaSgp::saldo($valores)), self::porcentaje(RecursoDeMeta::ejecucion($valores))];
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
