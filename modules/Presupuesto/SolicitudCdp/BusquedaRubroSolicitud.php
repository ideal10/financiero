<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

use Closure;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\BusquedaRubroQuery;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\FiltrosRubro;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\SeccionRed;

/**
 * El buscador de rubros de la solicitud de CDP: el mismo de las
 * modificaciones presupuestales y del CDP básico (BusquedaRubroQuery), en
 * la base propia. Cada fila trae los campos de LineaSolicitud y el saldo
 * que valida la solicitud (SaldoSolicitudQuery: también resta las
 * solicitudes pendientes), no el de la modificación ni el del CDP.
 *
 * Los rubros de funcionamiento, deuda y gastos de operación se pueden
 * limitar al tipo de gasto de la solicitud (cuenta de nivel 3, 2.1.2). Las
 * filas de inversión que solo difieren en la meta se muestran aparte: la
 * solicitud guarda la meta y su saldo depende de ella.
 */
final readonly class BusquedaRubroSolicitud
{
    /** El tipo de gasto de BusquedaRubroQuery::PREFIJOS_GASTO de cada tipo de presupuesto. */
    private const array TIPO_GASTO = [
        SolicitudCdpCatalog::OPERATING => '1',
        SolicitudCdpCatalog::DEBT => '2',
        SolicitudCdpCatalog::OPERATION_EXPENSES => '4',
    ];

    private Closure $saldo;

    /**
     * @param  int|null  $solicitud  la solicitud que se edita, cuyos rubros no restan del saldo
     * @param  (Closure(LineaSolicitud): float)|null  $saldo  sin él, SaldoSolicitudQuery sobre la base
     */
    public function __construct(
        private Connection $db,
        private CatalogoRubros $catalogo,
        private string $vigencia,
        ?int $solicitud = null,
        ?Closure $saldo = null,
    ) {
        $this->saldo = $saldo ?? fn (LineaSolicitud $linea): float => (new SaldoSolicitudQuery($db))->balance($linea, $vigencia, $solicitud);
    }

    /**
     * @param  string  $tipoPresupuesto  SolicitudCdpCatalog::OPERATING, INVESTMENT, DEBT u OPERATION_EXPENSES
     * @param  string  $cuenta  el comienzo de la cuenta (el tipo de gasto, 2.1.2); '' para todas las del tipo de presupuesto
     * @param  string  $rubro  un rubro escrito completo, '' para buscar por texto
     * @return array{filas: list<array<string, mixed>>, total: int, paginas: int}
     */
    public function buscar(string $tipoPresupuesto, string $cuenta, string $texto, string $rubro, int $pagina, int $porPagina, FiltrosRubro $filtros): array
    {
        $inversion = $tipoPresupuesto === SolicitudCdpCatalog::INVESTMENT;
        $resultado = $this->query()->buscar(
            $this->clase($tipoPresupuesto),
            $texto,
            self::TIPO_GASTO[$tipoPresupuesto] ?? '1',
            $rubro,
            $pagina,
            $porPagina,
            $inversion ? $filtros : $filtros->conCuenta($cuenta),
        );
        $proyectos = $inversion ? $this->proyectos(array_column($resultado['filas'], 'bpin')) : [];
        $sectores = $inversion ? $this->sectores() : [];

        return [
            'filas' => array_map(fn (array $fila): array => $this->fila($fila, $inversion, $proyectos, $sectores), $resultado['filas']),
            'total' => $resultado['total'],
            'paginas' => $resultado['paginas'],
        ];
    }

    /**
     * @return array{dependencias: list<array{codigo: string, nombre: string}>, vigencias: list<array{codigo: string, nombre: string}>, sectores: list<array{codigo: string, nombre: string}>, programas: list<array{codigo: string, nombre: string, sector: string}>, productos: list<array{codigo: string, nombre: string, programa: string}>}
     */
    public function opcionesFiltro(string $tipoPresupuesto): array
    {
        return $this->query()->opcionesFiltro($this->clase($tipoPresupuesto));
    }

    private function clase(string $tipoPresupuesto): string
    {
        return $tipoPresupuesto === SolicitudCdpCatalog::INVESTMENT ? BusquedaRubroQuery::INVERSION : BusquedaRubroQuery::GASTO;
    }

    private function query(): BusquedaRubroQuery
    {
        $db = $this->db;
        $saldo = fn (LineaModificacion $linea): float => ($this->saldo)(new LineaSolicitud(
            budgetSection: $linea->dependencia,
            paymentMethod: $linea->medioPago,
            expenseValidity: $linea->vigenciaGasto,
            account: $linea->cuenta,
            source: $linea->fuente,
            cpc: '',
            value: 0.0,
            program: $linea->indicador,
            project: $linea->bpin,
            goal: $linea->meta,
        ));

        return new BusquedaRubroQuery(new SeccionRed('', '', fn (): Connection => $db), $this->catalogo, $this->vigencia, $saldo);
    }

    /**
     * Una fila del buscador con los campos de la línea que llena y sus nombres.
     *
     * @param  array<string, mixed>  $fila
     * @param  array<string, int>  $proyectos
     * @param  array<string, string>  $sectores
     * @return array<string, mixed>
     */
    private function fila(array $fila, bool $inversion, array $proyectos, array $sectores): array
    {
        $texto = static fn (string $clave): string => (string) ($fila[$clave] ?? '');
        $sector = $inversion ? substr($texto('indicador'), 0, 2) : '';

        return [
            'rubro' => $texto('rubro'),
            'nombre' => $texto('nombre'),
            'budget_section' => $texto('dependencia'),
            'expense_validity' => $texto('vigencia_gasto'),
            'payment_method' => $texto('medio_pago'),
            'account' => $inversion ? '' : $texto('cuenta'),
            'source' => $texto('fuente'),
            'project' => $inversion ? $texto('bpin') : '',
            'project_id' => $inversion ? ($proyectos[$texto('bpin')] ?? 0) : 0,
            'program' => $inversion ? $texto('indicador') : '',
            'goal' => $inversion ? $texto('meta') : '',
            'sector' => $sector,
            'nombre_sector' => $sectores[$sector] ?? '',
            'nombre_fuente' => $texto('nombre_fuente'),
            'nombre_indicador' => $texto('nombre_indicador'),
            'nombre_dependencia' => $texto('nombre_dependencia'),
            'nombre_vigencia' => $texto('nombre_vigencia'),
            'saldo' => (float) ($fila['saldo'] ?? 0),
        ];
    }

    /**
     * El id que guarda la solicitud de cada proyecto de la vigencia.
     *
     * @param  list<string>  $codigos
     * @return array<string, int>
     */
    private function proyectos(array $codigos): array
    {
        $ids = [];
        $filas = $this->db->table('ccpproyectospresupuesto')
            ->select('codigo', 'id')
            ->whereIn('codigo', array_values(array_unique($codigos)))
            ->where('vigencia', $this->vigencia)
            ->where('estado', 'S')
            ->orderBy('id')
            ->get();
        foreach ($filas as $fila) {
            $ids[(string) $fila->codigo] = (int) $fila->id;
        }

        return $ids;
    }

    /**
     * @return array<string, string>
     */
    private function sectores(): array
    {
        $sectores = [];
        foreach ($this->db->table('ccpetsectores')->select('codigo', 'nombre')->get() as $fila) {
            $sectores[(string) $fila->codigo] ??= (string) $fila->nombre;
        }

        return $sectores;
    }
}
