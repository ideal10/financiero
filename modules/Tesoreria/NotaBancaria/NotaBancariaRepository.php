<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

use App\Pdf\Signatory;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Reads the bank notes as teso-buscanotasbancarias_new.php,
 * teso-editanotasbancarias_new.php and teso-notasbancariaspdf_new.php did.
 *
 * Kept on purpose, each with a test: the search lists every note whatever
 * its state, newest first, with the sum of all its lines; a number repeated
 * in the header table (old data) is listed once per row, and Ver shows its
 * latest row.
 */
final class NotaBancariaRepository
{
    /** The document the PDF's signers are set up under in `pptofirmas`. */
    private const string SIGNATURE_DOCUMENT = '20';

    private const string THIRD_PARTY_NAME = "COALESCE(NULLIF(t.razonsocial, ''), CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, '')), '')";

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @return array{rows: list<array{number: int, date: string, concept: string, value: float, status: string, status_label: string}>, total: int}
     */
    public function search(NotaBancariaSearch $search): array
    {
        $total = (int) $this->filtered($search)->count();
        $query = $this->filtered($search)
            ->select('c.id_comp', 'c.fecha', 'c.concepto', 'c.estado')
            ->selectSub(fn (Builder $sum): Builder => $sum->from('tesonotasbancarias_det as d')->selectRaw('COALESCE(SUM(d.valor), 0)')->whereColumn('d.id_notabancab', 'c.id_comp'), 'valor')
            ->orderByDesc('c.id_comp')->orderByDesc('c.id_notaban');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return [
            'rows' => array_map(fn (object $row): array => [
                'number' => (int) $row->id_comp,
                'date' => (string) $row->fecha,
                'concept' => (string) $row->concepto,
                'value' => (float) $row->valor,
                'status' => (string) $row->estado,
                'status_label' => NotaBancariaDetail::STATUSES[(string) $row->estado] ?? 'Anulada',
            ], $query->get()->all()),
            'total' => $total,
        ];
    }

    public function find(int $number): ?NotaBancariaDetail
    {
        $header = $this->db->table('tesonotasbancarias_cab')->where('id_comp', $number)->orderByDesc('id_notaban')->first();
        if ($header === null) {
            return null;
        }

        $lines = $this->db->table('tesonotasbancarias_det as d')
            ->leftJoin('centrocosto as cc', 'cc.id_cc', '=', 'd.cc')
            ->leftJoin('tesogastosbancarios as g', 'g.codigo', '=', 'd.gastoban')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'd.tercero')
            ->select('d.cc', 'd.docban', 'd.ncuentaban', 'd.tercero', 'd.gastoban', 'd.valor')
            ->selectRaw("COALESCE(cc.nombre, '') AS nombre_cc, COALESCE(g.nombre, '') AS nombre_gasto, COALESCE(g.tipo, '') AS tipo_gasto")
            ->selectRaw(self::THIRD_PARTY_NAME.' AS nombre_banco')
            ->where('d.id_notabancab', $number)->orderBy('d.id_notabandet')->get()->all();

        $annulment = $this->db->table('tesonotasbancarias_anu')->select('fecha', 'detalle', 'usuario')->where('id_comp', $number)->orderByDesc('id')->first();
        $entries = $this->db->table('comprobante_det as d')
            ->leftJoin('cuentasnicsp as n', 'n.cuenta', '=', 'd.cuenta')
            ->select('d.cuenta', 'd.tercero', 'd.centrocosto', 'd.detalle', 'd.valdebito', 'd.valcredito')
            ->selectRaw("COALESCE(n.nombre, '') AS nombre")
            ->where('d.tipo_comp', NotaBancariaRecorder::VOUCHER_TYPE)->where('d.numerotipo', $number)->orderBy('d.id_det')->get()->all();

        return new NotaBancariaDetail(
            $number,
            (string) $header->fecha,
            (string) $header->vigencia,
            (string) $header->concepto,
            (string) $header->tipo_mov,
            (string) $header->estado,
            (string) ($header->user ?? ''),
            array_map(fn (object $line): array => [
                'cost_center' => (string) $line->cc,
                'cost_center_name' => (string) $line->nombre_cc,
                'document' => (string) $line->docban,
                'bank_account' => (string) $line->ncuentaban,
                'bank' => (string) $line->tercero,
                'bank_name' => (string) $line->nombre_banco,
                'charge' => (string) $line->gastoban,
                'charge_type' => (string) $line->tipo_gasto,
                'charge_name' => (string) $line->nombre_gasto,
                'value' => (float) $line->valor,
            ], $lines),
            $annulment === null ? null : ['date' => (string) $annulment->fecha, 'reason' => (string) $annulment->detalle, 'user' => (string) $annulment->usuario],
            array_map(fn (object $entry): array => [
                'account' => (string) $entry->cuenta,
                'name' => (string) $entry->nombre,
                'third_party' => (string) $entry->tercero,
                'cost_center' => (string) $entry->centrocosto,
                'detail' => (string) $entry->detalle,
                'debit' => (float) $entry->valdebito,
                'credit' => (float) $entry->valcredito,
            ], $entries),
        );
    }

    /**
     * The closest existing numbers before and after.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $number): array
    {
        $previous = $this->db->table('tesonotasbancarias_cab')->where('id_comp', '<', $number)->max('id_comp');
        $next = $this->db->table('tesonotasbancarias_cab')->where('id_comp', '>', $number)->min('id_comp');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    public function userName(string $login): string
    {
        return (string) ($this->db->table('usuarios')->where('usu_usu', $login)->value('nom_usu') ?? $login);
    }

    /**
     * The PDF's signers in the fiscal year, as teso-notasbancariaspdf_new.php
     * read them: position 0 is the beneficiary (the legacy page had none to
     * name, so the card carries only the title), any other the employee
     * holding it.
     *
     * @return list<Signatory>
     */
    public function signatories(string $fiscalYear): array
    {
        $signatories = [];
        foreach ($this->db->table('pptofirmas')->where('id_comprobante', self::SIGNATURE_DOCUMENT)->where('vigencia', $fiscalYear)->pluck('id_cargo')->all() as $position) {
            $position = (string) $position;
            if ($position === '0') {
                $signatories[] = new Signatory('', 'Beneficiario');

                continue;
            }
            $holder = $this->db->table('planestructura_terceros')->where('codcargo', $position)->where('estado', 'S')->value('cedulanit');
            $title = (string) $this->db->table('planaccargos')->where('codcargo', $position)->value('nombrecargo');
            $name = $holder === null ? '' : (string) ($this->db->table('terceros as t')->where('t.cedulanit', $holder)->selectRaw(self::THIRD_PARTY_NAME.' AS nombre')->first()->nombre ?? '');
            $signatories[] = new Signatory($name, $title);
        }

        return $signatories;
    }

    private function filtered(NotaBancariaSearch $search): Builder
    {
        $query = $this->db->table('tesonotasbancarias_cab as c');
        if ($search->number !== '') {
            $query->where('c.id_comp', $search->number);
        }
        if ($search->text !== '') {
            $query->where('c.concepto', 'like', '%'.$search->text.'%');
        }
        if ($search->filtersByDate()) {
            $query->whereBetween('c.fecha', [$search->from, $search->to]);
        }
        if ($search->status !== '') {
            $query->where('c.estado', $search->status);
        }

        return $query;
    }
}
