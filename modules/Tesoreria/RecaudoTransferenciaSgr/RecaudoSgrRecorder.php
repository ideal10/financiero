<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferenciaSgr;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\RetencionPago\CuentasConcepto;
use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use Modules\Tesoreria\RetencionPago\Reparto;
use mysqli;
use Throwable;

/**
 * Saves and annuls SGR transfer collections as teso-recaudotransferenciasgr.php
 * (movement 101) and teso-buscarecaudotransferenciasgr.php (Anular) did:
 * - the header in `tesorecaudotransferenciasgr` (estado S, tipo_mov 101, the
 *   user's fiscal year, the bank as `banco` and its account number as
 *   `ncuentaban`, the concept in strtoupper(), an empty `detalleretencion`);
 * - one `tesorecaudotransferenciasgr_det` row per income line (its `estado`
 *   column is a number: the legacy 'S' was stored as 0);
 * - one `tesorecaudotransferenciaretencionsgr` row per discount (estado S);
 * - the type 46 voucher with the collection's number (RecaudoSgrAsiento),
 *   through the voucher store, when there are discounts;
 * - annulling: the voucher annulled and every row of the number and its
 *   discounts set to N.
 *
 * Kept on purpose, each with a test: a collection may not be dated before
 * the latest active one; the payment source credited is the one of the
 * last income line (the legacy page used the last one picked).
 *
 * Fixed on purpose (docs/es/tesoreria/recaudo-transferencia-sgr.md): the number was
 * taken when the page opened, so a second user saving at the same time got
 * "Ya Existe un Recibo con este numero"; the server trusted the accounts the
 * browser sent and wrote voucher lines without an account when a concept
 * had none; annulling checked the closed period only when there was a
 * voucher, and annulled collections that were not active. New: an audit
 * entry for each action.
 */
final class RecaudoSgrRecorder
{
    public const int VOUCHER_TYPE = 46;

    public const string MOVEMENT = '101';

    public const string AUDIT_FUNCTION = 'Recaudo transferencia SGR';

    public const string BEFORE_LATEST = 'La fecha del recaudo es menor a la fecha del recaudo transferencia anterior.';

    public const string BANK_NOT_FOUND = 'La cuenta bancaria %s no existe o no está activa.';

    public const string SOURCE_NOT_FOUND = 'La fuente de recurso %s no existe o no está activa.';

    public const string SOURCE_WITHOUT_ACCOUNT = 'La fuente de recurso %s no tiene cuenta contable.';

    public const string WITHHOLDING_NOT_FOUND = 'La retención %s no aplica para el destino del recaudo.';

    public const string NO_PERCENTAGE = 'La retención %s no tiene porcentaje para el destino del recaudo.';

    public const string NOT_FOUND = 'El recaudo %d no existe.';

    public const string NOT_ACTIVE = 'El recaudo no está activo.';

    public function __construct(
        private readonly mysqli $connection,
        private readonly RecaudoSgrCatalog $catalog,
    ) {
    }

