<?php

declare(strict_types=1);

namespace Modules\Tesoreria\TrasladoBancario;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Audit\AuditSnapshot;
use App\Query;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\Reflejo\TrasladoBancario\ContabilizacionTrasladoBancario;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use mysqli;
use Throwable;

/**
 * Guarda, cambia, anula y reversa los traslados bancarios: la cabecera
 * (`tesotraslados_cab`), sus líneas (`tesotraslados`) y su comprobante, tipo 10
 * con el número del traslado.
 *
 * Se conserva de la pantalla anterior, cada cosa con su prueba:
 * - el número es el mayor más uno, y la vigencia, el año de la fecha;
 * - la fecha no tiene que seguir el orden de los demás traslados;
 * - uno a otra entidad se guarda también en la base de ella, con su propio
 *   número y su comprobante, y cada uno anota el número del otro;
 * - anular o reversar cambia solo el de la entidad propia;
 * - reversar deja un movimiento 401 con el mismo número y un comprobante 2010.
 *
 * Cambia a propósito (docs/es/tesoreria/traslados-bancos.md): se puede editar el
 * que es entre cuentas propias; al anular quedan anuladas también las líneas; y
 * un SSF que otro traslado activo devuelve no se cambia sin anular ese primero.
 */
final class TrasladoRecorder
{
    public const string AUDIT_FUNCTION = 'Traslados bancarios';

    public const string NOT_ALLOWED = 'No es posible guardar: la fecha está en un periodo cerrado para usted.';

    public const string NOT_ALLOWED_TO_ANNUL = 'No es posible anular: la fecha está en un periodo cerrado para usted.';

    public const string NOT_ALLOWED_TO_REVERSE = 'No es posible reversar: la fecha está en un periodo cerrado para usted.';

    public const string NOT_ACTIVE = 'El traslado no está activo: no se puede cambiar.';

    public const string NOT_EDITABLE = 'Solo se puede editar un traslado entre cuentas de la misma entidad.';

    public const string REVERSAL_BEFORE = 'La fecha de la reversión no puede ser anterior a la del traslado.';

    public const string SHORT_REVERSAL_CONCEPT = 'Explique por qué se reversa, con más de 12 caracteres.';

    /** Los caracteres que debe pasar el concepto de una reversión, como antes. */
    public const int REVERSAL_CONCEPT_MINIMUM = 12;

    private const array LINE_COLUMNS = ['Tipo', 'Número o cuenta', 'Origen', 'Destino', 'Fondos', 'Valor'];

    private readonly ContabilizacionTraslado $accounting;

    public function __construct(
        private readonly mysqli $connection,
        private readonly TrasladoCatalog $catalog,
        private readonly TrasladoNetwork $network,
        private readonly SaldoContable $funds,
    ) {
        $this->accounting = new ContabilizacionTraslado($catalog);
    }

    /**
     * @param  string  $userName  quien lo registra, para la columna `user`
     * @return int el número del traslado
     *
     * @throws InvalidTraslado si la fecha está cerrada, falta una cuenta o el SSF ya se devolvió
     * @throws InvalidComprobanteWrite si un comprobante no se puede escribir
     */
    public function create(Traslado $transfer, WriteGuard $guard, AuditContext $audit, string $userName): int
    {
        self::assertOpen($guard, [$transfer->date], self::NOT_ALLOWED);

        return $transfer->isInternal()
            ? self::atomically($this->connection, fn (): int => $this->store($transfer, 0, $guard, $audit, $userName))
            : $this->createExternal($transfer, $guard, $audit, $userName);
    }

