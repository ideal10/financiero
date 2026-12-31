<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe\Lector;

use Illuminate\Database\Connection;
use Modules\Tesoreria\DeclaracionRetenciones\DocumentoOrigen;
use Modules\Tesoreria\Informe\ColumnaInforme;
use Modules\Tesoreria\Informe\ConsultaInforme;
use Modules\Tesoreria\Informe\FuentesInforme;
use Modules\Tesoreria\Informe\LectorInforme;
use Modules\Tesoreria\Informe\TablaInforme;
use Modules\Tesoreria\ReciboCaja\ContribuyenteRecibo;
use Modules\Tesoreria\ReciboCaja\CuentaRecaudo;
use Modules\Tesoreria\ReciboCaja\PagoRecibo;

/**
 * Todo lo que entró por Tesorería, una fila por documento, y lo que sumó cada
 * concepto de ingreso.
 *
 * Un recaudo por clasificar cuenta el día en que entró. Identificarlo después
 * solo cambia su contabilidad, así que no se suma otra vez.
 *
 * Un recibo que entró en varias cuentas bancarias sale en una fila por cuenta, con
 * lo que entró en cada una.
 *
 * Al filtrar por un concepto, el valor es lo de ese concepto y no lo de todo el
 * documento.
 */
final readonly class RecaudosReader implements LectorInforme
{
    public const array TYPES = [
        'predial' => 'Recibo de caja: predial',
        'ica' => 'Recibo de caja: industria y comercio',
        'otros' => 'Recibo de caja: otros tributos',
        'internos' => 'Ingresos internos',
        'transferencia' => 'Transferencia',
        'sgr' => 'Transferencia SGR',
        'por-clasificar' => 'Por clasificar',
    ];

    /** `tesoreciboscaja.tipo` de cada clase de recibo. */
    private const array RECEIPT_KINDS = ['1' => 'predial', '2' => 'ica', '3' => 'otros'];

    /** De dónde sale el nombre de los conceptos: clase => [tabla, código]. */
    private const array CONCEPT_TABLES = ['P' => ['tesoingresos_predial', 'codigo'], 'A' => ['tesoingresos_ica', 'codigo'], 'I' => ['tesoingresos', 'codigo'], 'G' => ['tesomediodepago', 'id']];

    /** Un documento sin banco no movió plata: los giros directos del SGP, p. ej. */
    private const string NO_ACCOUNT = 'Sin situación de fondos o sin cuenta';

    public function __construct(private FuentesInforme $sources)
    {
    }

    /**
     * Los conceptos de ingreso, para el filtro: "I-07" => "I-07 - ESTAMPILLA".
     * P son los de predial, A los de industria y comercio, I los demás y G los
     * del SGR.
     *
     * @return array<string, string>
     */
    public static function concepts(Connection $db): array
    {
        $concepts = [];
        foreach (self::CONCEPT_TABLES as $kind => [$table, $code]) {
            foreach ($db->table($table)->orderBy($code)->get([$code, 'nombre']) as $row) {
                $concepts["{$kind}-{$row->$code}"] = FuentesInforme::clean("{$kind}-{$row->$code} - {$row->nombre}");
            }
        }

        return $concepts;
    }

    public function read(ConsultaInforme $request): array
    {
        $names = self::concepts($this->sources->db);
        $lines = [];
        $byAccount = [];
        $byConcept = [];
        foreach ($this->collections($request) as [$source, $rows, $details]) {
            $this->sources->loadNames(array_map(static fn (object $row): string => (string) $row->tercero, $rows));
            foreach ($this->byAccount($source, $rows, $request) as [$row, $share, $isFirst]) {
                $type = $source === DocumentoOrigen::ReciboCaja ? self::RECEIPT_KINDS[$row->tipo] ?? 'otros' : self::typeOf($source);
                $person = [(string) $row->tercero, $this->sources->name((string) $row->tercero)];
                $detail = FuentesInforme::clean($row->concepto);
                // Sin banco es un recaudo por caja, que no tiene cuenta bancaria.
                $account = $this->sources->account($row->recaudado === 'caja' ? 'Caja' : self::NO_ACCOUNT, (string) $row->banco);
                if (in_array($row->estado, ['N', 'R'], true) !== $request->isAnnulled()
                    || ($request->type !== '' && $request->type !== $type)
                    || ($request->thirdParty !== '' && $request->thirdParty !== $person[0])
                    || ($request->account !== '' && $request->account !== $account->account)
                    || ! $request->hasText((int) $row->numero, $detail, ...$person)) {
                    continue;
                }
                $concepts = self::partOf($this->conceptsOf($type, $row, $details[(int) $row->numero] ?? [], $names), $share);
                if ($request->concept !== '') {
                    $concepts = array_intersect_key($concepts, [$request->concept => 0.0]);
                    if ($concepts === []) {
                        continue;
                    }
                }
                $value = round(array_sum($concepts), 2);
                $lines[] = [
                    'cells' => [self::TYPES[$type].($row->estado === 'I' ? ' (identificado)' : ''), (int) $row->numero, (string) $row->fecha, ...$person, $detail, $account->label(), $value],
                    'path' => $source->path((int) $row->numero),
                ];
                $byAccount[] = [$account->account, $account->name, 1, $value];
                foreach ($concepts as $key => $amount) {
                    $byConcept[] = [self::TYPES[$type], $names[$key] ?? $key, $isFirst ? 1 : 0, $amount];
                }
            }
        }
        $amount = ColumnaInforme::amount('Valor', pdf: 24.0);

        return [
            TablaInforme::simple('detalle', 'Detalle', [
                ColumnaInforme::text('Recaudo', 32.0, 34),
                ColumnaInforme::number('Número'),
                ColumnaInforme::date(),
                ColumnaInforme::code('NIT o cédula'),
                ColumnaInforme::text('Contribuyente', 42.0),
                ColumnaInforme::text('Concepto', excel: 55),
                ColumnaInforme::text('Cuenta bancaria', 40.0, 45),
                $amount,
            ], $lines),
            TablaInforme::resumen('bancos', 'Por cuenta bancaria', [ColumnaInforme::code('Cuenta bancaria', 40.0, 24), ColumnaInforme::text('Banco', excel: 60), ColumnaInforme::number('Recaudos', 24.0), $amount], $byAccount),
            TablaInforme::resumen('conceptos', 'Por concepto de ingreso', [ColumnaInforme::text('Recaudo', 60.0, 38), ColumnaInforme::text('Concepto de ingreso', excel: 70), ColumnaInforme::number('Recaudos', 24.0), $amount], $byConcept),
        ];
    }

    /**
     * Los documentos del rango de cada clase y las líneas de cada uno.
     *
     * @return iterable<array{DocumentoOrigen, list<object>, array<int, list<object>>}>
     */
    private function collections(ConsultaInforme $request): iterable
    {
        $sources = [
            [DocumentoOrigen::ReciboCaja, 'r.id_recibos AS numero, r.tipo, r.descripcion AS concepto, r.recaudado, r.cuentabanco AS banco, r.valor, r.ajuste_tipo, r.ajuste_valor, r.ajuste_ingreso, '.ContribuyenteRecibo::SQL.' AS tercero', 'tesoreciboscaja', 'id_recibos', '1 = 1', '1 = 1'],
            // Los ingresos internos no guardan el tercero: es el de su liquidación.
            [DocumentoOrigen::RecaudoInterno, "r.id_recibos AS numero, r.concepto, r.recaudado, r.cuentabanco AS banco, r.valor, (SELECT l.tercero FROM tesosinrecaudos l WHERE l.id_recaudo = r.id_recaudo AND l.tipo_mov = '101' LIMIT 1) AS tercero", 'tesosinreciboscaja', 'id_recibos', '1 = 1', '1 = 1'],
            [DocumentoOrigen::RecaudoTransferencia, "r.id_recaudo AS numero, r.concepto, 'banco' AS recaudado, r.ncuentaban AS banco, r.valortotal AS valor, r.tercero", 'tesorecaudotransferencia', 'id_recaudo', "r.tipo_mov = '101'", '1 = 1'],
            [DocumentoOrigen::RecaudoSgr, "r.id_recaudo AS numero, r.concepto, 'banco' AS recaudado, r.ncuentaban AS banco, r.valortotal AS valor, r.tercero", 'tesorecaudotransferenciasgr', 'id_recaudo', "r.tipo_mov = '101'", "d.tipo_mov = '101'"],
            [DocumentoOrigen::RecaudoPorClasificar, "r.id_recaudo AS numero, r.concepto, 'banco' AS recaudado, r.ncuentaban AS banco, r.valortotal AS valor, r.tercero", 'tesosinidentificar', 'id_recaudo', "r.tipo_mov <> '401'", "d.tipo_mov <> '401'"],
        ];
        foreach ($sources as [$source, $columns, $table, $key, $isDocument, $isLine]) {
            $isWanted = $request->type === '' || ($source === DocumentoOrigen::ReciboCaja ? in_array($request->type, self::RECEIPT_KINDS, true) : $request->type === self::typeOf($source));
            if (! $isWanted) {
                continue;
            }
            $dates = [$request->from, $request->until];
            $details = [];
            foreach ($this->sources->select("SELECT r.{$key} AS numero, d.ingreso, d.valor FROM {$table} r INNER JOIN {$table}_det d ON d.{$key} = r.{$key} WHERE {$isDocument} AND {$isLine} AND r.fecha BETWEEN ? AND ? ORDER BY d.id_det", $dates) as $line) {
                $details[(int) $line->numero][] = $line;
            }
            yield [$source, $this->sources->select("SELECT {$columns}, r.fecha, r.estado FROM {$table} r WHERE {$isDocument} AND r.fecha BETWEEN ? AND ? ORDER BY r.fecha, r.{$key}", $dates), $details];
        }
    }

    /**
     * Cuánto fue de cada concepto. Suma siempre lo del documento: lo que las
     * líneas no expliquen sale como diferencia.
     *
     * El menor valor pagado de un recibo resta, y el mayor que quedó como saldo a
     * favor sale con su nombre; el que fue un ingreso ya es una de sus líneas.
     *
     * @param  list<object>  $details
     * @param  array<string, string>  $names
     * @return array<string, float>
     */
    private function conceptsOf(string $type, object $row, array $details, array $names): array
    {
        $received = round((float) $row->valor, 2);
        $adjustment = match ($row->ajuste_tipo ?? '') {
            PagoRecibo::SHORT => ['Menor valor pagado' => -round((float) $row->ajuste_valor, 2)],
            PagoRecibo::EXCESS => $row->ajuste_ingreso === '' ? ['Saldo a favor del contribuyente' => round((float) $row->ajuste_valor, 2)] : [],
            default => [],
        };
        $value = round($received - array_sum($adjustment), 2);
        $sum = static fn (array $rows): float => array_sum(array_map(static fn (object $row): float => (float) $row->valor, $rows));
        // Los recibos de predial se guardan con la última línea repetida.
        if ($type === 'predial' && $sum($details) - $value > 1) {
            array_pop($details);
        }
        $concepts = [];
        foreach ($details as $detail) {
            $key = self::conceptKey($type, (string) $detail->ingreso, $names);
            $concepts[$key] = round(($concepts[$key] ?? 0.0) + (float) $detail->valor, 2);
        }
        $difference = round($value - array_sum($concepts), 2);

        return ($difference === 0.0 ? $concepts : $concepts + ['Sin concepto o diferencia con el documento' => $difference]) + $adjustment;
    }

    /**
     * Cada documento, una vez por cuenta bancaria en que entró.
     *
     * @param  list<object>  $rows
     * @return iterable<array{object, array{0: float, 1: float}|null, bool}>  el documento, [lo de cuentas anteriores, lo de esta] si son varias, y si es su primera fila
     */
    private function byAccount(DocumentoOrigen $source, array $rows, ConsultaInforme $request): iterable
    {
        $accounts = [];
        if ($source === DocumentoOrigen::ReciboCaja) {
            foreach ($this->sources->select('SELECT c.id_recibo, c.cuenta, c.valor FROM '.CuentaRecaudo::TABLE.' c INNER JOIN tesoreciboscaja r ON r.id_recibos = c.id_recibo WHERE r.fecha BETWEEN ? AND ? ORDER BY c.id_recibo, c.orden', [$request->from, $request->until]) as $account) {
                $accounts[(int) $account->id_recibo][] = $account;
            }
        }
        foreach ($rows as $row) {
            $before = 0.0;
            foreach ($accounts[(int) $row->numero] ?? [] as $index => $account) {
                $part = clone $row;
                $part->banco = $account->cuenta;
                yield [$part, [$before, (float) $account->valor], $index === 0];
                $before = round($before + (float) $account->valor, 2);
            }
            if ($before === 0.0) {
                yield [$row, null, true];
            }
        }
    }

    /**
     * La parte de cada concepto que entró en una cuenta, en proporción. Suman lo
     * que entró en ella: el concepto más grande se lleva los centavos del redondeo.
     *
     * @param  array<string, float>  $concepts
     * @param  array{0: float, 1: float}|null  $share  ver byAccount(); null si es todo
     * @return array<string, float>
     */
    private static function partOf(array $concepts, ?array $share): array
    {
        $total = array_sum($concepts);
        if ($share === null || $total <= 0) {
            return $concepts;
        }
        [$before, $value] = $share;
        $parts = array_map(static fn (float $amount): float => round(round($amount * ($before + $value) / $total, 2) - round($amount * $before / $total, 2), 2), $concepts);
        $largest = (string) array_search(max($parts), $parts, true);
        $parts[$largest] = round($parts[$largest] + $value - array_sum($parts), 2);

        return $parts;
    }

    /**
     * Un recibo de predial o de industria y comercio también trae cobros que son
     * conceptos generales, como el paz y salvo.
     *
     * @param  array<string, string>  $names
     */
    private static function conceptKey(string $type, string $code, array $names): string
    {
        $kind = match ($type) {
            'predial' => 'P',
            'ica' => 'A',
            'sgr' => 'G',
            default => 'I',
        };
        $own = $kind === 'P' || $kind === 'A' ? "{$kind}-".str_pad($code, 2, '0', STR_PAD_LEFT) : "{$kind}-{$code}";

        return isset($names[$own]) ? $own : "I-{$code}";
    }

    private static function typeOf(DocumentoOrigen $source): string
    {
        return match ($source) {
            DocumentoOrigen::RecaudoInterno => 'internos',
            DocumentoOrigen::RecaudoTransferencia => 'transferencia',
            DocumentoOrigen::RecaudoSgr => 'sgr',
            default => 'por-clasificar',
        };
    }
}