    /**
     * @param  string  $fiscalYear  the user's fiscal year (vigencia_usuarios()), which the legacy page stored; the date's year when the user has none
     * @return int the collection's number
     *
     * @throws InvalidRecaudoSgr when an account, source or withholding is not valid
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite when the period is closed or the voucher store refuses it
     */
    public function create(NuevoRecaudoSgr $collection, string $fiscalYear, WriteGuard $guard, AuditContext $audit): int
    {
        $collection->assertValid();
        $guard->assertOpen([$collection->date]);
        $latest = Query::select($this->connection, "SELECT fecha FROM tesorecaudotransferenciasgr WHERE tipo_mov = '101' AND estado = 'S' ORDER BY id_recaudo DESC LIMIT 1")[0]['fecha'] ?? null;
        if ($latest !== null && $collection->date < substr((string) $latest, 0, 10)) {
            throw new InvalidRecaudoSgr(self::BEFORE_LATEST);
        }
        $resolved = $this->resolve($collection);
        $fiscalYear = preg_match('/^\d{4}$/', $fiscalYear) === 1 ? $fiscalYear : substr($collection->date, 0, 4);

        return $this->atomically(function () use ($collection, $resolved, $fiscalYear, $guard, $audit): int {
            $number = (int) (Query::select($this->connection, 'SELECT COALESCE(MAX(id_recaudo), 0) + 1 AS siguiente FROM tesorecaudotransferenciasgr FOR UPDATE')[0]['siguiente'] ?? 1);
            Query::execute(
                $this->connection,
                "INSERT INTO tesorecaudotransferenciasgr (id_recaudo, fecha, vigencia, banco, ncuentaban, concepto, detalleretencion, tercero, cc, valortotal, estado, tipo_mov, destino)
                 VALUES (?, ?, ?, ?, ?, ?, '', ?, ?, ?, 'S', ?, ?)",
                [
                    (string) $number, $collection->date, $fiscalYear, $resolved['bank']['holder'], $resolved['bank']['number'], $collection->storedConcept(),
                    $collection->thirdParty, $collection->costCenter, self::amount($collection->total()), self::MOVEMENT, $collection->destination,
                ],
            );
            foreach ($resolved['discounts'] as $discount) {
                Query::execute(
                    $this->connection,
                    "INSERT INTO tesorecaudotransferenciaretencionsgr (id_recaudo, descuento, valor, estado) VALUES (?, ?, ?, 'S')",
                    [(string) $number, $discount['id'], self::amount($discount['value'])],
                );
            }
            foreach ($collection->lines as $line) {
                Query::execute(
                    $this->connection,
                    'INSERT INTO tesorecaudotransferenciasgr_det (id_recaudo, ingreso, valor, estado, tipo_mov) VALUES (?, ?, ?, 0, ?)',
                    [(string) $number, $line['source'], self::amount($line['value']), self::MOVEMENT],
                );
            }
            $lines = RecaudoSgrAsiento::lines($resolved['bank']['account'], $resolved['source']['account'], $collection->thirdParty, $collection->costCenter, $resolved['discounts']);
            if ($lines !== []) {
                (new ComprobanteStore($this->connection))->create(self::VOUCHER_TYPE, $number, $collection->date, $collection->storedConcept(), $lines, CabeceraTotals::DebitCredit, $guard);
            }
            $this->audit($audit, $number, $collection, $resolved);

            return $number;
        });
    }

    /**
     * Whether Ver offers Anular: an active collection whose date the user may
     * still change (annul() checks the same again before writing).
     */
    public function canAnnul(string $status, string $date, string $userDocument): bool
    {
        return $status === 'S' && (new PeriodoCerrado($this->connection))->isOpenFor($userDocument, $date);
    }

    /**
     * @throws InvalidRecaudoSgr
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite
     */
    public function annul(int $number, WriteGuard $guard, AuditContext $audit): void
    {
        $stored = Query::select(
            $this->connection,
            "SELECT fecha, concepto, tercero, valortotal, estado FROM tesorecaudotransferenciasgr WHERE id_recaudo = ? AND tipo_mov = '101'",
            [(string) $number],
        )[0] ?? null;
        if ($stored === null) {
            throw new InvalidRecaudoSgr(sprintf(self::NOT_FOUND, $number));
        }
        if ($stored['estado'] !== 'S') {
            throw new InvalidRecaudoSgr(self::NOT_ACTIVE);
        }
        $guard->assertOpen([(string) $stored['fecha']]);

        $this->atomically(function () use ($number, $stored, $guard, $audit): void {
            $store = new ComprobanteStore($this->connection);
            $key = new ComprobanteKey(self::VOUCHER_TYPE, $number);
            if ($store->reader()->activeHeaderExists($key)) {
                $store->annul($key, $guard);
            }
            Query::execute($this->connection, "UPDATE tesorecaudotransferenciasgr SET estado = 'N' WHERE id_recaudo = ?", [(string) $number]);
            Query::execute($this->connection, "UPDATE tesorecaudotransferenciaretencionsgr SET estado = 'N' WHERE id_recaudo = ?", [(string) $number]);
            (new AuditLog($this->connection))->record(new AuditEntry(
                $audit,
                AuditAction::Annul,
                self::AUDIT_FUNCTION,
                (string) $number,
                new AuditDetail([
                    'Recaudo' => (string) $number,
                    'Fecha' => (string) $stored['fecha'],
                    'Concepto' => (string) $stored['concepto'],
                    'Contribuyente' => (string) $stored['tercero'],
                    'Valor' => number_format((float) $stored['valortotal'], 2),
                    'Estado' => 'Activo → Anulado',
                ]),
            ));
        });
    }