    /**
     * Cambia un traslado activo entre cuentas propias y vuelve a escribir sus
     * líneas y su comprobante. Conserva el número.
     *
     * @throws InvalidTraslado si no se puede cambiar, una de las fechas está cerrada o falta una cuenta
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function update(int $number, Traslado $transfer, WriteGuard $guard, AuditContext $audit): void
    {
        self::atomically($this->connection, function () use ($number, $transfer, $guard, $audit): void {
            $stored = $this->lockActive($number);
            self::assertOpen($guard, [$stored['date'], $transfer->date], self::NOT_ALLOWED);
            if (! $stored['is_internal'] || ! $transfer->isInternal()) {
                throw new InvalidTraslado(self::NOT_EDITABLE);
            }
            $this->assertReturns($transfer, $number);
            $voucherLines = $this->accounting->lines($transfer);
            self::assertFunds($this->funds->refusalToSave($this->connection, SaldoContable::outgoing($voucherLines), $transfer->date, self::voucher($number)));

            $before = $this->snapshot($number);
            Query::execute($this->connection, "UPDATE tesotraslados_cab SET fecha = ?, vigencia = ?, concepto = ? WHERE id_consignacion = ? AND medio_pago = '201'", [$transfer->date, substr($transfer->date, 0, 4), $transfer->concept, $number]);
            Query::execute($this->connection, 'DELETE FROM tesotraslados WHERE id_trasladocab = ?', [$number]);
            self::insertLines($this->connection, $number, $transfer);
            (new ComprobanteStore($this->connection))->rewrite(self::voucher($number), $transfer->date, $transfer->concept, $voucherLines, CabeceraTotals::DebitCredit, $guard);
            $after = $this->snapshot($number);

            $this->audit($audit, AuditAction::Edit, $number, AuditDetail::changes(['Traslado' => (string) $number], $before['fields'], $after['fields'], self::LINE_COLUMNS, $before['lines'], $after['lines']));
        });
    }

    /**
     * Anula un traslado activo con sus líneas y su comprobante, si lo tiene.
     *
     * @throws InvalidTraslado si no está activo, otro lo devuelve o su fecha está cerrada
     * @throws InvalidComprobanteWrite si el comprobante no se puede anular
     */
    public function annul(int $number, WriteGuard $guard, AuditContext $audit): void
    {
        self::atomically($this->connection, function () use ($number, $guard, $audit): void {
            $stored = $this->lockActive($number);
            self::assertOpen($guard, [$stored['date']], self::NOT_ALLOWED_TO_ANNUL);
            $saved = $this->snapshot($number);

            $store = new ComprobanteStore($this->connection);
            $hasVoucher = $store->reader()->activeHeaderExists(self::voucher($number));
            if ($hasVoucher) {
                $store->annul(self::voucher($number), $guard);
            }
            $this->changeStatus($number, 'N');

            $this->audit($audit, AuditAction::Annul, $number, new AuditDetail(['Traslado' => (string) $number] + $saved['fields'] + [
                'Estado' => 'Activo → Anulado',
                'Comprobante contable' => $hasVoucher ? 'Activo → Anulado' : 'No tenía uno activo',
            ]));
        });
    }

    /**
     * Reversa un traslado activo con otra fecha: el movimiento 401 y el
     * comprobante 2010, con los débitos y créditos del original al revés.
     *
     * @param  string  $date  Y-m-d
     *
     * @throws InvalidTraslado si no está activo, otro lo devuelve, la fecha no sirve o falta el concepto
     * @throws InvalidComprobanteWrite si no tiene un comprobante activo
     */
    public function reverse(int $number, string $date, string $concept, WriteGuard $guard, AuditContext $audit, string $userName): void
    {
        $date = Traslado::date(trim($date));
        $concept = Traslado::concept($concept);
        if (mb_strlen($concept) <= self::REVERSAL_CONCEPT_MINIMUM) {
            throw new InvalidTraslado(self::SHORT_REVERSAL_CONCEPT);
        }
        self::assertOpen($guard, [$date], self::NOT_ALLOWED_TO_REVERSE);

        self::atomically($this->connection, function () use ($number, $date, $concept, $guard, $audit, $userName): void {
            $stored = $this->lockActive($number);
            if ($date < $stored['date']) {
                throw new InvalidTraslado(self::REVERSAL_BEFORE);
            }
            $saved = $this->snapshot($number);
            $this->changeStatus($number, 'R');
            Query::execute(
                $this->connection,
                "INSERT INTO tesotraslados_cab (id_consignacion, id_comp, fecha, vigencia, estado, concepto, origen, medio_pago, id_destino, descripcion_rev, user) VALUES (?, ?, ?, ?, 'R', ?, ?, '401', 0, '', ?)",
                [$number, $stored['id_comp'], $date, $stored['fiscal_year'], $concept, $stored['origin'], $userName],
            );
            (new ComprobanteStore($this->connection))->addReversal(self::voucher($number), $date, $concept, CabeceraTotals::DebitCredit, $guard);

            $this->audit($audit, AuditAction::Reverse, $number, new AuditDetail(['Traslado' => (string) $number] + $saved['fields'] + [
                'Estado' => 'Activo → Reversado',
                'Fecha de la reversión' => $date,
                'Motivo' => $concept,
                'Comprobante de reversión' => self::voucher($number)->reversal()->type.' '.$number,
            ]));
        });
    }

