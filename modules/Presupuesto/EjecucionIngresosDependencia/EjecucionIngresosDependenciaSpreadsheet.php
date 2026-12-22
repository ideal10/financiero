<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresosDependencia;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * El Excel general o detallado de la ejecución de ingresos por dependencia,
 * con las columnas y el orden de ejecucion-ingresos-ptto-excel-general.php y
 * -detallado.php. El detallado separa adiciones, reducciones y recaudo del
 * periodo anterior y del rango; el definitivo, el saldo y el porcentaje son
 * los del rango, como en la legacy.
 *
 * Diferencias deliberadas: el encabezado es el de los listados nuevos, los
 * porcentajes son porcentajes de Excel y la fila del total general del
 * detallado ya no lleva cruzadas las columnas "anterior" y "actual", ni un
 * saldo y un porcentaje distintos a los de su definitivo.
 */
final readonly class EjecucionIngresosDependenciaSpreadsheet
{
    public const string GENERAL = 'general';

    public const string DETALLADO = 'detallado';

    private const string ALERTA = 'F8BA00';

    public function __construct(
        private Issuer $issuer,
        private EjecucionIngresosDependencia $ejecucion,
        private string $tipo,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
        if ($tipo !== self::GENERAL && $tipo !== self::DETALLADO) {
            throw new InvalidArgumentException("Tipo de Excel desconocido: {$tipo}");
        }
    }

    public function build(): Spreadsheet
    {
        $filas = [];
        $alertas = [];
        $total = fn (ValoresPeriodo $valores): array => ListingSpreadsheet::row($this->celdas('', 'Total ingresos', '', $valores), ListingSpreadsheet::SUBTOTAL);
        $filas[] = ListingSpreadsheet::row(['Total general'], ListingSpreadsheet::GROUP);
        $filas[] = $total($this->ejecucion->total());
        foreach ($this->ejecucion->bases as $base) {
            $filas[] = ListingSpreadsheet::row(["Sección: {$base->codigo} - {$base->nombre}"], ListingSpreadsheet::GROUP);
            $filas[] = $total($base->total());
            foreach ($base->dependencias as $dependencia) {
                $filas[] = ListingSpreadsheet::row(["Dependencia: {$dependencia->codigo} - {$dependencia->nombre}"], ListingSpreadsheet::GROUP);
                $filas[] = $total($dependencia->total());
                foreach ($dependencia->filas as $fila) {
                    if ($fila->esRubro() && $fila->valores->alerta()) {
                        $alertas[] = count($filas);
                    }
                    $filas[] = ListingSpreadsheet::row(
                        $this->celdas($fila->codigo, $fila->nombre, $fila->esRubro() ? trim($fila->fuente.' - '.$fila->nombreFuente, ' -') : '', $fila->valores),
                        $fila->esRubro() ? '' : ListingSpreadsheet::BOLD,
                        [1 => $fila->profundidad()],
                    );
                }
            }
        }
        $descripcion = [];
        foreach ($this->ejecucion->descripcionFiltros() as $nombre => $valor) {
            $descripcion[] = "{$nombre}: {$valor}";
        }
        $notas = $this->ejecucion->sinLeer === [] ? [] : ['No se pudo leer la sección presupuestal '.implode(', ', $this->ejecucion->sinLeer).': su ejecución no está incluida.'];

        $spreadsheet = (new ListingSpreadsheet(
            $this->issuer,
            EjecucionIngresosDependencia::TITULO.($this->tipo === self::DETALLADO ? ' (detallado)' : ''),
            implode(' · ', $descripcion),
            $this->columnas(),
            $filas,
            $this->generatedAt,
            notes: $notas,
            logoPath: $this->logoPath,
            sheetName: 'Ingresos por dependencia',
            subject: 'Presupuesto',
        ))->build();

        $hoja = $spreadsheet->getActiveSheet();
        $ultima = $hoja->getHighestColumn();
        foreach ($alertas as $indice) {
            $fila = ListingSpreadsheet::HEADER_ROW + 1 + $indice;
            $hoja->getStyle("A{$fila}:{$ultima}{$fila}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::ALERTA);
        }

        return $spreadsheet;
    }

    /**
     * @return list<string|float>
     */
    private function celdas(string $rubro, string $nombre, string $fuente, ValoresPeriodo $valores): array
    {
        $p = $valores->pantalla();
        $antes = $valores->anterior;
        $movimientos = $this->tipo === self::GENERAL
            ? [$p['adicion'], $p['reduccion'], $p['definitivo'], $p['recaudo']]
            : [round($antes->adicion, 2), $p['adicion'], round($antes->reduccion, 2), $p['reduccion'], $p['definitivo'], round($antes->recaudo, 2), $p['recaudo']];

        return [$rubro, $nombre, $fuente, $p['inicial'], ...$movimientos, $p['saldo'], $p['porcentaje'] / 100];
    }

    /**
     * @return list<array{title: string, width: float|int, type: string}>
     */
    private function columnas(): array
    {
        $valor = static fn (string $titulo): array => ['title' => $titulo, 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT];
        $movimientos = $this->tipo === self::GENERAL
            ? ['Adición', 'Reducción', 'Definitivo', 'Recaudo']
            : ['Adición anterior', 'Adición actual', 'Reducción anterior', 'Reducción actual', 'Definitivo', 'Recaudo anterior', 'Recaudo actual'];

        return [
            ['title' => 'Rubro', 'width' => 38, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Descripción', 'width' => 70, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Fuente', 'width' => 45, 'type' => ListingSpreadsheet::TEXT],
            $valor('Inicial'),
            ...array_map($valor, $movimientos),
            $valor('Saldo por recaudar'),
            ['title' => 'En ejecución %', 'width' => 13, 'type' => ListingSpreadsheet::PERCENT],
        ];
    }
}