    /**
     * Reads every account the collection needs from its codes; nothing the
     * browser sent but the codes and the values is used.
     *
     * @return array{
     *     bank: array{number: string, account: string, account_name: string, holder: string, holder_name: string, type: string},
     *     source: array{code: string, name: string, account: string},
     *     discounts: list<array{id: string, label: string, value: float, parts: list<array{value: float, cause_account: string, sgr_account: string}>}>
     * }
     *
     * @throws InvalidRecaudoSgr
     */
    public function resolve(NuevoRecaudoSgr $collection): array
    {
        $bank = $this->catalog->bankAccount($collection->bankAccount) ?? throw new InvalidRecaudoSgr(sprintf(self::BANK_NOT_FOUND, $collection->bankAccount));
        $source = null;
        foreach ($collection->lines as $line) {
            $source = $this->catalog->source($line['source']) ?? throw new InvalidRecaudoSgr(sprintf(self::SOURCE_NOT_FOUND, $line['source']));
        }
        if ($source === null) {
            throw new InvalidRecaudoSgr(NuevoRecaudoSgr::NO_LINES);
        }

        $discounts = [];
        $accounts = $this->catalog->conceptAccounts();
        foreach ($collection->discounts as $discount) {
            $withholding = $this->catalog->withholding($discount['withholding'], $collection->destination)
                ?? throw new InvalidRecaudoSgr(sprintf(self::WITHHOLDING_NOT_FOUND, $discount['withholding']));
            $parts = [];
            try {
                // Las líneas del destino se reparten el descuento completo, que es solo de ese destino.
                foreach (Reparto::of($discount['value'], $withholding->percentages()) as $index => $value) {
                    if ($value > 0) {
                        $line = $withholding->lines[$index];
                        $parts[] = [
                            'value' => $value,
                            'cause_account' => $accounts->require($withholding, CuentasConcepto::CAUSATION, $line->causationConcept, $collection->costCenter, $collection->date, debit: false),
                            'sgr_account' => $accounts->require($withholding, CuentasConcepto::SGR, $line->sgrConcept, $collection->costCenter, $collection->date, debit: true),
                        ];
                    }
                }
            } catch (InvalidRetencionPago $e) {
                throw new InvalidRecaudoSgr($e->getMessage(), previous: $e);
            }
            if ($parts === []) {
                throw new InvalidRecaudoSgr(sprintf(self::NO_PERCENTAGE, $withholding->label()));
            }
            $discounts[] = ['id' => $withholding->id, 'label' => $withholding->label(), 'value' => $discount['value'], 'parts' => $parts];
        }
        if ($discounts !== [] && $source['account'] === '') {
            throw new InvalidRecaudoSgr(sprintf(self::SOURCE_WITHOUT_ACCOUNT, $source['code'].' - '.$source['name']));
        }

        return ['bank' => $bank, 'source' => $source, 'discounts' => $discounts];
    }

    /**
     * @param  array{bank: array{number: string, account: string}, source: array<string, string>, discounts: list<array{label: string, value: float}>}  $resolved
     */
    private function audit(AuditContext $audit, int $number, NuevoRecaudoSgr $collection, array $resolved): void
    {
        $sources = [];
        foreach ($collection->lines as $line) {
            $sources[$line['source']] ??= ($this->catalog->source($line['source'])['name'] ?? '');
        }
        (new AuditLog($this->connection))->record(new AuditEntry(
            $audit,
            AuditAction::Create,
            self::AUDIT_FUNCTION,
            (string) $number,
            new AuditDetail(
                [
                    'Recaudo' => (string) $number,
                    'Fecha' => $collection->date,
                    'Destino' => NuevoRecaudoSgr::DESTINATIONS[$collection->destination],
                    'Cuenta bancaria' => $resolved['bank']['number'].' ('.$resolved['bank']['account'].')',
                    'Contribuyente' => $collection->thirdParty,
                    'Centro de costo' => $collection->costCenter,
                    'Concepto' => $collection->storedConcept(),
                    'Valor' => number_format($collection->total(), 2),
                    'Retenciones' => number_format($collection->discountsTotal(), 2),
                ],
                ['Tipo', 'Código', 'Nombre', 'Valor'],
                [
                    ...array_map(fn (array $line): array => ['Ingreso', $line['source'], $sources[$line['source']], number_format($line['value'], 2)], $collection->lines),
                    ...array_map(fn (array $discount): array => ['Retención', '', $discount['label'], number_format($discount['value'], 2)], $resolved['discounts']),
                ],
            ),
        ));
    }

    private static function amount(float $value): string
    {
        $text = rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');

        return $text === '-0' ? '0' : $text;
    }

    /**
     * @template T
     *
     * @param  callable(): T  $write
     * @return T
     */
    private function atomically(callable $write): mixed
    {
        $this->connection->begin_transaction();
        try {
            $result = $write();
            $this->connection->commit();

            return $result;
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
