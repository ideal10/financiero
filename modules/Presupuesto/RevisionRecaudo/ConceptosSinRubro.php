<?php

declare(strict_types=1);

namespace Modules\Presupuesto\RevisionRecaudo;

use Illuminate\Database\Connection;
use Modules\Tesoreria\NotaBancaria\NotaBancariaCatalog;
use Modules\Tesoreria\RetencionPago\RetencionDefinicionLinea;
use Modules\Tesoreria\RetencionPago\RetencionDefiniciones;

/**
 * Cuánto de cada documento es de conceptos que no tienen rubro de ingresos, y
 * por eso no pasa al presupuesto. Se mira la parametrización de hoy, porque la
 * de cada fecha no se guarda.
 *
 * Es de terceros un ingreso marcado D o N (`tesoingresos.terceros`: departamento
 * o nación) y una retención de terceros, que nunca pasa aunque tenga rubro. Lo
 * demás es un concepto propio al que quizá le falta el rubro.
 */
final class ConceptosSinRubro
{
    public const string RECIBO = 'recibo';

    public const string INTERNOS = 'internos';

    public const string TRANSFERENCIA = 'transferencia';

    public const string NOTA = 'nota';

    public const string EGRESO = 'egreso';

    public const string OBLIGACION = 'obligacion';

    public const string OTROS_EGRESOS = 'otros_egresos';

    /** @var array<string, array{nombre: string, terceros: bool, parte: float}>|null */
    private ?array $ingresos = null;

    /** @var array<string, array{nombre: string, terceros: bool, parte: float}>|null */
    private ?array $retenciones = null;

    /** @var array<string, array{nombre: string, terceros: bool, parte: float}> por "año|código" */
    private array $bancarios = [];

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @param  string  $clase  una de las constantes
     * @param  list<string>  $numeros  los documentos
     * @return array<string, array{terceros: float, propios: float, conceptos: list<string>}> por número; sin los que no tienen
     */
    public function de(string $clase, array $numeros): array
    {
        $resultado = [];
        foreach (array_chunk($numeros, 1000) as $lote) {
            foreach ($clase === self::RECIBO ? $this->saldosAFavor($lote) : [] as $saldo) {
                $resultado[(string) $saldo->numero] = ['terceros' => (float) $saldo->valor, 'propios' => 0.0, 'conceptos' => ['Saldo a favor del contribuyente']];
            }
            foreach ($this->lineas($clase, $lote) as $linea) {
                $concepto = $this->concepto($clase, (string) $linea->concepto, (string) ($linea->vigencia ?? ''));
                if ($concepto === null || $concepto['parte'] <= 0) {
                    continue;
                }
                $numero = (string) $linea->numero;
                $resultado[$numero] ??= ['terceros' => 0.0, 'propios' => 0.0, 'conceptos' => []];
                $resultado[$numero][$concepto['terceros'] ? 'terceros' : 'propios'] += (float) $linea->valor * $concepto['parte'];
                if (! in_array($concepto['nombre'], $resultado[$numero]['conceptos'], true)) {
                    $resultado[$numero]['conceptos'][] = $concepto['nombre'];
                }
            }
        }

        return $resultado;
    }

    /**
     * El mayor valor de un recibo que quedó a favor del contribuyente: es un
     * pasivo y no pasa al presupuesto.
     *
     * @param  list<string>  $numeros
     * @return list<object> con numero y valor
     */
    private function saldosAFavor(array $numeros): array
    {
        $marcas = implode(', ', array_fill(0, count($numeros), '?'));

        return $this->db->select("SELECT id_recibos AS numero, ajuste_valor AS valor FROM tesoreciboscaja WHERE ajuste_tipo = 'mayor' AND ajuste_ingreso = '' AND id_recibos IN ({$marcas})", $numeros);
    }

    /**
     * Los conceptos de cada documento, tengan rubro o no. Los de un recibo con
     * menor valor pagado, en la proporción en que se recibió.
     *
     * @param  list<string>  $numeros
     * @return iterable<object> con numero, concepto y valor
     */
    private function lineas(string $clase, array $numeros): iterable
    {
        $marcas = implode(', ', array_fill(0, count($numeros), '?'));
        $leer = fn (string $sql): array => $this->db->select(str_replace(':numeros', $marcas, $sql), $numeros);

        return match ($clase) {
            // Predial (1) e industria y comercio (2) tienen sus propios conceptos, y todos llevan rubro.
            self::RECIBO => $leer("SELECT D.id_recibos AS numero, D.ingreso AS concepto, D.valor * IF(C.ajuste_tipo = 'menor', C.valor / (C.valor + C.ajuste_valor), 1) AS valor FROM tesoreciboscaja_det AS D JOIN tesoreciboscaja AS C ON C.id_recibos = D.id_recibos WHERE C.tipo NOT IN ('1', '2') AND D.id_recibos IN (:numeros)"),
            self::INTERNOS => $leer('SELECT id_recibos AS numero, ingreso AS concepto, valor FROM tesosinreciboscaja_det WHERE id_recibos IN (:numeros)'),
            self::TRANSFERENCIA => $leer('SELECT id_recaudo AS numero, ingreso AS concepto, valor FROM tesorecaudotransferencia_det WHERE id_recaudo IN (:numeros)'),
            self::NOTA => $leer("SELECT C.id_comp AS numero, D.gastoban AS concepto, D.valor, C.vigencia FROM tesonotasbancarias_det AS D JOIN tesonotasbancarias_cab AS C ON C.id_comp = D.id_notabancab JOIN tesogastosbancarios AS G ON G.codigo = D.gastoban AND G.tipo = 'I' WHERE C.id_comp IN (:numeros)"),
            self::EGRESO => $this->retencionesEgreso($numeros, $marcas),
            self::OBLIGACION => $leer('SELECT id_orden AS numero, id_retencion AS concepto, valor FROM tesoordenpago_retenciones WHERE id_orden IN (:numeros)'),
            default => $leer('SELECT id_egreso AS numero, id_retencion AS concepto, valor FROM tesopagotercerosvigant_retenciones WHERE id_egreso IN (:numeros)'),
        };
    }

