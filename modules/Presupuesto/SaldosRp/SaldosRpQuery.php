<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SaldosRp;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\ConsolidadoRp\ConsolidadoRpQuery;
use Modules\Presupuesto\ConsolidadoRp\FiltrosConsolidadoRp;
use Modules\Presupuesto\ConsolidadoRp\LineaRubro;
use Modules\Presupuesto\ConsolidadoRp\RepartoRubros;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;

/**
 * Lee el saldo por ejecutar de los RP: lo que valen hoy menos lo obligado.
 * Reemplaza presupuesto_ccpet/contrato/ccp-saldosrp.php y
 * ccp-buscarSaldosRpExcel.php.
 *
 * Los valores son los del reporte de compromisos (ConsolidadoRpQuery), pero sin
 * fecha de corte: las fechas eligen los RP, y sus reversiones y órdenes cuentan
 * aunque sean posteriores.
 *
 * Como la legacy (cada punto con su prueba):
 * - los RP anulados (estado N) no salen; los reversados sí, en cero;
 * - el contrato se busca por una parte de su número y, sin fechas, en todos
 *   los años;
 * - los RP van del último al primero;
 * - en el acumulado sale también el RP sin rubros, en cero;
 * - el RP de una nómina pagada está obligado aunque la aprobación apunte a otro
 *   RP (pasa cuando el primero se anuló y se hizo de nuevo).
 *
 * Diferencias deliberadas (ver docs/es/presupuesto/saldos-rp.md):
 * - el rubro se escribe según la configuración de rubros, como en los demás
 *   reportes; la legacy ponía todas las partes en inversión y solo la cuenta
 *   en lo demás;
 * - el acumulado resta las reversiones: la legacy leía una columna que no
 *   existía y mostraba el RP bruto;
 * - las líneas de un RP con el mismo rubro son una fila: la legacy restaba a
 *   cada una todas las órdenes y reversiones de ese rubro;
 * - lo obligado sigue las reglas del reporte de compromisos: sin órdenes
 *   anuladas, con lo de otro rubro repartido en el RP y con el RP de una nómina
 *   aprobada obligado entero.
 */
