<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Tesoreria\Egreso\EgresoCatalog;
use Modules\Tesoreria\ReciboCaja\CuentaRecaudo;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Lee los documentos a los que se les puede cambiar el banco, sean del tipo que
 * sean (TipoDocumento::ficha()): los activos que pasaron por un banco y los que
 * ya tuvieron cambios, aunque después se hayan anulado.
 */
final class DocumentoBancoRepository
{
    /** @var list<array{account: string, number: string, bank: string}>|null */
    private ?array $bankAccounts = null;

    public function __construct(
        private readonly Connection $db,
        private readonly HistorialRepository $history,
    ) {
    }

    /**
     * Una página, del más nuevo al más viejo, y cuántos son.
     *
     * @return array{rows: list<array{number: int, date: string, related: string, third_party: string, third_party_name: string, concept: string, account_number: string, bank_name: string, value: float, changes: int, status: string, status_label: string}>, total: int}
     */
    public function search(TipoDocumento $type, DocumentoBancoSearch $search): array
    {
        $ficha = $type->ficha();
        $query = $this->matching($ficha, $type, $search);
        if ($search->number === null && $search->status !== '') {
            $query->whereRaw(self::statusSql().' = ?', [$search->status]);
        }
        $total = (clone $query)->count();

        $query->selectRaw(self::columnsSql($ficha).', COALESCE(h.cambios, 0) AS cambios, '.self::statusSql().' AS situacion')->orderByDesc("r.{$ficha->key}");
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }
        $rows = $query->get()->all();
        $names = $this->thirdPartyNames(array_map(static fn (object $row): string => (string) $row->tercero, $rows));