    /**
     * Las retenciones de cada egreso. Los hechos antes de poder pagar una
     * obligación por partes no las tienen aparte: son las de su obligación.
     *
     * @param  list<string>  $numeros
     * @return list<object>
     */
    private function retencionesEgreso(array $numeros, string $marcas): array
    {
        $propias = $this->db->select("SELECT id_egreso AS numero, id_retencion AS concepto, SUM(valor) AS valor FROM tesoegresos_retenciones WHERE id_egreso IN ({$marcas}) GROUP BY id_egreso, id_retencion", $numeros);
        $sinPropias = array_values(array_diff($numeros, array_map(static fn (object $fila): string => (string) $fila->numero, $propias)));
        if ($sinPropias === []) {
            return $propias;
        }
        $marcas = implode(', ', array_fill(0, count($sinPropias), '?'));

        return [...$propias, ...$this->db->select(
            "SELECT E.id_egreso AS numero, R.id_retencion AS concepto, R.valor FROM tesoegresos AS E JOIN tesoordenpago_retenciones AS R ON R.id_orden = E.id_orden WHERE E.tipo_mov = '201' AND E.id_egreso IN ({$marcas})",
            $sinPropias,
        )];
    }

    /**
     * @return array{nombre: string, terceros: bool, parte: float}|null  `parte`: cuánto del concepto no tiene rubro, de 0 a 1
     */
    private function concepto(string $clase, string $codigo, string $vigencia): ?array
    {
        if ($clase === self::NOTA) {
            return $this->ingresoBancario($codigo, $vigencia);
        }
        if (in_array($clase, [self::RECIBO, self::INTERNOS, self::TRANSFERENCIA], true)) {
            return ($this->ingresos ??= $this->leerIngresos())[mb_strtoupper(trim($codigo))] ?? null;
        }

        return ($this->retenciones ??= $this->leerRetenciones())[$codigo] ?? null;
    }

    /**
     * Las líneas activas de la última vigencia de cada ingreso, las que usan los
     * recaudos (IngresoPresupuestoQuery).
     *
     * @return array<string, array{nombre: string, terceros: bool, parte: float}>
     */
    private function leerIngresos(): array
    {
        $lineas = [];
        foreach ($this->db->table('tesoingresos_det')->where('estado', 'S')->get(['codigo', 'vigencia', 'porcentaje', 'cuentapres']) as $linea) {
            $lineas[mb_strtoupper(trim((string) $linea->codigo))][(string) $linea->vigencia][] = $linea;
        }
        $ingresos = [];
        foreach ($this->db->table('tesoingresos')->get(['codigo', 'nombre', 'terceros']) as $ingreso) {
            $codigo = mb_strtoupper(trim((string) $ingreso->codigo));
            $porVigencia = $lineas[$codigo] ?? [];
            krsort($porVigencia, SORT_STRING);
            $total = $sinRubro = 0.0;
            foreach (reset($porVigencia) ?: [] as $linea) {
                $total += (float) $linea->porcentaje;
                $sinRubro += trim((string) $linea->cuentapres) === '' ? (float) $linea->porcentaje : 0.0;
            }
            // Sin líneas o sin porcentajes no se sabe a dónde iba: no se descuenta y sale por revisar.
            $ingresos[$codigo] = self::sinRubro($codigo, (string) $ingreso->nombre, in_array($ingreso->terceros, ['D', 'N'], true), $total > 0 ? $sinRubro / $total : 0.0);
        }

        return $ingresos;
    }

    /**
     * @return array<string, array{nombre: string, terceros: bool, parte: float}> por id
     */
    private function leerRetenciones(): array
    {
        $retenciones = [];
        foreach (RetencionDefiniciones::forConnection($this->db)->all() as $retencion) {
            $tieneRubro = array_any($retencion->lines, static fn (RetencionDefinicionLinea $linea): bool => $linea->account !== '');
            $retenciones[$retencion->id] = self::sinRubro($retencion->code, $retencion->name, $retencion->isForThirdParties(), $retencion->isForThirdParties() || ! $tieneRubro ? 1.0 : 0.0);
        }

        return $retenciones;
    }

    /**
     * El ingreso de una nota toma el rubro que regía en el año de la nota.
     *
     * @return array{nombre: string, terceros: bool, parte: float}
     */
    private function ingresoBancario(string $codigo, string $vigencia): array
    {
        return $this->bancarios[$vigencia.'|'.$codigo] ??= self::sinRubro(
            $codigo,
            (string) $this->db->table('tesogastosbancarios')->where('codigo', $codigo)->value('nombre'),
            false,
            (new NotaBancariaCatalog($this->db))->budgetLine($codigo, $vigencia) === null ? 1.0 : 0.0,
        );
    }

    /** @return array{nombre: string, terceros: bool, parte: float} */
    private static function sinRubro(string $codigo, string $nombre, bool $deTerceros, float $parte): array
    {
        return ['nombre' => trim($codigo.' '.trim($nombre)), 'terceros' => $deTerceros, 'parte' => $parte];
    }
}
