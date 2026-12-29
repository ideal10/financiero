<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Formato;

use Illuminate\Database\Connection;
use Modules\Tesoreria\Egreso\PagosSql;

/**
 * The lines a format takes from the Treasury documents of one year: the
 * "Generar" button of teso-exogena{1001,10012276,1009,2276}.php.
 *
 * Kept legacy quirks (docs/es/contabilidad/exogena-tesoreria-formatos.md):
 * - 1001 never brings the payments of earlier years (tesopagotercerosvigant):
 *   the legacy query had a syntax error;
 * - 1001 repeats a withholding once per row of tesoretenciones_det with
 *   destination N;
 * - 1009 takes annulled payment orders (only reversed ones are left out), and
 *   leaves out an order with any egress in the year, annulled or not;
 * - 1001-2276 proposes no concept, and saves no withholding;
 * - 2276 takes the third party and the withholding of the whole egress on each
 *   of its payroll types;
 * - the CSV columns are shifted, as the legacy file was.
 *
 * Deliberate difference: the legacy payroll queries left the order of lines of
 * the same egress (1001-2276) or third party (2276) to the database, and it
 * changed from one connection to another; here it is fixed.
 */
final readonly class GeneradorExogena
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return list<FilaExogena> without names (see NombresTerceros)
     */
    public function rows(FormatoExogena $format, string $vigencia): array
    {
        return match ($format) {
            FormatoExogena::F1001 => $this->rows1001($vigencia),
            FormatoExogena::F1001Y2276 => $this->rows1001Y2276($vigencia),
            FormatoExogena::F1009 => $this->rows1009($vigencia),
            FormatoExogena::F2276 => $this->rows2276($vigencia),
        };
    }

    /**
     * Payment orders or egresses, as tesoparametros.conta_pago says.
     *
     * @return list<FilaExogena>
     */
    private function rows1001(string $vigencia): array
    {
        $option = $this->db->selectOne('SELECT conta_pago FROM tesoparametros');
        $isByOrder = ($option->conta_pago ?? '') == '1';
        $documents = $isByOrder
            ? $this->db->select("SELECT * FROM tesoordenpago WHERE id_orden > -1 AND YEAR(fecha) = ? AND estado != 'R' AND estado != 'N' ORDER BY id_orden DESC", [$vigencia])
            : $this->db->select("SELECT * FROM tesoegresos WHERE id_egreso > -1 AND YEAR(fecha) = ? AND estado = 'S' ORDER BY id_egreso DESC", [$vigencia]);

        return array_map(function (object $row) use ($isByOrder): FilaExogena {
            $order = (int) $row->id_orden;
            $retefte = $this->withholding($order, false);
            $reteiva = $this->withholding($order, true);
            if ($isByOrder) {
                return new FilaExogena(
                    concepto: '',
                    egreso: $order,
                    orden: $order,
                    fecha: (string) $row->fecha,
                    tercero: (string) $row->tercero,
                    detalle: 'EGRESOS '.$row->conceptorden,
                    valor: (float) $row->valorpagar,
                    retefte: $retefte,
                    reteiva: $reteiva,
                    fuente: 'EG',
                    egresoMostrado: 0,
                    descripcionMostrada: 'CXP '.$row->conceptorden,
                    estadoMostrado: (string) $row->estado,
                    csv: ['0', (string) $order, (string) $row->tercero, '', (string) $row->vigencia, self::text($row->valorpagar), number_format((float) $row->cc, 2, '.', ''), (string) $retefte, (string) $reteiva, number_format((float) $row->conceptorden, 2, '.', ''), strtoupper('EGRESO '.self::text($row->valorrp)), strtoupper((string) $row->estado)],
                );
            }

            return new FilaExogena(
                concepto: '',
                egreso: (int) $row->id_egreso,
                orden: $order,
                fecha: (string) $row->fecha,
                tercero: (string) $row->tercero,
                detalle: 'EGRESOS '.$row->concepto,
                valor: (float) $row->valortotal,
                retefte: $retefte,
                reteiva: $reteiva,
                fuente: 'EG',
                estadoMostrado: (string) $row->estado,
                csv: [(string) (int) $row->id_egreso, (string) $order, (string) $row->tercero, '', (string) $row->fecha, (string) $row->cheque, number_format((float) $row->valortotal, 2, '.', ''), (string) $retefte, (string) $reteiva, number_format((float) $row->valorpago, 2, '.', ''), strtoupper('EGRESO '.$row->concepto), strtoupper((string) $row->estado)],
            );
        }, $documents);
    }

    /** The order's withholdings that stay with the entity; $isVat picks the VAT ones. */
    private function withholding(int $order, bool $isVat): float
    {
        $row = $this->db->selectOne(
            'SELECT SUM(valor) AS total FROM tesoordenpago_retenciones, tesoretenciones, tesoretenciones_det WHERE tesoretenciones_det.destino = \'N\' AND '
            .($isVat ? 'iva = 1' : 'iva <> 1')
            .' AND tesoordenpago_retenciones.id_orden = ? AND tesoordenpago_retenciones.id_retencion = tesoretenciones.id AND tesoretenciones.codigo = tesoretenciones_det.codigo',
            [$order],
        );

        return 0 + (float) ($row->total ?? 0);
    }

    /**
     * Employer and employee social security and parafiscal payroll egresses.
     * A parafiscal line ('F') takes the third party of the year's fiscal
     * parameters instead of the line's.
     *
     * @return list<FilaExogena>
     */
    private function rows1001Y2276(string $vigencia): array
    {
        $lines = $this->db->select(
            "SELECT tesoegresosnomina_det.tipo, tesoegresosnomina_det.ndes, tesoegresosnomina.vigencia, tesoegresosnomina_det.tercero, tesoegresosnomina.id_egreso, tesoegresosnomina.fecha, SUM(tesoegresosnomina_det.valor) AS total, tesoegresosnomina.concepto, tesoegresosnomina.estado FROM tesoegresosnomina, tesoegresosnomina_det WHERE tesoegresosnomina.id_egreso = tesoegresosnomina_det.id_egreso AND tesoegresosnomina.id_egreso > -1 AND YEAR(tesoegresosnomina.fecha) = ? AND tesoegresosnomina.estado = 'S' AND tesoegresosnomina_det.tipo IN ('DS','SR','PR','F','SE','PE','FS') GROUP BY tesoegresosnomina_det.tipo, tesoegresosnomina_det.ndes, tesoegresosnomina.vigencia, tesoegresosnomina_det.tercero, tesoegresosnomina.id_egreso ORDER BY tesoegresosnomina.id_egreso DESC, tesoegresosnomina_det.tipo, tesoegresosnomina_det.ndes, tesoegresosnomina_det.tercero",
            [$vigencia],
        );
        $parameters = $this->db->selectOne('SELECT cajacompensacion, icbf, sena, iti, esap, arp FROM humparametrosliquida');
        $fiscal = [];

        return array_map(function (object $line) use ($parameters, &$fiscal): FilaExogena {
            $tercero = $line->tipo == 'F'
                ? $this->parafiscalParty((string) $line->ndes, (string) $line->vigencia, $parameters, $fiscal)
                : (string) $line->tercero;
            $total = (float) $line->total;

            return new FilaExogena(
                concepto: '',
                egreso: (int) $line->id_egreso,
                orden: (int) $line->ndes,
                fecha: (string) $line->fecha,
                tercero: $tercero,
                detalle: 'EGRESO NOMINA '.$line->concepto,
                valor: $total,
                retefte: 0.0,
                reteiva: 0.0,
                fuente: 'EN',
                estadoMostrado: (string) $line->estado,
                retefteMostrada: $total,
                csv: [(string) $line->tipo, (string) $line->vigencia, '', '', (string) $line->tercero, '', number_format((float) $line->fecha, 2, '.', ''), self::text($line->total), '', number_format((float) $line->concepto, 2, '.', ''), strtoupper('EGRESO NOMINA'.$line->estado), ''],
            );
        }, $lines);
    }

    /**
     * @param  array<string, object|null>  $fiscal  cache by year
     */
    private function parafiscalParty(string $code, string $vigencia, ?object $parameters, array &$fiscal): string
    {
        // Loose comparisons on purpose: the legacy `switch` matched '01' with '1'.
        $column = match (true) {
            $parameters === null => '',
            $code == $parameters->cajacompensacion => 'cajas',
            $code == $parameters->icbf => 'icbf',
            $code == $parameters->sena => 'sena',
            $code == $parameters->iti => 'iti',
            $code == $parameters->esap => 'esap',
            $code == $parameters->arp => 'indiceinca',
            default => '',
        };
        if ($column === '' || $vigencia === '') {
            return '';
        }
        if (! array_key_exists($vigencia, $fiscal)) {
            $fiscal[$vigencia] = $this->db->selectOne('SELECT cajas, icbf, sena, iti, esap, indiceinca FROM admfiscales WHERE vigencia = ?', [$vigencia]);
        }

        return (string) ($fiscal[$vigencia]?->{$column} ?? '');
    }

    /**
     * Accounts payable at the end of the year: the orders without an egress in
     * it, and the ones paid in part, for what was left.
     *
     * @return list<FilaExogena>
     */
    private function rows1009(string $vigencia): array
    {
        $orders = $this->db->select("SELECT * FROM tesoordenpago WHERE id_orden > -1 AND YEAR(fecha) = ? AND estado != 'R' ORDER BY id_orden DESC", [$vigencia]);
        $rows = [];
        foreach ($orders as $order) {
            $id = (int) $order->id_orden;
            $value = $order->valorpagar;
            $egress = $this->db->selectOne('SELECT id_egreso FROM tesoegresos WHERE id_orden = ? AND YEAR(fecha) = ?', [$id, $vigencia]);
            if ($egress !== null) {
                $balance = $this->db->selectOne(
                    'SELECT '.PagosSql::saldo('tesoordenpago', (int) $vigencia.'-12-31')." AS saldo FROM tesoordenpago WHERE tesoordenpago.id_orden = ? AND tesoordenpago.tipo_mov = '201' AND ".PagosSql::pagadaPorPartes('tesoordenpago'),
                    [$id],
                );
                if ((float) ($balance->saldo ?? 0) <= 0) {
                    continue;
                }
                $value = $balance->saldo;
            }

            $rows[] = new FilaExogena(
                concepto: '',
                egreso: $id,
                orden: $id,
                fecha: (string) $order->fecha,
                tercero: (string) $order->tercero,
                detalle: 'CXP '.$order->conceptorden,
                valor: (float) $value,
                retefte: 0.0,
                reteiva: 0.0,
                fuente: 'EG',
                egresoMostrado: 0,
                estadoMostrado: (string) $order->estado,
                csv: ['0', (string) $id, (string) $order->tercero, '', (string) $order->vigencia, self::text($value), number_format((float) $order->cc, 2, '.', ''), '', '0', number_format((float) $order->conceptorden, 2, '.', ''), strtoupper('CXP '.self::text($order->valorrp)), strtoupper((string) $order->estado)],
            );
        }

        return $rows;
    }

    /**
     * Payroll egresses, one line per egress and payroll type.
     *
     * @return list<FilaExogena>
     */
    private function rows2276(string $vigencia): array
    {
        $lines = $this->db->select(
            "SELECT tesoegresosnomina.id_egreso, tesoegresosnomina.id_orden, tesoegresosnomina.fecha, tesoegresosnomina.valortotal, tesoegresosnomina.retenciones, tesoegresosnomina.valorpago, tesoegresosnomina.concepto, tesoegresosnomina.cheque, tesoegresosnomina.tercero, tesoegresosnomina.estado, tesoegresosnomina_det.tipo FROM tesoegresosnomina, tesoegresosnomina_det WHERE tesoegresosnomina.id_egreso = tesoegresosnomina_det.id_egreso AND tesoegresosnomina.id_egreso > -1 AND (CASE WHEN tesoegresosnomina.vigencia IS NOT NULL AND tesoegresosnomina.vigencia != '' THEN tesoegresosnomina.vigencia = ? ELSE YEAR(tesoegresosnomina.fecha) = ? END) AND tesoegresosnomina.estado = 'S' AND tesoegresosnomina_det.tipo NOT IN ('DS','SR','PR','F','SE','PE','FS') GROUP BY tesoegresosnomina.id_egreso, tesoegresosnomina_det.tipo ORDER BY tesoegresosnomina.tercero DESC, tesoegresosnomina.id_egreso, tesoegresosnomina_det.tipo",
            [$vigencia, $vigencia],
        );
        $concepts = [];
        $rows = [];
        foreach ($lines as $line) {
            $id = (int) $line->id_egreso;
            $type = (string) $line->tipo;
            $concepts[$type] ??= (string) ($this->db->selectOne('SELECT C.codigo FROM contcodigosinternos AS C, contcodigosinternos_det AS CT WHERE CT.codigo = ? AND CT.idnum = C.idnum', [$type])->codigo ?? '');
            $paid = $this->db->selectOne('SELECT SUM(valordevengado) AS total FROM tesoegresosnomina_det WHERE id_egreso = ? AND tipo = ?', [$id, $type])->total;
            $withheld = (float) $line->retenciones;

            $rows[] = new FilaExogena(
                concepto: $concepts[$type],
                egreso: $id,
                orden: (int) $line->id_orden,
                fecha: (string) $line->fecha,
                tercero: (string) $line->tercero,
                detalle: 'EGRESO NOMINA '.$line->concepto,
                valor: (float) $paid,
                retefte: $withheld,
                reteiva: 0.0,
                fuente: 'EN',
                tipo: $type,
                estadoMostrado: (string) $line->estado,
                csv: [(string) $id, (string) (int) $line->id_orden, (string) $line->tercero, '', (string) $line->fecha, (string) $line->cheque, number_format($type == '01' || $type == 'N' ? $this->legacySalary($id) : (float) $line->valortotal, 2, '.', ''), self::text($line->retenciones), '', number_format((float) $line->valorpago, 2, '.', ''), strtoupper('EGRESO NOMINA'.$line->concepto), strtoupper((string) $line->estado)],
            );
        }

        return $rows;
    }

    /**
     * The VALOR cell of a salary line in the CSV (calculavalordevengado() of
     * funciones.inc): the first salary line's amount, plus 60 170 when it is
     * under 1 687 297.
     */
    private function legacySalary(int $egress): float
    {
        $amount = (float) ($this->db->selectOne("SELECT valordevengado FROM tesoegresosnomina_det WHERE id_egreso = ? AND (tipo = '01' OR tipo = 'N')", [$egress])->valordevengado ?? 0);

        return $amount < 1687297 ? $amount + 60170 : $amount;
    }

    /**
     * A column's value as the legacy file had it: the database's text, with
     * every digit of a double (a plain cast would round it to fourteen).
     */
    private static function text(mixed $value): string
    {
        if (! is_float($value)) {
            return (string) $value;
        }

        return floor($value) === $value && abs($value) < 1e15 ? (string) (int) $value : (string) json_encode($value);
    }
}