    /**
     * Las líneas del comprobante que quedaría en la entidad propia, después de
     * revisar los SSF que devuelve y que la otra entidad pueda recibirlo. No
     * escribe nada.
     *
     * @param  int|null  $number  el traslado que se edita
     * @return list<\Modules\Contabilidad\Comprobante\ComprobanteLine>
     *
     * @throws InvalidTraslado
     */
    public function voucherLines(Traslado $transfer, ?int $number = null): array
    {
        $this->assertReturns($transfer, $number);
        $voucherLines = $this->accounting->lines($transfer);
        if (! $transfer->isInternal() && $transfer->lines !== []) {
            ContabilizacionTraslado::destinationLines($transfer, new TrasladoCatalog($this->network->connect($transfer->destinationCode)));
        }

        return $voucherLines;
    }

    /**
     * El traslado en las dos bases, cada una en su transacción. Primero se
     * confirma la de destino, como antes: las dos conexiones no se pueden
     * confirmar a la vez.
     */
    private function createExternal(Traslado $transfer, WriteGuard $guard, AuditContext $audit, string $userName): int
    {
        $destination = $this->network->connect($transfer->destinationCode);
        $destinationLines = ContabilizacionTraslado::destinationLines($transfer, new TrasladoCatalog($destination));

        return self::atomically($this->connection, fn (): int => self::atomically($destination, function () use ($transfer, $destination, $destinationLines, $guard, $audit, $userName): int {
            $destinationNumber = self::nextNumber($destination);
            $number = $this->store($transfer, $destinationNumber, $guard, $audit, $userName);

            $this->insertHeader($destination, $destinationNumber, $transfer, (string) $number, $userName);
            self::insertLines($destination, $destinationNumber, $transfer);
            (new ComprobanteStore($destination))->create(ContabilizacionTrasladoBancario::VOUCHER_TYPE, $destinationNumber, $transfer->date, $transfer->concept, $destinationLines, CabeceraTotals::DebitCredit, $guard);

            return $number;
        }));
    }

    /**
     * @param  int  $destinationNumber  el número en la otra entidad; 0 si es interno
     */
    private function store(Traslado $transfer, int $destinationNumber, WriteGuard $guard, AuditContext $audit, string $userName): int
    {
        $number = self::nextNumber($this->connection);
        $this->assertReturns($transfer, null);
        $voucherLines = $this->accounting->lines($transfer);
        self::assertFunds($this->funds->refusalToSave($this->connection, SaldoContable::outgoing($voucherLines), $transfer->date));

        $this->insertHeader($this->connection, $number, $transfer, $destinationNumber === 0 ? '' : (string) $destinationNumber, $userName);
        self::insertLines($this->connection, $number, $transfer);
        (new ComprobanteStore($this->connection))->create(ContabilizacionTrasladoBancario::VOUCHER_TYPE, $number, $transfer->date, $transfer->concept, $voucherLines, CabeceraTotals::DebitCredit, $guard);

        $saved = $this->snapshot($number);
        $this->audit($audit, AuditAction::Create, $number, new AuditDetail(['Traslado' => (string) $number] + $saved['fields'], self::LINE_COLUMNS, $saved['lines']));

        return $number;
    }

