<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Reservas;

use App\Audit\AuditAction;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Reads the reserve collections as teso-buscaReservas-ccpet.php and
 * vue/presupuesto_ccp/teso-verReservas-ccpet.php did.
 *
 * Kept on purpose, each with a test: the search lists only active
 * collections, oldest first; the number and agreement filters are LIKE
 * comparisons without wildcards; the dates filter only when both are given;
 * the lines are read in the table's order.
 */
final class ReservaRepository
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @return array{rows: list<array{number: int, agreement: int, concept: string, date: string, value: float}>, total: int}
     */
    public function search(ReservaSearch $search): array
    {
        $total = (int) $this->filtered($search)->count();
        $query = $this->filtered($search)->select('id', 'id_acuerdo', 'concepto', 'fecha', 'valor')->orderBy('id');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return [
            'rows' => array_map(fn (object $row): array => [
                'number' => (int) $row->id,
                'agreement' => (int) $row->id_acuerdo,
                'concept' => (string) $row->concepto,
                'date' => (string) $row->fecha,
                'value' => (float) $row->valor,
            ], $query->get()->all()),
            'total' => $total,
        ];
    }

    public function find(int $number): ?ReservaDetail
    {
        $row = $this->db->table('tesoreservas')->where('id', $number)->first();
        if ($row === null) {
            return null;
        }

        $lines = $this->db->table('tesoreservas_det')
            ->select('id', 'rubro', 'fuente', 'vigencia_gasto', 'clasificador', 'valor')
            ->where('id_reserva', $number)
            ->orderBy('id')
            ->get()->all();

        return new ReservaDetail(
            (int) $row->id,
            (string) $row->fecha,
            (string) $row->vigencia,
            (int) $row->id_acuerdo,
            (string) ($this->db->table('ccpetacuerdos')->where('id_acuerdo', (int) $row->id_acuerdo)->value('numero_acuerdo') ?? ''),
            (string) $row->concepto,
            (float) $row->valor,
            (string) $row->estado,
            array_map(fn (object $line): array => [
                'id' => (int) $line->id,
                'account' => (string) $line->rubro,
                'source' => (string) $line->fuente,
                'expense_validity' => (string) $line->vigencia_gasto,
                'payment_method' => (string) $line->clasificador,
                'value' => (float) $line->valor,
            ], $lines),
        );
    }

    /**
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $number): array
    {
        $previous = $this->db->table('tesoreservas')->where('id', '<', $number)->max('id');
        $next = $this->db->table('tesoreservas')->where('id', '>', $number)->min('id');

        return [
            'previous' => $previous === null ? null : (int) $previous,
            'next' => $next === null ? null : (int) $next,
        ];
    }

    /**
     * The name of the user whose audit entry created the collection, or ''
     * (those saved before the audit existed have none).
     */
    public function createdBy(int $number): string
    {
        return (string) ($this->db->table('auditoria as a')
            ->join('usuarios as u', 'a.usuario_id', '=', 'u.id_usu')
            ->where('a.nombre_funcion', ReservaRecorder::AUDIT_FUNCTION)
            ->where('a.accion', AuditAction::Create->value)
            ->where('a.consecutivo', (string) $number)
            ->orderBy('a.id')
            ->value('u.nom_usu') ?? '');
    }

    private function filtered(ReservaSearch $search): Builder
    {
        $query = $this->db->table('tesoreservas')->where('estado', 'S');
        if ($search->number !== '') {
            $query->where('id', 'like', $search->number);
        }
        if ($search->agreement !== '') {
            $query->where('id_acuerdo', 'like', $search->agreement);
        }
        if ($search->filtersByDate()) {
            $query->whereBetween('fecha', [$search->dateFrom, $search->dateTo]);
        }

        return $query;
    }
}
