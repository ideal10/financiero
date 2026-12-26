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
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\RetencionPago\CuentasConcepto;
use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use Modules\Tesoreria\RetencionPago\Reparto;
use mysqli;
use Throwable;

/**
 * Guarda y anula los recaudos por transferencia SGR como lo hacían
 * teso-recaudotransferenciasgr.php (movimiento 101) y su buscador:
 * - la cabecera en `tesorecaudotransferenciasgr`: estado S, la vigencia del
 *   usuario, el titular en `banco` y su número en `ncuentaban`, el concepto en
 *   strtoupper() y `detalleretencion` vacío;
 * - una fila de `tesorecaudotransferenciasgr_det` por ingreso (su `estado` es
 *   un número: la 'S' que mandaba la página quedaba en 0);
 * - una fila de `tesorecaudotransferenciaretencionsgr` por retención;
 * - si hay retenciones, el comprobante 46 con el número del recaudo
 *   (RecaudoSgrAsiento). Sin ellas no hay comprobante;
 * - al anular, el comprobante anulado y todo en N.
 *
 * Se conserva a propósito, cada cosa con su prueba: la fecha no puede ser
 * anterior a la del último recaudo activo; y se acredita la cuenta de la fuente
 * del último ingreso, aunque haya varias.
 *
 * Cambia a propósito (docs/es/tesoreria/recaudo-transferencia-sgr.md): el
 * número se toma al guardar; las cuentas las lee el servidor y no se guarda si
 * falta alguna; el contribuyente tiene que existir; solo se anulan los activos
 * de un periodo abierto; y todo queda en la auditoría.
 */
final class RecaudoSgrRecorder
{
    public const int VOUCHER_TYPE = 46;

    public const string MOVEMENT = '101';

    public const string AUDIT_FUNCTION = 'Recaudo transferencia SGR';

    public const string BEFORE_LATEST = 'La fecha no puede ser anterior a la del recaudo %s (%s).';

    public const string BANK_NOT_FOUND = 'La cuenta bancaria con la cuenta contable %s no existe o no está activa.';

