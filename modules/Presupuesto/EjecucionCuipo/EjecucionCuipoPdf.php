<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionCuipo;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;

/**
 * El PDF de la ejecución CUIPO de inversión, en hojas horizontales: las filas
 * de la pantalla (los proyectos y los mayores en negrilla, los CPC en gris)
 * y el total. La legacy no tenía PDF.
 */
final readonly class EjecucionCuipoPdf
{
    /** El nombre se recorta para que una fila no pase de unas tres líneas. */
    private const int LARGO_NOMBRE = 110;

    private const int LARGO_FUENTE = 70;

    /**
     * @param  array<string, string>  $nombres  ver EjecucionCuipo::descripcionFiltros()
     */
    public function __construct(
        private Issuer $issuer,
        private EjecucionCuipo $ejecucion,
        private array $nombres = [],
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $money = static fn (?float $valor): string => $valor === null ? '' : number_format($valor, 2);
        $filas = array_map(static fn (FilaCuipo $fila): array => [
            'cells' => [$fila->codigo(), self::celdaNombre($fila), self::celdaFuente($fila), ...array_map($money, array_values($fila->columnas()))],
            'kind' => match (true) {
                $fila->tipo === FilaCuipo::CPC => 'muted',
                $fila->tipo === FilaCuipo::MAYOR || $fila->profundidad === 0 => 'bold',
                default => '',
            },
        ], $this->ejecucion->filas);
        $amount = ['width' => 16.5, 'align' => 'R'];

        return new ListingPdf(
            $this->issuer,
            EjecucionCuipo::TITULO,
            [
                'Fechas' => $this->ejecucion->rango(),
                'Filtros' => $this->ejecucion->descripcionFiltros($this->nombres),
                'Secciones sin leer' => $this->ejecucion->sinLeer === [] ? 'Ninguna' : implode(', ', $this->ejecucion->sinLeer),
            ],
            [
                ['label' => 'Proyecto / Cuenta', 'width' => 24.0],
                ['label' => 'Nombre'],
                ['label' => 'Fuente · dep. · vig. · medio', 'width' => 26.0],
                ...array_map(static fn (string $titulo): array => ['label' => $titulo] + $amount, ['Inicial', 'Adición', 'Reducción', 'Crédito', 'Contracréd.', 'Definitivo', 'Disponib.', 'Compromisos', 'Obligaciones', 'Pagos', 'Saldo']),
            ],
            $filas,
            ['label' => 'Total inversión', 'values' => array_map($money, self::total($this->ejecucion->total))],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
            fontSize: 4.6,
        );
    }

    /**
     * El nombre de la fila; el CPC debajo cuando la fila tiene uno solo.
     */
    public static function celdaNombre(FilaCuipo $fila): string
    {
        $nombre = mb_strimwidth($fila->nombre(), 0, self::LARGO_NOMBRE, '…');
        if ($fila->tipo === FilaCuipo::CPC || $fila->cpc === '') {
            return $nombre;
        }

        return $nombre."\n".mb_strimwidth('CPC '.trim($fila->cpc.' - '.$fila->nombreCpc, ' -'), 0, self::LARGO_FUENTE, '…');
    }

    /**
     * La fuente con su nombre, la dependencia, la vigencia del gasto y el
     * medio; solo en las filas de proyecto, porque las de debajo son las mismas.
     */
    public static function celdaFuente(FilaCuipo $fila): string
    {
        if ($fila->tipo !== FilaCuipo::PROYECTO) {
            return '';
        }

        return implode("\n", array_filter([
            $fila->fuente,
            mb_strimwidth($fila->nombreFuente, 0, self::LARGO_FUENTE, '…'),
            implode(' · ', array_filter([$fila->seccion, $fila->vigenciaGasto, $fila->medioPago], static fn (string $parte): bool => $parte !== '')),
        ], static fn (string $linea): bool => $linea !== ''));
    }

    /**
     * El total con las columnas de FilaCuipo::COLUMNAS.
     *
     * @return list<float>
     */
    public static function total(ValoresEjecucion $total): array
    {
        $valores = $total->completos();

        return array_map(static fn (string $columna): float => $valores[$columna], FilaCuipo::COLUMNAS);
    }
}
