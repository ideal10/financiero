<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastos;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * El PDF de una ejecución presupuestal de gastos (la general o la de
 * inversión), en hojas horizontales: las filas de la pantalla (los mayores en
 * negrilla; fuente con su nombre, dependencia, vigencia del gasto y medio de
 * pago en una columna), los totales parciales como subtotales y el total general al
 * final. La legacy no tenía PDF.
 */
final readonly class EjecucionGastosPdf
{
    /** Los nombres de proyecto pasan de 300 caracteres: en el PDF se recortan (el Excel los lleva enteros). */
    private const int LARGO_NOMBRE = 90;

    /** El nombre de la fuente va debajo de su código, recortado a unas tres líneas de su columna. */
    private const int LARGO_FUENTE = 70;

    /**
     * @param  array<string, string>  $nombres  ver ReporteEjecucion::descripcionFiltros()
     */
    public function __construct(
        private Issuer $issuer,
        private ReporteEjecucion $ejecucion,
        private array $nombres = [],
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $money = static fn (float $value): string => number_format($value, 2);
        $valores = static fn (ValoresEjecucion $valores): array => array_map($money, [
            $valores->inicial, $valores->adicion, $valores->reduccion, $valores->credito, $valores->contracredito, $valores->definitivo(),
            $valores->cdp, $valores->rp, $valores->cxp, $valores->egreso, $valores->saldo(),
        ]);
        $filas = array_map(fn (FilaEjecucion $fila): array => [
            'cells' => [
                $fila->codigo,
                mb_strimwidth($fila->nombre, 0, self::LARGO_NOMBRE, '…'),
                $fila->esRubro() ? self::celdaFuente($fila) : '',
                ...$valores($fila->valores),
            ],
            'kind' => $fila->esRubro() ? '' : 'bold',
        ], $this->ejecucion->filas());
        $totales = $this->ejecucion->totales();
        foreach (array_slice($totales, 1) as $total) {
            $filas[] = ['cells' => ['', $total['nombre'], '', ...$valores($total['valores'])], 'kind' => 'subtotal'];
        }
        $amount = ['width' => 16.5, 'align' => 'R'];

        return new ListingPdf(
            $this->issuer,
            $this->ejecucion->titulo(),
            [
                'Fechas' => $this->ejecucion->rango(),
                'Filtros' => $this->ejecucion->descripcionFiltros($this->nombres),
                'Secciones sin leer' => $this->ejecucion->basesSinLeer() === [] ? 'Ninguna' : implode(', ', $this->ejecucion->basesSinLeer()),
            ],
            [
                ['label' => 'Rubro', 'width' => 22.0],
                ['label' => 'Nombre'],
                ['label' => 'Fuente · dep. · vig. · medio', 'width' => 26.0],
                ['label' => 'Inicial'] + $amount,
                ['label' => 'Adición'] + $amount,
                ['label' => 'Reducción'] + $amount,
                ['label' => 'Crédito'] + $amount,
                ['label' => 'Contracréd.'] + $amount,
                ['label' => 'Definitivo'] + $amount,
                ['label' => 'Disponib.'] + $amount,
                ['label' => 'Compromisos'] + $amount,
                ['label' => 'Obligaciones'] + $amount,
                ['label' => 'Pagos'] + $amount,
                ['label' => 'Saldo'] + $amount,
            ],
            $filas,
            ['label' => $totales[0]['nombre'], 'values' => $valores($totales[0]['valores'])],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
            fontSize: 4.6,
        );
    }

    /**
     * La celda de la fuente de un rubro: el código, el nombre (si se conoce)
     * y la dependencia, la vigencia del gasto y el medio de pago. Una fila
     * cortada en un nivel de inversión no tiene fuente: queda vacía.
     */
    public static function celdaFuente(FilaEjecucion $fila): string
    {
        if ($fila->fuente === '' && $fila->seccion === '') {
            return '';
        }

        return implode("\n", array_filter([
            $fila->fuente,
            mb_strimwidth($fila->nombreFuente, 0, self::LARGO_FUENTE, '…'),
            implode(' · ', [$fila->seccion, $fila->vigenciaGasto, $fila->medioPago]),
        ], fn (string $linea): bool => $linea !== ''));
    }
}
