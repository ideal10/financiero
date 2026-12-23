<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

use Illuminate\Database\Connection;
use Modules\Tesoreria\Parametrizacion\Anomalia;
use Modules\Tesoreria\Parametrizacion\FiltroListado;

/**
 * Reads the withholdings as ModelRetenciones::selectData() (Buscar) and
 * selectInfo() (Editar) did.
 *
 * Kept on purpose, each with a test: the list is in numeric code order and
 * shows, as budget and classifier account, those of the withholding's last
 * budget line (highest id); a withholding's lines are those stored under
 * its code joined to their budget line by code and cod_presu; a stored
 * code the catalogs do not know (a concept of another type, a source
 * outside version 1, an inactive section) is shown empty, as Editar showed
 * it, and has to be chosen again if it is required.
 *
 * Fixed on purpose: a line is joined to its own budget line (also by
 * `id_retencion`). Lines saved with the same cod_presu joined each other's
 * budget lines, so the legacy screen showed three lines as nine. An
 * auxiliary account ("code-auxiliary") is found, so editing does not lose it.
 *
 * Nuevo: cada retención trae lo que está mal en su parametrización
 * (RetencionParametrizacionCheck).
 */
final class RetencionPagoRepository
{
    public function __construct(
        private readonly Connection $db,
        private readonly RetencionPagoCatalog $catalog,
    ) {
    }

    /**
     * Las retenciones que pasan el filtro, por el código como número, con las
     * cuentas de sus líneas y lo que está mal en su parametrización.
     *
     * @return list<array{code: string, name: string, active: bool, type_label: string, value: float, owner: string, accounts: list<string>, anomalies: list<array{type: string, message: string, error: bool}>}>
     */
    public function search(FiltroListado $filter = new FiltroListado()): array
    {
        $accounts = [];
        foreach ($this->db->table('tesoretenciones_det_presu')->select('codigo', 'cuentapres')->where('cuentapres', '<>', '')->orderBy('id')->get()->all() as $line) {
            $accounts[(string) $line->codigo][(string) $line->cuentapres] = (string) $line->cuentapres;
        }
        $diagnoses = RetencionParametrizacionCheck::forConnection($this->db)->diagnose(RetencionDefiniciones::forConnection($this->db)->all());

        $result = [];
        foreach ($this->db->table('tesoretenciones')->select('codigo', 'nombre', 'tipo', 'estado', 'retencion', 'terceros')->orderByRaw('CAST(codigo AS UNSIGNED)')->get()->all() as $row) {
            $code = (string) $row->codigo;
            $isActive = (string) $row->estado === 'S';
            $anomalias = ($diagnoses[$code] ?? null)?->anomalias() ?? [];
            if (! $filter->matches($code, (string) $row->nombre, $isActive, $anomalias)) {
                continue;
            }
            $result[] = [
                'code' => $code,
                'name' => (string) $row->nombre,
                'active' => $isActive,
                'type_label' => RetencionPagoDetail::typeName((string) $row->tipo),
                'value' => (float) $row->retencion,
                'owner' => match ((string) $row->terceros) {
                    '1' => 'De terceros',
                    '0' => 'Propia',
                    default => 'Sin definir',
                },
                'accounts' => array_values($accounts[$code] ?? []),
                'anomalies' => array_map(static fn (Anomalia $anomalia): array => $anomalia->toArray(), $anomalias),
            ];
        }

        return $result;
    }

    /**
     * Lo que está mal en la parametrización guardada de una retención; null si no existe.
     */
    public function diagnosis(string $code): ?RetencionDiagnostico
    {
        $definition = RetencionDefiniciones::forConnection($this->db)->byCode($code);

        return $definition === null ? null : RetencionParametrizacionCheck::forConnection($this->db)->diagnose([$definition])[$definition->code];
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
            in_array((string) $row->terceros, ['0', '1'], true),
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

        $account = $this->catalog->incomeAccount((string) $line->cuentapres) ?? $this->catalog->storedIncomeAccount((string) $line->cuentapres);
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