final readonly class SaldosRpQuery
{
    private const string SIEMPRE = '9999-12-31';

    public function __construct(private Connection $db)
    {
    }

    public function reporte(FiltrosSaldosRp $filtros): SaldosRp
    {
        $rps = $this->encabezados($filtros);
        if ($rps === []) {
            return new SaldosRp($filtros, []);
        }
        // Desde el 1 de enero del primer año pedido: una orden puede tener una fecha anterior a la de su RP.
        $primera = min(array_map(static fn (object $rp): string => (string) $rp->fecha, $rps));
        $lineas = [];
        foreach ((new ConsolidadoRpQuery($this->db))->valores(new FiltrosConsolidadoRp(substr($primera, 0, 4).'-01-01', self::SIEMPRE)) as $llave => $valor) {
            $documento = RepartoRubros::documento($llave);
            if (isset($rps[$documento])) {
                $lineas[$documento][] = $valor;
            }
        }
        foreach (array_intersect_key($lineas, $this->nominasPagadas()) as $documento => $valores) {
            if (array_filter(array_column($valores, 'obligacion')) === []) {
                $lineas[$documento] = array_map(static fn (array $valor): array => ['obligacion' => $valor['compromiso']] + $valor, $valores);
            }
        }

        $filas = $filtros->acumulado ? self::porRp($rps, $lineas) : $this->porRubro($rps, $lineas);
        if ($filtros->conSaldo) {
            $filas = array_values(array_filter($filas, static fn (FilaSaldoRp $fila): bool => $fila->saldo() > 0));
        }

        return new SaldosRp($filtros, $filas);
    }

    /**
     * @param  array<string, object>  $rps
     * @param  array<string, list<array{linea: object, compromiso: float, obligacion: float, pago: float}>>  $lineas
     * @return list<FilaSaldoRp>
     */
    private static function porRp(array $rps, array $lineas): array
    {
        $filas = [];
        foreach ($rps as $documento => $rp) {
            $filas[] = self::fila(
                $rp,
                round(array_sum(array_column($lineas[$documento] ?? [], 'compromiso')), 2) + 0.0,
                round(array_sum(array_column($lineas[$documento] ?? [], 'obligacion')), 2) + 0.0,
            );
        }

        return $filas;
    }

    /**
     * @param  array<string, object>  $rps
     * @param  array<string, list<array{linea: object, compromiso: float, obligacion: float, pago: float}>>  $lineas
     * @return list<FilaSaldoRp>
     */
    private function porRubro(array $rps, array $lineas): array
    {
        $cuentas = $this->nombres('cuentasccpet', 'codigo', 'nombre', 'version');
        $fuentes = array_filter($this->nombres('ccpet_fuentes', 'id_fuente', 'fuente_financiacion')) + $this->nombres('ccpet_fuentes_cuipo', 'codigo_fuente', 'nombre');
        $catalogo = new CatalogoRubros($this->db);
        $filas = [];
        foreach ($rps as $documento => $rp) {
            foreach ($lineas[$documento] ?? [] as ['linea' => $linea, 'compromiso' => $valor, 'obligacion' => $obligado]) {
                $texto = static fn (string $columna): string => trim((string) $linea->{$columna});
                $cuenta = $texto('cuenta');
                $fuente = $texto('fuente');
                $filas[] = self::fila($rp, $valor, $obligado, new RubroRp(
                    $catalogo->describir(LineaRubro::rubro($linea))->nombre('rubro'),
                    $cuenta,
                    $cuentas[$cuenta] ?? '',
                    $fuente,
                    $fuentes[$fuente] ?? '',
                    $texto('cpc'),
                    $texto('medio_pago'),
                    $texto('vigencia_gasto'),
                    $texto('bpim'),
                    $texto('indicador'),
                    $texto('dependencia'),
                ));
            }
        }

        return $filas;
    }

    private static function fila(object $rp, float $valor, float $obligado, ?RubroRp $rubro = null): FilaSaldoRp
    {
        return new FilaSaldoRp(
            trim((string) $rp->contrato),
            (string) $rp->consvigencia,
            (string) $rp->vigencia,
            (string) $rp->idcdp,
            trim((string) $rp->detalle),
            (string) $rp->fecha,
            trim((string) $rp->tercero),
            implode(' ', array_filter([$rp->nombre1, $rp->nombre2, $rp->apellido1, $rp->apellido2, $rp->razonsocial])),
            $valor,
            $obligado,
            $rubro,
        );
    }

    /**
     * Los RP pedidos con su tercero, por "vigencia|número", del último al
     * primero.
     *
     * @return array<string, object>
     */
    private function encabezados(FiltrosSaldosRp $filtros): array
    {
        $query = $this->db->table('ccpetrp as cab')->leftJoin('terceros as t', 't.cedulanit', '=', 'cab.tercero')
            ->where('cab.tipo_mov', '201')->where('cab.estado', '!=', 'N')
            ->when($filtros->fechaInicial !== '', fn (Builder $query) => $query->whereBetween('cab.fecha', [$filtros->fechaInicial, $filtros->fechaFinal]))
            ->when($filtros->contrato !== '', fn (Builder $query) => $query->where('cab.contrato', 'like', '%'.addcslashes($filtros->contrato, '\\%_').'%'))
            ->orderByDesc('cab.vigencia')->orderByDesc('cab.consvigencia');
        $rps = [];
        foreach ($query->get(['cab.vigencia', 'cab.consvigencia', 'cab.idcdp', 'cab.fecha', 'cab.tercero', 'cab.contrato', 'cab.detalle', 't.nombre1', 't.nombre2', 't.apellido1', 't.apellido2', 't.razonsocial']) as $rp) {
            $rps[$rp->vigencia.'|'.$rp->consvigencia] ??= $rp;
        }

        return $rps;
    }

    /**
     * Los RP de nóminas pagadas según nómina (`hum_nom_cdp_rp`), por
     * "vigencia|número".
     *
     * @return array<string, true>
     */
    private function nominasPagadas(): array
    {
        $rps = [];
        $query = $this->db->table('hum_nom_cdp_rp as nom')->whereExists(fn (Builder $pago) => $pago->from('humnom_presupuestal as ppto')
            ->whereColumn('ppto.id_nom', 'nom.nomina')->where('ppto.estado', 'P'));
        foreach ($query->get(['nom.vigencia', 'nom.rp']) as $nomina) {
            $rps[$nomina->vigencia.'|'.$nomina->rp] = true;
        }

        return $rps;
    }

    /**
     * Un catálogo como código => nombre; con `$orden`, gana la última fila.
     *
     * @return array<string, string>
     */
    private function nombres(string $tabla, string $codigo, string $nombre, ?string $orden = null): array
    {
        return array_map(strval(...), $this->db->table($tabla)->when($orden !== null, fn (Builder $query) => $query->orderBy((string) $orden))->pluck($nombre, $codigo)->all());
    }
}
