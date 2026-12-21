<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * El Excel general o detallado de la ejecución por dependencia, con las
 * columnas y el orden de ejecucion-gastos-ptto-excel-general.php y
 * -detallado.php: el total general (gastos, funcionamiento, inversión) y,
 * por cada sección y cada dependencia, sus tres totales y sus filas. El
 * general lleva los valores del periodo; el detallado, el periodo anterior,
 * el del rango y el total de cada columna. Los rubros en alerta van en
 * amarillo, como en la legacy.
 *
 * Diferencias deliberadas: el encabezado es el de los listados nuevos
 * (entidad, NIT, título, filtros en una línea) y los porcentajes son
 * porcentajes de Excel.
 */
final readonly class EjecucionDependenciaSpreadsheet
{
    public const string GENERAL = 'general';

    public const string DETALLADO = 'detallado';

    private const string ALERTA = 'F8BA00';

    public function __construct(
        private Issuer $issuer,
        private EjecucionDependencia $ejecucion,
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
        $totales = function (array $totales) use (&$filas): void {
            foreach (['gastos' => 'Total gastos', 'funcionamiento' => 'Total gastos funcionamiento', 'inversion' => 'Total gastos inversión'] as $clave => $nombre) {
                $filas[] = ListingSpreadsheet::row($this->celdas('', $nombre, '', $totales[$clave]), ListingSpreadsheet::SUBTOTAL);
            }
        };
        $filas[] = ListingSpreadsheet::row(['Total general'], ListingSpreadsheet::GROUP);
        $totales($this->ejecucion->totales());
        foreach ($this->ejecucion->bases as $base) {
            $filas[] = ListingSpreadsheet::row(["Sección: {$base->codigo} - {$base->nombre}"], ListingSpreadsheet::GROUP);
            $totales($base->totales());
            foreach ($base->dependencias as $dependencia) {
                $filas[] = ListingSpreadsheet::row(["Dependencia: {$dependencia->codigo} - {$dependencia->nombre}"], ListingSpreadsheet::GROUP);
                $totales($dependencia->totales());
                foreach ($dependencia->filas as $fila) {
                    if ($fila->esRubro() && $fila->valores->alerta()) {
                        $alertas[] = count($filas);
                    }
                    $filas[] = ListingSpreadsheet::row(
                        $this->celdas($fila->codigo, $fila->nombre, $fila->rubro->medioPago ?? '', $fila->valores),
                        $fila->esRubro() ? '' : ListingSpreadsheet::BOLD,
                        [1 => $fila->profundidad],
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
            EjecucionDependencia::TITULO.($this->tipo === self::DETALLADO ? ' (detallado)' : ''),
            implode(' · ', $descripcion),
            $this->columnas(),
            $filas,
            $this->generatedAt,
            notes: $notas,
            logoPath: $this->logoPath,
            sheetName: 'Ejecución por dependencia',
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
    private function celdas(string $rubro, string $nombre, string $medio, ValoresDependencia $valores): array
    {
        $r = $valores->resumen();
        $porcentaje = static fn (float $valor): float => $valor / 100;
        if ($this->tipo === self::GENERAL) {
            return [
                $rubro, $nombre, $r['inicial'], $r['adicion'], $r['reduccion'], $r['credito'], $r['contracredito'], $r['definitivo'],
                $r['disponibilidad_definitivo'], $r['compromisos_definitivo'], $porcentaje($r['porcentaje_ejecucion']), $r['obligacion'], $r['pagos'],
                $porcentaje($r['porcentaje_pagos']), $r['saldo_por_apropiar'], $r['saldo_por_comprometer'], $r['saldo_por_obligar'], $r['saldo_por_pagar'],
            ];
        }

        return [
            $rubro, $nombre, $medio, $r['inicial'],
            $r['adicion_anterior'], $r['adicion'], $r['reduccion_anterior'], $r['reduccion'], $r['credito_anterior'], $r['credito'], $r['contracredito_anterior'], $r['contracredito'],
            $r['definitivo_total'],
            $r['disponibilidad_anterior'], $r['disponibilidad_liberados_anterior'], $r['disponibilidad'], $r['disponibilidad_liberados'], $r['disponibilidad_total'], $r['disponibilidad_liberados_total'],
            $r['disponibilidad_definitivo_total'], $porcentaje($r['porcentaje_apropiado_total']), $r['saldo_por_apropiar_total'],
            $r['compromisos_anterior'], $r['compromisos_liberados_anterior'], $r['compromisos'], $r['compromisos_liberados'], $r['compromisos_total'], $r['compromisos_liberados_total'],
            $r['compromisos_definitivo_total'], $porcentaje($r['porcentaje_ejecucion_total']), $r['saldo_por_comprometer_total'],
            $r['obligacion_anterior'], $r['obligacion'], $r['obligacion_total'], $r['saldo_por_obligar_total'],
            $r['pagos_anterior'], $r['pagos'], $r['pagos_total'], $r['saldo_por_pagar_total'],
        ];
    }

    /**
     * @return list<array{title: string, width: float|int, type: string}>
     */
    private function columnas(): array
    {
        $texto = static fn (string $titulo, int $ancho, string $tipo = ListingSpreadsheet::TEXT): array => ['title' => $titulo, 'width' => $ancho, 'type' => $tipo];
        $valor = static fn (string $titulo): array => ['title' => $titulo, 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT];
        $porcentaje = static fn (string $titulo): array => ['title' => $titulo, 'width' => 11, 'type' => ListingSpreadsheet::PERCENT];
        $rubro = [$texto('Rubro', 38, ListingSpreadsheet::CODE), $texto('Descripción', 70)];
        if ($this->tipo === self::GENERAL) {
            return [
                ...$rubro, $valor('Inicial'), $valor('Adición'), $valor('Reducción'), $valor('Crédito'), $valor('Contracrédito'), $valor('Definitivo'),
                $valor('Disponibilidad'), $valor('Compromisos'), $porcentaje('% Compromisos'), $valor('Obligaciones'), $valor('Pagos'), $porcentaje('% Pagos'),
                $valor('Saldo por disponer'), $valor('Saldo por comprometer'), $valor('Compromisos por ejecutar'), $valor('Cuentas por pagar'),
            ];
        }

        return [
            ...$rubro, $texto('Situación', 9, ListingSpreadsheet::CODE), $valor('Inicial'),
            $valor('Adición anterior'), $valor('Adición actual'), $valor('Reducción anterior'), $valor('Reducción actual'),
            $valor('Crédito anterior'), $valor('Crédito actual'), $valor('Contracrédito anterior'), $valor('Contracrédito actual'), $valor('Definitivo'),
            $valor('Disponibilidad anterior'), $valor('Disponibilidad liberada anterior'), $valor('Disponibilidad actual'), $valor('Disponibilidad liberada actual'),
            $valor('Disponibilidad total'), $valor('Disponibilidad liberada total'), $valor('Disponibilidad definitiva'), $porcentaje('% disponibilidad'), $valor('Saldo por disponer'),
            $valor('Compromisos anterior'), $valor('Compromisos liberados anterior'), $valor('Compromisos actual'), $valor('Compromisos liberados actual'),
            $valor('Compromisos total'), $valor('Compromisos liberados total'), $valor('Compromisos definitiva'), $porcentaje('% compromisos'), $valor('Saldo por comprometer'),
            $valor('Obligaciones anteriores'), $valor('Obligaciones actuales'), $valor('Obligaciones totales'), $valor('Compromisos por ejecutar'),
            $valor('Pagos anteriores'), $valor('Pagos actuales'), $valor('Pagos totales'), $valor('Cuentas por pagar'),
        ];
    }
}
