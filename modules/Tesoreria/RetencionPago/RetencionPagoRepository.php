<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

use Illuminate\Database\Connection;

/**
 * Reads the withholdings as ModelRetenciones::selectData() (Buscar) and
 * selectInfo() (Editar) did.
 *
 * Kept on purpose, each with a test: the list is in numeric code order and
 * shows, as budget and classifier account, those of the withholding's last
 * budget line (highest id); a withholding's lines are those stored under
 * its code joined to their budget line by code and cod_presu; a stored
 * code the catalogs do not know (an auxiliary account, a concept of
 * another type, a source outside version 1, an inactive section) is shown
 * empty, as Editar showed it, and so is saved again empty.
 *
 * Fixed on purpose: a line is joined to its own budget line (also by
 * `id_retencion`). Lines saved with the same cod_presu joined each other's
 * budget lines, so the legacy screen showed three lines as nine.
 */
final class RetencionPagoRepository
{
    public function __construct(
        private readonly Connection $db,
        private readonly RetencionPagoCatalog $catalog,
    ) {
    }

    /**
     * @return list<array{code: string, name: string, type: string, type_label: string, status: string, account: string, classifier_account: string}>
     */
    public function search(RetencionPagoSearch $search): array
    {
        $rows = $this->db->table('tesoretenciones')
            ->select('codigo', 'nombre', 'tipo', 'estado')
            ->orderByRaw('CAST(codigo AS UNSIGNED)')
            ->get()->all();
        $lastLines = [];
        foreach ($this->db->table('tesoretenciones_det_presu')->select('codigo', 'cuentapres', 'cuenta_clasificadora')->orderBy('id')->get()->all() as $line) {
            $lastLines[(string) $line->codigo] = $line;
        }

        $result = [];
        foreach ($rows as $row) {
            $last = $lastLines[(string) $row->codigo] ?? null;
            $item = [
                'code' => (string) $row->codigo,
                'name' => (string) $row->nombre,
                'type' => (string) $row->tipo,
                'type_label' => RetencionPagoDetail::typeName((string) $row->tipo),
                'status' => (string) $row->estado,
                'account' => $last === null ? '' : (string) $last->cuentapres,
                'classifier_account' => $last === null ? '' : (string) $last->cuenta_clasificadora,
            ];
            if ($search->matches($item)) {
                $result[] = $item;
            }
        }

        return $result;
    }

    public function find(string $code): ?RetencionPagoDetail
    {
        if ($code === '') {
            return null;
        }
        $row = $this->db->table('tesoretenciones')->where('codigo', $code)->first();
        if ($row === null) {
            return null;
        }

        $stored = $this->db->table('tesoretenciones_det as tr')
            ->join('tesoretenciones_det_presu as tp', fn ($join) => $join->on('tr.codigo', '=', 'tp.codigo')->on('tp.cod_presu', '=', 'tr.cod_presu')->on('tp.id_retencion', '=', 'tr.id'))
            ->select('tr.id', 'tr.conceptocausa', 'tr.conceptoingreso', 'tr.conceptosgr', 'tr.porcentaje', 'tr.destino', 'tp.cuentapres', 'tp.cuenta_clasificadora', 'tp.fuente', 'tp.seccion')
            ->where('tr.codigo', $code)
            ->orderBy('tr.id')
            ->get()->all();

        $concepts = $this->catalog->concepts();
        $lines = array_map(fn (object $line): array => $this->line($line, $concepts), $stored);

        return new RetencionPagoDetail(
            (int) $row->id,
            (string) $row->codigo,
            (string) $row->nombre,
            (string) $row->tipo,
            (string) $row->estado,
            (float) $row->retencion,
            (string) $row->terceros === '1',
            (string) $row->iva === '1',
            (string) $row->nomina === '1',
            (string) $row->destino,
            (string) $row->participacion,
            $lines,
        );
    }

    /**
     * The codes before and after, in numeric order.
     *
     * @return array{previous: string|null, next: string|null}
     */
    public function neighbors(string $code): array
    {
        $number = (int) $code;
        $previous = $this->db->table('tesoretenciones')->whereRaw('CAST(codigo AS UNSIGNED) < ?', [$number])->orderByRaw('CAST(codigo AS UNSIGNED) DESC')->value('codigo');
        $next = $this->db->table('tesoretenciones')->whereRaw('CAST(codigo AS UNSIGNED) > ?', [$number])->orderByRaw('CAST(codigo AS UNSIGNED)')->value('codigo');

        return ['previous' => $previous === null ? null : (string) $previous, 'next' => $next === null ? null : (string) $next];
    }

    /**
     * The login of who created it, from the treasury audit log, or ''.
     */
    public function createdBy(string $code): string
    {
        return (string) ($this->db->table('teso_auditoria')
            ->where('teso_funciones_id', RetencionPagoRecorder::AUDIT_FUNCTION_ID)
            ->where('accion', 'Crear')
            ->where('consecutivo', $code)
            ->orderBy('id')
            ->value('usuario') ?? '');
    }

    /**
     * @param  list<array{code: string, name: string, type: string}>  $concepts
     * @return array<string, mixed>
     */
    private function line(object $line, array $concepts): array
    {
        $concept = function (string $code, string $type) use ($concepts): array {
            foreach ($concepts as $concept) {
                if ($concept['type'] === $type && $concept['code'] === $code) {
                    return $concept;
                }
            }

            return ['code' => '', 'name' => '', 'type' => ''];
        };
        $empty = ['code' => '', 'name' => ''];

        $account = $this->catalog->storedIncomeAccount((string) $line->cuentapres);
        $classifier = $account === null ? null : $this->catalog->classifierOf($account['code']);
        $classifierAccount = $account === null || (string) $line->cuenta_clasificadora === '' ? null
            : $this->catalog->classifierAccount($classifier, (string) $line->cuenta_clasificadora);
        $destination = (string) $line->destino;

        return [
            'id' => (int) $line->id,
            'causation' => $concept((string) $line->conceptocausa, 'RE'),
            'income' => $concept((string) $line->conceptoingreso, 'RI'),
            'sgr' => $concept((string) $line->conceptosgr, 'SR'),
            'account' => $account === null ? $empty : ['code' => $account['code'], 'name' => $account['name']],
            'classifier' => $classifier ?? '',
            'classifier_account' => $classifierAccount ?? $empty,
            'source' => $this->catalog->source((string) $line->fuente) ?? $empty,
            'section' => $this->catalog->section((string) $line->seccion) ?? $empty,
            'destination' => $destination,
            'destination_label' => RetencionPagoLinea::destinationLabel($destination),
            'percentage' => (float) $line->porcentaje,
            'stored' => [
                'causation' => (string) $line->conceptocausa,
                'income' => (string) $line->conceptoingreso,
                'sgr' => (string) $line->conceptosgr,
                'account' => (string) $line->cuentapres,
                'classifier_account' => (string) $line->cuenta_clasificadora,
                'source' => (string) $line->fuente,
                'section' => (string) $line->seccion,
            ],
        ];
    }
}