        return [
            'rows' => array_values(array_map(function (object $row) use ($names): array {
                $bank = $this->bankOf((string) $row->cuenta, (string) $row->numero_cuenta);

                return [
                    'number' => (int) $row->numero,
                    'date' => (string) $row->fecha,
                    'related' => self::related($row->relacionado),
                    'third_party' => (string) $row->tercero,
                    'third_party_name' => $names[(string) $row->tercero] ?? '',
                    'concept' => trim((string) $row->concepto),
                    'account_number' => $bank['number'] !== '' ? $bank['number'] : $bank['account'],
                    'bank_name' => $row->forma === 'caja' ? 'Caja' : $bank['bank'],
                    'value' => round((float) $row->valor, 2),
                    'changes' => (int) $row->cambios,
                    'status' => (string) $row->situacion,
                    'status_label' => DocumentoBanco::statusLabel((string) $row->situacion, (int) $row->cambios, (string) $row->estado),
                ];
            }, $rows)),
            'total' => $total,
        ];
    }

    /**
     * Cuántos hay en cada estado y cuánto suman, con los demás filtros.
     *
     * @return array<string, array{count: int, amount: float}> por DocumentoBanco::STATUSES
     */
    public function statusTotals(TipoDocumento $type, DocumentoBancoSearch $search): array
    {
        $ficha = $type->ficha();
        $totals = array_fill_keys(array_keys(DocumentoBanco::STATUSES), ['count' => 0, 'amount' => 0.0]);
        $rows = $this->matching($ficha, $type, $search)
            ->selectRaw(self::statusSql()." AS situacion, COUNT(*) AS total, SUM({$ficha->value}) AS suma")
            ->groupByRaw(self::statusSql())->get();
        foreach ($rows as $row) {
            $totals[(string) $row->situacion] = ['count' => (int) $row->total, 'amount' => round((float) $row->suma, 2)];
        }

        return $totals;
    }

    /**
     * Las cuentas bancarias de la entidad, para el filtro.
     *
     * @return list<array{code: string, name: string}>
     */
    public function accountOptions(): array
    {
        return array_map(static fn (array $account): array => ['code' => $account['account'], 'name' => trim($account['number'].' '.$account['bank'])], $this->bankAccounts());
    }

    public function find(TipoDocumento $type, int $number): ?DocumentoBanco
    {
        $ficha = $type->ficha();
        $row = $this->documents($ficha)->where("r.{$ficha->key}", $number)
            ->selectRaw(self::columnsSql($ficha).", ({$ficha->withoutFunds}) AS sin_fondos")->first();
        if ($row === null) {
            return null;
        }

        $voucher = new ComprobanteKey($ficha->voucherType, $number);
        $lines = $this->voucherLines($voucher);
        $stored = $this->bankOf((string) $row->cuenta, (string) $row->numero_cuenta);
        $account = $this->accountToMove($stored['account'], array_map(static fn (object $line): string => (string) $line->cuenta, $lines));
        $bank = $this->bankOf($account, '');

        return new DocumentoBanco(
            type: $type,
            number: $number,
            date: (string) $row->fecha,
            state: (string) $row->estado,
            value: round((float) $row->valor, 2),
            concept: trim((string) $row->concepto),
            thirdParty: (string) $row->tercero,
            thirdPartyName: $this->thirdPartyNames([(string) $row->tercero])[(string) $row->tercero] ?? '',
            related: self::related($row->relacionado),
            isWithoutFunds: (bool) $row->sin_fondos,
            method: (string) $row->forma,
            reference: (string) $row->referencia,
            account: $account,
            storedAccount: $stored['account'],
            accountNumber: $bank['number'] !== '' || $account !== $stored['account'] ? $bank['number'] : (string) $row->numero_cuenta,
            bankName: $bank['bank'],
            hasVoucher: $this->db->table('comprobante_cab')->where('tipo_comp', $voucher->type)->where('numerotipo', $number)->where('estado', '1')->exists(),
            entries: array_values(array_map(static fn (object $line): array => [
                'account' => (string) $line->cuenta,
                'name' => (string) $line->nombre,
                'detail' => (string) $line->detalle,
                'debit' => (float) $line->valdebito,
                'credit' => (float) $line->valcredito,
                'moves' => (string) $line->cuenta === $account,
            ], $lines)),
            isReconciliationClosed: array_filter($lines, static fn (object $line): bool => $line->conciliacion_cierre !== null) !== [],
            reconciledUntil: (string) $this->db->table('conciliacion')->where('id_comp', $voucher->lineVoucherId())->where('cuenta', $account)->max('periodo2'),
            changes: $this->history->of($type, $number),
            hasSeveralAccounts: $type === TipoDocumento::ReciboCaja && $this->db->table(CuentaRecaudo::TABLE)->where('id_recibo', $number)->exists(),
        );
    }

    /**
     * El documento anterior y el siguiente del mismo tipo.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(TipoDocumento $type, int $number): array
    {
        $ficha = $type->ficha();
        $previous = $this->documents($ficha)->where("r.{$ficha->key}", '<', $number)->max("r.{$ficha->key}");
        $next = $this->documents($ficha)->where("r.{$ficha->key}", '>', $number)->min("r.{$ficha->key}");

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * Las cuentas a las que puede pasar el documento, con su saldo en libros:
     * las corrientes para cheque y, para un egreso por transferencia, solo las
     * de las fuentes que paga (`teso_banco_fuente`), igual que al hacerlo.
     *
     * @return list<array{holder: string, holder_name: string, account: string, account_name: string, number: string, type: string, balance: float}>
     */
    public function accountsFor(DocumentoBanco $document, string $method): array
    {
        return (new EgresoCatalog($this->db))->bankAccounts($document->type->ficha()->isPayment ? $method : SolicitudCambio::TRANSFER, $this->sources($document));
    }

    /**
     * Las fuentes de la obligación que pagó un egreso; ninguna en los demás.
     *
     * @return list<string>
     */
    private function sources(DocumentoBanco $document): array
    {
        if ($document->type !== TipoDocumento::Egreso) {
            return [];
        }

        return array_values(array_map(strval(...), $this->db->table('tesoordenpago_det')
            ->where('id_orden', $document->related)->where('tipo_mov', '201')->where('estado', 'S')->distinct()->pluck('fuente')->all()));
    }

    /**
     * De qué cuenta se mueve: la del documento si su comprobante la tiene; si
     * no, la única cuenta bancaria del comprobante. Así se corrige el que quedó
     * con el documento en un banco y la contabilidad en otro.
     *
     * @param  list<string>  $voucherAccounts
     */
    private function accountToMove(string $stored, array $voucherAccounts): string
    {
        if (in_array($stored, $voucherAccounts, true)) {
            return $stored;
        }
        $banks = array_values(array_unique(array_intersect($voucherAccounts, array_column($this->bankAccounts(), 'account'))));

        return count($banks) === 1 ? $banks[0] : $stored;
    }

    /**
     * @return list<object>
     */
    private function voucherLines(ComprobanteKey $voucher): array
    {
        return array_values($this->db->table('comprobante_det as d')->where('d.tipo_comp', $voucher->type)->where('d.numerotipo', $voucher->number)->orderBy('d.id_det')
            ->select('d.cuenta', 'd.detalle', 'd.valdebito', 'd.valcredito', 'd.conciliacion_cierre')
            ->selectRaw('(SELECT n.nombre FROM cuentasnicsp AS n WHERE n.cuenta = d.cuenta LIMIT 1) AS nombre')->get()->all());
    }

    private function matching(FichaDocumento $ficha, TipoDocumento $type, DocumentoBancoSearch $search): Builder
    {
        $changes = $this->db->table(HistorialRepository::TABLE)->where('tipo', $type->value)->groupBy('numero')->selectRaw('numero, COUNT(*) AS cambios');
        $query = $this->documents($ficha)->leftJoinSub($changes, 'h', 'h.numero', '=', "r.{$ficha->key}")
            ->whereRaw("((r.estado = 'S' AND NOT ({$ficha->withoutFunds})) OR h.cambios > 0)");
        if ($search->number !== null) {
            return $query->where("r.{$ficha->key}", $search->number);
        }

        if ($search->related !== null && $ficha->related !== null) {
            $query->where($ficha->related[1], $search->related);
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '\\%_').'%';
            $query->whereRaw(
                "({$ficha->concept} LIKE ? OR {$ficha->reference} LIKE ? OR {$ficha->thirdParty} IN
                    (SELECT t.cedulanit FROM terceros AS t WHERE CONCAT_WS(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2, t.razonsocial, t.cedulanit) LIKE ?))",
                [$like, $like, $like],
            );
        }
        if ($search->value !== null) {
            $query->whereRaw("ROUND({$ficha->value}, 2) = ROUND(?, 2)", [$search->value]);
        }
        if ($search->account !== '') {
            $ficha->account !== ''
                ? $query->whereRaw("{$ficha->account} = ?", [$search->account])
                : $query->where($ficha->bankNumber, $this->bankOf($search->account, '')['number']);
        }
        if ($search->isDateRangeApplied()) {
            if ($search->dateFrom !== '') {
                $query->where('r.fecha', '>=', $search->dateFrom);
            }
            if ($search->dateTo !== '') {
                $query->where('r.fecha', '<=', $search->dateTo);
            }
        }

        return $query;
    }

    /** Los documentos de la tabla, sin sus reversiones. */
    private function documents(FichaDocumento $ficha): Builder
    {
        $query = $this->db->table("{$ficha->table} as r");

        return $ficha->movement === null ? $query : $query->where("r.{$ficha->movement[0]}", $ficha->movement[1]);
    }

    private static function columnsSql(FichaDocumento $ficha): string
    {
        return "r.{$ficha->key} AS numero, r.fecha, r.estado, {$ficha->value} AS valor, {$ficha->concept} AS concepto, {$ficha->thirdParty} AS tercero, "
            .($ficha->account === '' ? "''" : $ficha->account).' AS cuenta, '.($ficha->bankNumber === '' ? "''" : $ficha->bankNumber).' AS numero_cuenta, '
            ."{$ficha->method} AS forma, {$ficha->reference} AS referencia, ".($ficha->related[1] ?? "''").' AS relacionado';
    }

    /** DocumentoBanco::status() en SQL. */
    private static function statusSql(): string
    {
        return "CASE WHEN r.estado <> 'S' THEN '".DocumentoBanco::INACTIVE."'
                     WHEN COALESCE(h.cambios, 0) >= ".DocumentoBanco::MAX_CHANGES." THEN '".DocumentoBanco::EXHAUSTED."'
                     WHEN COALESCE(h.cambios, 0) > 0 THEN '".DocumentoBanco::CHANGED."'
                     ELSE '".DocumentoBanco::UNCHANGED."' END";
    }

    /** Un número guardado como decimal, sin el ".0"; '' si es cero. */
    private static function related(mixed $value): string
    {
        return (int) $value === 0 ? '' : (string) (int) $value;
    }

    /**
     * La cuenta por su código contable o por su número en el banco. Si ya no
     * está registrada, con lo que se sabe de ella.
     *
     * @return array{account: string, number: string, bank: string}
     */
    private function bankOf(string $account, string $number): array
    {
        $number = trim($number);
        foreach ($this->bankAccounts() as $bank) {
            if ($account !== '' ? $bank['account'] === $account : $number !== '' && trim($bank['number']) === $number) {
                return $bank;
            }
        }

        return ['account' => $account, 'number' => $number, 'bank' => ''];
    }

    /**
     * Activas o no: un documento viejo puede estar en una que ya se cerró. Las
     * activas van primero, por si dos tienen el mismo número.
     *
     * @return list<array{account: string, number: string, bank: string}>
     */
    private function bankAccounts(): array
    {
        return $this->bankAccounts ??= array_values($this->db->table('tesobancosctas as b')
            ->selectRaw('b.cuenta, b.ncuentaban, (SELECT '.TerceroRecord::nameSql('t').' FROM terceros AS t WHERE t.cedulanit = b.tercero LIMIT 1) AS banco')
            ->orderByRaw("b.estado = 'S' DESC")->orderBy('b.cuenta')->get()
            ->map(static fn (object $row): array => ['account' => (string) $row->cuenta, 'number' => (string) $row->ncuentaban, 'bank' => (string) $row->banco])->all());
    }

    /**
     * @param  list<string>  $documents
     * @return array<string, string> documento => nombre
     */
    private function thirdPartyNames(array $documents): array
    {
        $names = [];
        foreach (array_chunk(array_values(array_unique(array_filter($documents))), 1000) as $chunk) {
            $rows = $this->db->table('terceros as t')->whereIn('t.cedulanit', $chunk)->selectRaw('t.cedulanit, '.TerceroRecord::nameSql('t').' AS nombre')->get();
            foreach ($rows as $row) {
                $names[(string) $row->cedulanit] ??= (string) $row->nombre;
            }
        }

        return $names;
    }
}
