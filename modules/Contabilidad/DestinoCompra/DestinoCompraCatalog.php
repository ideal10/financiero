<?php

declare(strict_types=1);

namespace Modules\Contabilidad\DestinoCompra;

use Modules\Tesoreria\RetencionPago\RetencionDefiniciones;
use Modules\Tesoreria\RetencionPago\RetencionParametrizacionCheck;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * The options of Radicar destino de compra › Crear and Ver: the purchase
 * destinations (`almdestinocompra`), the withholdings (`tesoretenciones`)
 * and the debit accounts a budget line can post to. Every value is text, as
 * the legacy screen received it.
 */
final class DestinoCompraCatalog
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The active purchase destinations, by code.
     *
     * @return list<array{code: string, name: string}>
     */
    public function destinations(): array
    {
        return array_map(
            fn (array $row): array => ['code' => (string) $row['codigo'], 'name' => (string) $row['nombre']],
            $this->rows($this->db->table('almdestinocompra')->select('codigo', 'nombre')->where('estado', 'S')->orderBy('codigo')),
        );
    }

    /**
     * The active withholdings, by id, with every column the screen receives.
     *
     * @return list<array<string, string>>  the `tesoretenciones` columns, plus nombre_completo ("code - name")
     */
    public function withholdings(): array
    {
        return array_map(
            fn (array $row): array => array_map(fn (mixed $value): string => (string) $value, $row),
            $this->rows(
                $this->db->table('tesoretenciones')
                    ->selectRaw("CAST(id AS CHAR) AS id, codigo, nombre, CONCAT(codigo, ' - ', nombre) AS nombre_completo, tipo, estado,
                        CAST(retencion AS CHAR) AS retencion, terceros, iva, destino, nomina, participacion")
                    ->where('estado', 'S')
                    ->orderBy('tesoretenciones.id'),
            ),
        );
    }

    /**
     * A withholding by id, active or not, or null when there is none.
     *
     * @return array{id: string, code: string, name: string}|null
     */
    public function withholding(int $id): ?array
    {
        $row = $this->rows($this->db->table('tesoretenciones')->selectRaw('CAST(id AS CHAR) AS id, codigo, nombre')->where('id', $id)->limit(1))[0] ?? null;

        return $row === null ? null : ['id' => (string) $row['id'], 'code' => (string) $row['codigo'], 'name' => (string) $row['nombre']];
    }

    /**
     * Lo que impide aplicar una retención: que esté inactiva o mal
     * parametrizada (la obligación del RP no la podría causar). '' si se puede.
     */
    public function withholdingProblem(int $id): string
    {
        $definition = RetencionDefiniciones::forConnection($this->db)->byId((string) $id);
        if ($definition === null) {
            return '';
        }
        if (! $definition->isActive()) {
            return 'La retención '.$definition->label().' está inactiva.';
        }
        $diagnosis = RetencionParametrizacionCheck::forConnection($this->db)->diagnose([$definition])[$definition->code];

        return $diagnosis->isBlocking() ? $diagnosis->refusal() : '';
    }

    /**
     * The id of the withholding with this code, or 0 when there is none.
     */
    public function withholdingIdByCode(string $code): int
    {
        return (int) ($this->rows($this->db->table('tesoretenciones')->select('id')->where('codigo', $code)->limit(1))[0]['id'] ?? 0);
    }

    /**
     * The debit accounts a budget line can post to with a purchase
     * destination: the debit accounts of the accounting concept of its budget
     * account (`ccpetcuentas_concepto_contable`), in the cost center of its
     * budget section, for that destination, each with the credit account it
     * is associated with. None when the budget account has no concept or the
     * section no cost center. See CuentasDebito::allowed() for the 55
     * accounts.
     *
     * @param  string  $budgetAccount  the line's budget account; an auxiliary suffix ("-…") is ignored
     * @return list<array{account: string, credit_account: string, cost_center: string, name: string}>
     */
    public function debitAccounts(string $budgetAccount, string $sector, string $destination, string $budgetSection): array
    {
        $baseAccount = explode('-', $budgetAccount)[0];
        $concept = $this->rows(
            $this->db->table('ccpetcuentas_concepto_contable')
                ->select('concepto_cont', 'tipo')
                ->where('cuenta_p', $baseAccount)
                ->where('estado', 'S')
                ->limit(1),
        )[0] ?? null;
        $costCenter = $this->rows(
            $this->db->table('centrocostos_seccionpresupuestal')
                ->select('id_cc')
                ->where(fn (Builder $section): Builder => $section->where('id_sp', (string) (int) $budgetSection)->orWhere('id_sp', $budgetSection))
                ->limit(1),
        )[0] ?? null;
        if ($concept === null || $costCenter === null) {
            return [];
        }

        $sectorAccounts = array_map(
            fn (array $row): string => (string) $row['id_cuenta'],
            $this->rows($this->db->table('ccpet_cuentasectores')->select('id_cuenta')->where('id_sector', $sector)),
        );
        $rows = array_map(fn (object $row): array => (array) $row, $this->db->select(
            "SELECT det.cuenta, det.asociado_a, det.cc,
                    COALESCE(
                        NULLIF((SELECT c.nombre FROM cuentas AS c WHERE c.cuenta = det.cuenta AND c.tipo = 'Auxiliar' LIMIT 1), ''),
                        (SELECT cn.nombre FROM cuentasnicsp AS cn WHERE cn.cuenta = det.cuenta AND cn.tipo = 'Auxiliar' LIMIT 1),
                        ''
                    ) AS nombre_cuenta
               FROM conceptoscontables_det AS det
              WHERE det.codigo = ? AND det.cc = ? AND det.tipo = ? AND det.debito = 'S' AND det.destino_compra = ?
              GROUP BY det.cuenta",
            [(string) $concept['concepto_cont'], (string) $costCenter['id_cc'], (string) $concept['tipo'], $destination],
        ));

        $accounts = array_map(fn (array $row): array => [
            'account' => (string) $row['cuenta'],
            'credit_account' => (string) $row['asociado_a'],
            'cost_center' => (string) $row['cc'],
            'name' => (string) $row['nombre_cuenta'],
        ], $rows);

        return array_values(array_filter(
            $accounts,
            fn (array $account): bool => CuentasDebito::allowed($account['account'], $baseAccount, $destination, $sectorAccounts),
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        return $query->get()->map(fn (object $row): array => (array) $row)->all();
    }
}
