<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use Closure;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\BusquedaRubroQuery;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\FiltrosRubro;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\SeccionRed;

/**
 * El buscador de rubros del CDP (básico y la edición de rubros de Ver): el
 * mismo de las modificaciones presupuestales (BusquedaRubroQuery), en la
 * base propia, con los filtros de dependencia, vigencia del gasto, medio de
 * pago y, en inversión, sector, programa y producto. Cada fila trae los
 * campos de la línea del CDP y el saldo disponible para CDP
 * (SaldoRubroQuery), no el de la modificación.
 *
 * Un rubro de inversión es proyecto, indicador, fuente, dependencia,
 * vigencia del gasto y medio de pago: la cuenta CCPET se escoge aparte,
 * como en la pantalla anterior. Las filas que solo difieren en la meta
 * (entidades que la manejan) son el mismo rubro para el CDP, que no guarda
 * meta: se muestra una sola.
 */
final readonly class BusquedaRubroCdp
{
    /** El tipo de gasto (`ccpettipo_gasto.id`) de cada comienzo de cuenta que busca. */
    private const array CLASE_POR_TIPO = [SaldoRubroFilters::INVESTMENT => BusquedaRubroQuery::INVERSION];

    private Closure $saldo;

    /**
     * @param  (Closure(SaldoRubroFilters): float)|null  $saldo  sin él, SaldoRubroQuery sobre la base
     */
    public function __construct(
        private Connection $db,
        private CatalogoRubros $catalogo,
        private string $vigencia,
        ?Closure $saldo = null,
    ) {
        $this->saldo = $saldo ?? (new SaldoRubroQuery($db))->balance(...);
    }

    /**
     * @return array{filas: list<array<string, mixed>>, total: int, paginas: int}
     */
    public function buscar(string $tipoGasto, string $texto, string $rubro, int $pagina, int $porPagina, FiltrosRubro $filtros): array
    {
        $resultado = $this->query($tipoGasto)->buscar($this->clase($tipoGasto), $texto, $tipoGasto, $rubro, $pagina, $porPagina, $filtros);
        $filas = [];
        foreach ($resultado['filas'] as $fila) {
            $linea = $this->linea($tipoGasto, $fila);
            $filas[$this->llave($linea)] ??= $linea;
        }

        return ['filas' => array_values($filas), 'total' => $resultado['total'], 'paginas' => $resultado['paginas']];
    }

    /**
     * @return array{dependencias: list<array{codigo: string, nombre: string}>, vigencias: list<array{codigo: string, nombre: string}>, sectores: list<array{codigo: string, nombre: string}>, programas: list<array{codigo: string, nombre: string, sector: string}>, productos: list<array{codigo: string, nombre: string, programa: string}>}
     */
    public function opcionesFiltro(string $tipoGasto): array
    {
        return $this->query($tipoGasto)->opcionesFiltro($this->clase($tipoGasto));
    }

    private function clase(string $tipoGasto): string
    {
        return self::CLASE_POR_TIPO[$tipoGasto] ?? BusquedaRubroQuery::GASTO;
    }

    private function query(string $tipoGasto): BusquedaRubroQuery
    {
        $db = $this->db;
        $saldo = fn (LineaModificacion $linea): float => ($this->saldo)($this->filtrosSaldo($tipoGasto, $linea->cuenta, $linea->fuente, $linea->dependencia, $linea->medioPago, $linea->vigenciaGasto, $linea->bpin, $linea->indicador));

        return new BusquedaRubroQuery(new SeccionRed('', '', fn (): Connection => $db), $this->catalogo, $this->vigencia, $saldo);
    }

    private function filtrosSaldo(string $tipoGasto, string $cuenta, string $fuente, string $dependencia, string $medioPago, string $vigenciaGasto, string $bpin, string $indicador): SaldoRubroFilters
    {
        return new SaldoRubroFilters($cuenta, $fuente, $this->vigencia, $tipoGasto, str_pad($dependencia, 2, '0', STR_PAD_LEFT), $medioPago, $vigenciaGasto, $bpin, $indicador);
    }

    /**
     * Una fila del buscador como línea del CDP: los campos que llena y sus nombres.
     *
     * @param  array<string, mixed>  $fila
     * @return array<string, mixed>
     */
    private function linea(string $tipoGasto, array $fila): array
    {
        $inversion = $tipoGasto === SaldoRubroFilters::INVESTMENT;
        $texto = static fn (string $clave): string => (string) ($fila[$clave] ?? '');

        return [
            'rubro' => $texto('rubro'),
            'nombre' => $texto('nombre'),
            'expense_type' => $tipoGasto,
            'budget_section' => str_pad($texto('dependencia'), 2, '0', STR_PAD_LEFT),
            'expense_validity' => $texto('vigencia_gasto'),
            'payment_method' => $texto('medio_pago'),
            'account' => $inversion ? '' : $texto('cuenta'),
            'source' => $texto('fuente'),
            'project' => $inversion ? $texto('bpin') : '',
            'program' => $inversion ? $texto('indicador') : '',
            'nombre_cuenta' => $inversion ? '' : $texto('nombre'),
            'nombre_fuente' => $texto('nombre_fuente'),
            'nombre_proyecto' => $inversion ? $texto('nombre') : '',
            'nombre_indicador' => $texto('nombre_indicador'),
            'nombre_dependencia' => $texto('nombre_dependencia'),
            'nombre_vigencia' => $texto('nombre_vigencia'),
            'saldo' => (float) ($fila['saldo'] ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $linea
     */
    private function llave(array $linea): string
    {
        return implode('|', [$linea['budget_section'], $linea['expense_validity'], $linea['payment_method'], $linea['account'], $linea['source'], $linea['project'], $linea['program']]);
    }
}
