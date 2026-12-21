<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresos;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * El PDF de la ejecución presupuestal de ingresos, en hojas horizontales: las
 * filas de la pantalla (los mayores en negrilla; fuente con su nombre,
 * dependencia, vigencia del gasto y medio de pago en una columna; el
 * desglose por CPC en gris, solo con el recaudo) y el total de ingresos al
 * final. La legacy no tenía PDF.
 */
final readonly class EjecucionIngresosPdf
{
    /** El nombre de la fuente va debajo de su código, recortado a unas tres líneas de su columna. */
    private const int LARGO_FUENTE = 70;

    /**
     * @param  array<string, string>  $nombres  ver EjecucionIngresos::descripcionFiltros()
     */
    public function __construct(
        private Issuer $issuer,
        private EjecucionIngresos $ejecucion,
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
        $valores = static fn (ValoresIngresos $valores): array => [
            ...array_map($money, [$valores->inicial, $valores->adicion, $valores->reduccion, $valores->definitivo(), $valores->recaudo, $valores->saldo()]),
            number_format($valores->porcentaje(), 2).' %',
        ];
        $filas = array_map(function (FilaIngresos $fila) use ($valores, $money): array {
            if ($fila->esCpc()) {
                return [
                    'cells' => [$fila->codigo, 'CPC '.$fila->cpc.($fila->nombreCpc !== '' ? ' - '.$fila->nombreCpc : ''), self::celdaFuente($fila), '', '', '', '', $money($fila->valores->recaudo), '', ''],
                    'kind' => 'muted',
                ];
            }

            return [
                'cells' => [$fila->codigo, self::nombre($fila), $fila->esMayor() ? '' : self::celdaFuente($fila), ...$valores($fila->valores)],
                'kind' => $fila->esMayor() ? 'bold' : '',
            ];
        }, $this->ejecucion->filas);
        $amount = ['width' => 19.0, 'align' => 'R'];

        return new ListingPdf(
            $this->issuer,
            EjecucionIngresos::TITULO,
            [
                'Fechas' => $this->ejecucion->rango(),
                'Filtros' => $this->ejecucion->descripcionFiltros($this->nombres),
                'Secciones sin leer' => $this->ejecucion->sinLeer === [] ? 'Ninguna' : implode(', ', $this->ejecucion->sinLeer),
            ],
            [
                ['label' => 'Rubro', 'width' => 24.0],
                ['label' => 'Nombre'],
                ['label' => 'Fuente · dep. · vig. · medio', 'width' => 30.0],
                ['label' => 'Inicial'] + $amount,
                ['label' => 'Adición'] + $amount,
                ['label' => 'Reducción'] + $amount,
                ['label' => 'Definitivo'] + $amount,
                ['label' => 'Recaudos'] + $amount,
                ['label' => 'Saldo por recaudar'] + $amount,
                ['label' => 'Ejecución', 'width' => 13.0, 'align' => 'R'],
            ],
            $filas,
            ['label' => 'Total ingresos', 'values' => $valores($this->ejecucion->total)],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
            fontSize: 5.2,
        );
    }

    /**
     * La celda de la fuente de un rubro: el código, el nombre (si se conoce)
     * y la dependencia, la vigencia del gasto y el medio de pago.
     */
    public static function celdaFuente(FilaIngresos $fila): string
    {
        return implode("\n", array_filter([
            $fila->fuente,
            mb_strimwidth($fila->nombreFuente, 0, self::LARGO_FUENTE, '…'),
            implode(' · ', array_filter([$fila->seccion, $fila->vigenciaGasto, $fila->medioPago], fn (string $parte): bool => $parte !== '')),
        ], fn (string $linea): bool => $linea !== ''));
    }

    /**
     * El nombre de la cuenta, con el clasificador debajo cuando el rubro tiene uno.
     */
    private static function nombre(FilaIngresos $fila): string
    {
        if ($fila->clasificador === '') {
            return $fila->nombre;
        }

        return $fila->nombre."\nClasificador ".$fila->clasificador.($fila->nombreClasificador !== '' ? ' - '.$fila->nombreClasificador : '');
    }
}
