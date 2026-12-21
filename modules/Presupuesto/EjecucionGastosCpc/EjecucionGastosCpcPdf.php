<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosCpc;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;

/**
 * El PDF de la ejecución de gastos por CPC, en hojas horizontales: las
 * filas de la pantalla (los mayores en negrilla; fuente con su nombre,
 * dependencia, vigencia del gasto y medio en una columna; el desglose por
 * CPC en gris, solo con la ejecución) y el total de los rubros al final. La
 * legacy no tenía PDF.
 */
final readonly class EjecucionGastosCpcPdf
{
    /** El nombre se recorta para que una fila no pase de unas tres líneas. */
    private const int LARGO_NOMBRE = 110;

    /** El nombre de la fuente va debajo de su código, recortado a unas tres líneas de su columna. */
    private const int LARGO_FUENTE = 70;

    /**
     * @param  array<string, string>  $nombres  ver EjecucionGastosCpc::descripcionFiltros()
     */
    public function __construct(
        private Issuer $issuer,
        private EjecucionGastosCpc $ejecucion,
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
        $filas = array_map(function (FilaGastosCpc $fila) use ($valores, $money): array {
            if ($fila->esCpc()) {
                $nombre = 'CPC '.$fila->cpc.($fila->nombreCpc !== '' ? ' - '.$fila->nombreCpc : '');

                return [
                    'cells' => [$fila->codigo, mb_strimwidth($nombre, 0, self::LARGO_NOMBRE, '…'), self::celdaFuente($fila), '', '', '', '', '', '',
                        ...array_map($money, [$fila->valores->cdp, $fila->valores->rp, $fila->valores->cxp, $fila->valores->egreso]), ''],
                    'kind' => 'muted',
                ];
            }

            return [
                'cells' => [$fila->codigo, mb_strimwidth($fila->nombre, 0, self::LARGO_NOMBRE, '…'), $fila->esMayor() ? '' : self::celdaFuente($fila), ...$valores($fila->valores)],
                'kind' => $fila->esMayor() ? 'bold' : '',
            ];
        }, $this->ejecucion->filas);
        $amount = ['width' => 16.5, 'align' => 'R'];

        return new ListingPdf(
            $this->issuer,
            EjecucionGastosCpc::TITULO,
            [
                'Fechas' => $this->ejecucion->rango(),
                'Filtros' => $this->ejecucion->descripcionFiltros($this->nombres),
                'Secciones sin leer' => $this->ejecucion->sinLeer === [] ? 'Ninguna' : implode(', ', $this->ejecucion->sinLeer),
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
            ['label' => 'Total gastos', 'values' => $valores($this->ejecucion->total)],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
            fontSize: 4.6,
        );
    }

    /**
     * La celda de la fuente de un rubro: el código, el nombre (si se conoce)
     * y la dependencia, la vigencia del gasto y el medio de pago.
     */
    public static function celdaFuente(FilaGastosCpc $fila): string
    {
        return implode("\n", array_filter([
            $fila->fuente,
            mb_strimwidth($fila->nombreFuente, 0, self::LARGO_FUENTE, '…'),
            implode(' · ', array_filter([$fila->seccion, $fila->vigenciaGasto, $fila->medioPago], fn (string $parte): bool => $parte !== '')),
        ], fn (string $linea): bool => $linea !== ''));
    }
}
