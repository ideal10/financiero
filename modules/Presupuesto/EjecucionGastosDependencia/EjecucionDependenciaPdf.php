<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * El PDF de la ejecución por dependencia, en hojas horizontales, con el
 * orden del Excel general: el total general y, por cada sección y cada
 * dependencia, sus tres totales y sus filas (los mayores en negrilla). La
 * legacy no tenía PDF.
 */
final readonly class EjecucionDependenciaPdf
{
    /** Los nombres de proyecto pasan de 300 caracteres: en el PDF se recortan (el Excel los lleva enteros). */
    private const int LARGO_NOMBRE = 90;

    public function __construct(
        private Issuer $issuer,
        private EjecucionDependencia $ejecucion,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $filas = [];
        $totales = function (array $totales) use (&$filas): void {
            foreach (['gastos' => 'Total gastos', 'funcionamiento' => 'Total gastos funcionamiento', 'inversion' => 'Total gastos inversión'] as $clave => $nombre) {
                $filas[] = ['cells' => ['', $nombre, ...self::valores($totales[$clave])], 'kind' => 'subtotal'];
            }
        };
        $totales($this->ejecucion->totales());
        foreach ($this->ejecucion->bases as $base) {
            $filas[] = ['cells' => ["Sección: {$base->codigo} - {$base->nombre}"], 'kind' => 'group'];
            $totales($base->totales());
            foreach ($base->dependencias as $dependencia) {
                $filas[] = ['cells' => ["Dependencia: {$dependencia->codigo} - {$dependencia->nombre}"], 'kind' => 'group'];
                $totales($dependencia->totales());
                foreach ($dependencia->filas as $fila) {
                    $filas[] = [
                        'cells' => [$fila->codigo, mb_strimwidth($fila->nombre, 0, self::LARGO_NOMBRE, '…'), ...self::valores($fila->valores)],
                        'kind' => $fila->esRubro() ? '' : 'bold',
                    ];
                }
            }
        }
        $descripcion = $this->ejecucion->descripcionFiltros();
        $fecha = $descripcion['Fecha'];
        unset($descripcion['Fecha']);
        $filtros = [];
        foreach ($descripcion as $nombre => $valor) {
            $filtros[] = "{$nombre}: {$valor}";
        }
        $amount = ['width' => 15.5, 'align' => 'R'];

        return new ListingPdf(
            $this->issuer,
            EjecucionDependencia::TITULO,
            [
                'Fechas' => $fecha,
                'Filtros' => implode(' · ', $filtros),
                'Secciones sin leer' => $this->ejecucion->sinLeer === [] ? 'Ninguna' : implode(', ', $this->ejecucion->sinLeer),
            ],
            [
                ['label' => 'Rubro', 'width' => 30.0],
                ['label' => 'Nombre'],
                ['label' => 'Inicial'] + $amount,
                ['label' => 'Adición'] + $amount,
                ['label' => 'Reducción'] + $amount,
                ['label' => 'Crédito'] + $amount,
                ['label' => 'Contracréd.'] + $amount,
                ['label' => 'Definitivo'] + $amount,
                ['label' => 'Disponib.'] + $amount,
                ['label' => 'Compromisos'] + $amount,
                ['label' => '% Comp.', 'width' => 9.0, 'align' => 'R'],
                ['label' => 'Obligaciones'] + $amount,
                ['label' => 'Pagos'] + $amount,
                ['label' => 'Saldo por compr.'] + $amount,
                ['label' => 'Cuentas por pagar'] + $amount,
            ],
            $filas,
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
            fontSize: 4.6,
        );
    }

    /**
     * @return list<string>
     */
    private static function valores(ValoresDependencia $valores): array
    {
        $r = $valores->resumen();
        $money = static fn (float $valor): string => number_format($valor, 2);

        return [
            ...array_map($money, [$r['inicial'], $r['adicion'], $r['reduccion'], $r['credito'], $r['contracredito'], $r['definitivo'], $r['disponibilidad_definitivo'], $r['compromisos_definitivo']]),
            number_format($r['porcentaje_ejecucion'], 0).' %',
            ...array_map($money, [$r['obligacion'], $r['pagos'], $r['saldo_por_comprometer'], $r['saldo_por_pagar']]),
        ];
    }
}