    public const string THIRD_PARTY_NOT_FOUND = 'El contribuyente %s no existe en terceros.';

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
        $refusal = $this->dateRefusal($collection->date);
        if ($refusal !== '') {
            throw new InvalidRecaudoSgr($refusal);
        }
        if ($this->catalog->thirdPartyName($collection->thirdParty) === '') {
            throw new InvalidRecaudoSgr(sprintf(self::THIRD_PARTY_NOT_FOUND, $collection->thirdParty));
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
            $lines = self::entries($collection, $resolved);
            if ($lines !== []) {
                (new ComprobanteStore($this->connection))->create(self::VOUCHER_TYPE, $number, $collection->date, $collection->storedConcept(), $lines, CabeceraTotals::DebitCredit, $guard);
            }
            $this->audit($audit, $number, $collection, $resolved);

            return $number;
        });
    }

    /**
     * Por qué la fecha no sirve, o vacío: no puede ser anterior a la del último
     * recaudo activo, sea del año que sea.
     */
    public function dateRefusal(string $date): string
    {
        $latest = Query::select($this->connection, "SELECT id_recaudo, fecha FROM tesorecaudotransferenciasgr WHERE tipo_mov = '101' AND estado = 'S' ORDER BY id_recaudo DESC LIMIT 1")[0] ?? null;

        return $latest !== null && $date < (string) $latest['fecha']
            ? sprintf(self::BEFORE_LATEST, $latest['id_recaudo'], implode('/', array_reverse(explode('-', (string) $latest['fecha']))))
            : '';
    }

    /**
     * Las retenciones que se ofrecen para el destino, cada una con el motivo
     * por el que no se podría contabilizar en ese centro de costo y fecha.
     *
     * @return list<array{id: string, code: string, name: string, issue: string}>
     */
    public function withholdings(string $destination, string $costCenter, string $date): array
    {
        $accounts = $this->catalog->conceptAccounts();

        return array_map(function (array $withholding) use ($destination, $costCenter, $date, $accounts): array {
            try {
                // El valor no importa: con cualquiera se leen todas sus cuentas.
                $this->discount(['withholding' => $withholding['id'], 'value' => 1000000.0], $destination, $costCenter, $date, $accounts);
            } catch (InvalidRecaudoSgr $e) {
                return $withholding + ['issue' => $e->getMessage()];
            }

            return $withholding + ['issue' => ''];
        }, $this->catalog->withholdings($destination));
    }

    /**
     * Las líneas del comprobante que quedaría; ninguna mientras falte la
     * cuenta, un ingreso, una retención, la fecha o el centro de costo. No
     * escribe nada.
     *
     * @return list<ComprobanteLine>
     *
     * @throws InvalidRecaudoSgr si algo no se puede contabilizar
     */
    public function voucherLines(NuevoRecaudoSgr $collection): array
    {
        if (in_array('', [$collection->date, $collection->bankAccount, $collection->costCenter, $collection->destination], true) || $collection->lines === [] || $collection->discounts === []) {
            return [];
        }

        return self::entries($collection, $this->resolve($collection));
    }

    /**
     * Si Ver ofrece Anular: está activo y su fecha en un periodo que el
     * usuario tenga abierto (annul() lo revisa otra vez).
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
     * Lee de sus códigos todas las cuentas que necesita el recaudo.
     *
     * @return array{
     *     bank: array{number: string, account: string, account_name: string, holder: string, holder_name: string, type: string},
     *     source: array{code: string, name: string, account: string},
     *     discounts: list<array{id: string, label: string, value: float, parts: list<array{value: float, cause_account: string, sgr_account: string}>}>
     * }
     *
     * @throws InvalidRecaudoSgr
     */
    private function resolve(NuevoRecaudoSgr $collection): array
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
            $discounts[] = $this->discount($discount, $collection->destination, $collection->costCenter, $collection->date, $accounts);
        }
        if ($discounts !== [] && $source['account'] === '') {
            throw new InvalidRecaudoSgr(sprintf(self::SOURCE_WITHOUT_ACCOUNT, $source['code'].' - '.$source['name']));
        }

        return ['bank' => $bank, 'source' => $source, 'discounts' => $discounts];
    }

    /**
     * Una retención con las cuentas de cada una de sus líneas del destino y la
     * parte del valor que le toca.
     *
     * @param  array{withholding: string, value: float}  $discount
     * @return array{id: string, label: string, value: float, parts: list<array{value: float, cause_account: string, sgr_account: string}>}
     *
     * @throws InvalidRecaudoSgr
     */
    private function discount(array $discount, string $destination, string $costCenter, string $date, CuentasConcepto $accounts): array
    {
        $withholding = $this->catalog->withholding($discount['withholding'], $destination)
            ?? throw new InvalidRecaudoSgr(sprintf(self::WITHHOLDING_NOT_FOUND, $discount['withholding']));
        $parts = [];
        try {
            // Las líneas del destino se reparten el descuento completo, que es solo de ese destino.
            foreach (Reparto::of($discount['value'], $withholding->percentages()) as $index => $value) {
                if ($value > 0) {
                    $line = $withholding->lines[$index];
                    $parts[] = [
                        'value' => $value,
                        'cause_account' => $accounts->require($withholding, CuentasConcepto::CAUSATION, $line->causationConcept, $costCenter, $date, debit: false),
                        'sgr_account' => $accounts->require($withholding, CuentasConcepto::SGR, $line->sgrConcept, $costCenter, $date, debit: true),
                    ];
                }
            }
        } catch (InvalidRetencionPago $e) {
            throw new InvalidRecaudoSgr($e->getMessage(), previous: $e);
        }
        if ($parts === []) {
            throw new InvalidRecaudoSgr(sprintf(self::NO_PERCENTAGE, $withholding->label()));
        }

        return ['id' => $withholding->id, 'label' => $withholding->label(), 'value' => $discount['value'], 'parts' => $parts];
    }

    /**
     * @param  array{bank: array{account: string}, source: array{account: string}, discounts: list<array{label: string, parts: list<array{value: float, cause_account: string, sgr_account: string}>}>}  $resolved
     * @return list<ComprobanteLine>
     */
    private static function entries(NuevoRecaudoSgr $collection, array $resolved): array
    {
        return RecaudoSgrAsiento::lines($resolved['bank']['account'], $resolved['source']['account'], $collection->thirdParty, $collection->costCenter, $resolved['discounts']);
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