    /**
     * El mayor más uno. Bloquea la tabla hasta el final de la transacción, para
     * que dos personas que guardan a la vez no tomen el mismo.
     */
    private static function nextNumber(mysqli $connection): int
    {
        return (int) (Query::select($connection, 'SELECT MAX(id_consignacion) AS number FROM tesotraslados_cab FOR UPDATE')[0]['number'] ?? 0) + 1;
    }

    /**
     * @param  string  $counterpart  el número del mismo traslado en la otra entidad
     */
    private function insertHeader(mysqli $connection, int $number, Traslado $transfer, string $counterpart, string $userName): void
    {
        $voucherId = (int) (Query::select($connection, 'SELECT MAX(id_comp) AS number FROM tesotraslados_cab')[0]['number'] ?? 0) + 1;
        Query::execute(
            $connection,
            "INSERT INTO tesotraslados_cab (id_consignacion, id_comp, fecha, vigencia, estado, concepto, origen, medio_pago, id_destino, descripcion_rev, user) VALUES (?, ?, ?, ?, 'S', ?, ?, '201', ?, ?, ?)",
            [$number, $voucherId, $transfer->date, substr($transfer->date, 0, 4), $transfer->concept, $this->network->localCode(), (int) $transfer->destinationCode, $counterpart, $userName],
        );
    }

    private static function insertLines(mysqli $connection, int $number, Traslado $transfer): void
    {
        foreach ($transfer->lines as $line) {
            Query::execute(
                $connection,
                "INSERT INTO tesotraslados (id_trasladocab, fecha, ntransaccion, cco, ncuentaban1, tercero1, ccd, ncuentaban2, tercero2, valor, estado, tipo_traslado, destino_ext, tipo_mov, tipo_pago, trasladoSSF, idSSF) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'S', ?, ?, '201', ?, ?, ?)",
                [
                    $number, $transfer->date, $line->transaction, $line->originCostCenter, $line->origin['number'], $line->origin['holder'],
                    $line->destinationCostCenter, $line->destination['number'], $line->destination['holder'], (string) $line->value,
                    $transfer->isInternal() ? 'INT' : 'EXT', $transfer->destinationCode, $line->funds->paymentType(), $line->funds === Fondos::Devolucion ? 'S' : 'N', $line->returns,
                ],
            );
        }
    }

    private function changeStatus(int $number, string $status): void
    {
        Query::execute($this->connection, "UPDATE tesotraslados_cab SET estado = ? WHERE id_consignacion = ? AND medio_pago = '201'", [$status, $number]);
        Query::execute($this->connection, "UPDATE tesotraslados SET estado = ? WHERE id_trasladocab = ? AND tipo_mov = '201'", [$status, $number]);
    }

    /**
     * Bloquea un traslado activo que nadie devuelve.
     *
     * @return array{date: string, fiscal_year: string, id_comp: int, origin: string, is_internal: bool}
     *
     * @throws InvalidTraslado
     */
    private function lockActive(int $number): array
    {
        $row = Query::select($this->connection, "SELECT id_comp, fecha, vigencia, estado, origen FROM tesotraslados_cab WHERE id_consignacion = ? AND medio_pago = '201' FOR UPDATE", [$number])[0]
            ?? throw new InvalidTraslado("El traslado {$number} no existe.");
        if ($row['estado'] !== 'S') {
            throw new InvalidTraslado(self::NOT_ACTIVE);
        }
        $returnedBy = $this->catalog->returnedBy($number);
        if ($returnedBy !== null) {
            throw new InvalidTraslado("El traslado {$returnedBy} devuelve este: anule primero ese traslado.");
        }
        $types = array_column(Query::select($this->connection, 'SELECT DISTINCT tipo_traslado FROM tesotraslados WHERE id_trasladocab = ?', [$number]), 'tipo_traslado');

        return [
            'date' => (string) $row['fecha'],
            'fiscal_year' => (string) $row['vigencia'],
            'id_comp' => (int) $row['id_comp'],
            'origin' => (string) $row['origen'],
            'is_internal' => $types === ['INT'],
        ];
    }

    /**
     * Cada SSF que se devuelve debe seguir pendiente.
     *
     * @throws InvalidTraslado
     */
    private function assertReturns(Traslado $transfer, ?int $number): void
    {
        $returned = array_filter(array_map(static fn (TrasladoLine $line): int => $line->returns, $transfer->lines));
        if ($returned === []) {
            return;
        }
        $pending = array_column($this->catalog->pendingReturns($number), 'number');
        foreach ($returned as $ssf) {
            if ($ssf === $number || ! in_array($ssf, $pending, true)) {
                throw new InvalidTraslado("El traslado {$ssf} no es un SSF pendiente de devolver.");
            }
        }
    }

    /**
     * Lo que la auditoría muestra y compara: la cabecera, los traslados y el
     * comprobante.
     *
     * @return array{fields: array<string, string>, lines: list<list<string>>}
     */
    private function snapshot(int $number): array
    {
        $header = Query::select($this->connection, "SELECT fecha, concepto, id_destino, descripcion_rev FROM tesotraslados_cab WHERE id_consignacion = ? AND medio_pago = '201'", [$number])[0];
        $rows = Query::select($this->connection, 'SELECT ntransaccion, cco, ncuentaban1, ccd, ncuentaban2, valor, tipo_pago, trasladoSSF, idSSF, destino_ext FROM tesotraslados WHERE id_trasladocab = ? ORDER BY id_traslado', [$number]);
        $header['valor'] = round(array_sum(array_map('floatval', array_column($rows, 'valor'))), 2);

        $lines = [];
        foreach ($rows as $row) {
            $funds = Fondos::fromRow((string) $row['tipo_pago'], (string) $row['trasladoSSF']);
            $lines[] = [
                'Traslado', (string) $row['ntransaccion'],
                "{$row['ncuentaban1']} (CC {$row['cco']})", "{$row['ncuentaban2']} (CC {$row['ccd']})",
                $funds->label().($funds === Fondos::Devolucion ? " {$row['idSSF']}" : ''), AuditDetail::amount((float) $row['valor']),
            ];
        }
        foreach (Query::select($this->connection, 'SELECT cuenta, centrocosto, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? ORDER BY id_det', [ContabilizacionTrasladoBancario::VOUCHER_TYPE, $number]) as $row) {
            foreach (['valdebito' => 'Débito', 'valcredito' => 'Crédito'] as $column => $side) {
                if ((float) $row[$column] !== 0.0) {
                    $lines[] = [$side, (string) $row['cuenta'], "CC {$row['centrocosto']}", '', '', AuditDetail::amount((float) $row[$column])];
                }
            }
        }

        $fields = AuditSnapshot::fields($header, ['fecha' => 'Fecha', 'concepto' => 'Concepto', 'valor' => 'Valor']);
        $destination = (string) ($rows[0]['destino_ext'] ?? '');
        if ($destination !== '') {
            $fields['Entidad de destino'] = $this->network->label($destination);
            $fields['Número en la otra entidad'] = (string) $header['descripcion_rev'];
        }

        return ['fields' => $fields, 'lines' => $lines];
    }

    private function audit(AuditContext $audit, AuditAction $action, int $number, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, (string) $number, $detail));
    }

    private static function voucher(int $number): ComprobanteKey
    {
        return new ComprobanteKey(ContabilizacionTrasladoBancario::VOUCHER_TYPE, $number);
    }

    /**
     * @throws InvalidTraslado si la cuenta de la que sale no tiene saldo contable
     */
    private static function assertFunds(string $refusal): void
    {
        if ($refusal !== '') {
            throw new InvalidTraslado($refusal);
        }
    }

    /**
     * @param  list<string>  $dates
     *
     * @throws InvalidTraslado
     */
    private static function assertOpen(WriteGuard $guard, array $dates, string $refusal): void
    {
        try {
            $guard->assertOpen($dates);
        } catch (InvalidComprobanteWrite) {
            throw new InvalidTraslado($refusal);
        }
    }

    /**
     * @template T
     *
     * @param  callable(): T  $write
     * @return T
     */
    private static function atomically(mysqli $connection, callable $write): mixed
    {
        $connection->begin_transaction();
        try {
            $result = $write();
            $connection->commit();

            return $result;
        } catch (Throwable $e) {
            $connection->rollback();

            throw $e;
        }
    }
}
