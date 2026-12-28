<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Tesoreria\Egreso\ChequesEgreso;
use Modules\Tesoreria\Egreso\FormaPago;
use Modules\Tesoreria\Egreso\InvalidEgreso;
use mysqli;
use Throwable;

/**
 * Cambia el banco de un documento. En una sola transacción: la fila del
 * documento, las líneas de su comprobante que estaban en la cuenta anterior, la
 * chequera si es un egreso, el historial y la auditoría.
 *
 * Bloquea la fila del documento antes de leerlo, así dos personas no pasan
 * juntas del tope de cambios ni una pisa lo que hizo la otra.
 */
final class CambioBancoRecorder
{
    public const string STALE = 'El documento cambió mientras lo tenía abierto: vuelva a cargarlo.';

    public const string NOTHING_CHANGED = 'No hay ningún cambio para guardar.';

    public const string ACCOUNT_NOT_ALLOWED = 'La cuenta bancaria no existe, no está activa o no sirve para este documento.';

    public const string ACCOUNT_WITHOUT_NUMBER = 'La cuenta no tiene número en el banco: complételo en las cuentas bancarias o elija otra.';

    public function __construct(
        private readonly mysqli $connection,
        private readonly DocumentoBancoRepository $documents,
        private readonly ChequesEgreso $cheques,
        private readonly SaldoContable $funds,
    ) {
    }

    /**
     * Por qué el usuario no le puede cambiar el banco, o vacío.
     */
    public function lockReason(DocumentoBanco $document, WriteGuard $guard): string
    {
        $reason = $document->lockReason();
        if ($reason !== '') {
            return $reason;
        }
        try {
            $guard->assertOpen([$document->date]);
        } catch (InvalidComprobanteWrite) {
            return 'su fecha está en un periodo cerrado';
        }

        return '';
    }

    /**
     * @return int cuántos cambios le quedan al documento
     *
     * @throws InvalidCambioBanco
     */
    public function record(TipoDocumento $type, SolicitudCambio $request, WriteGuard $guard, AuditContext $audit): int
    {
        $this->connection->begin_transaction();
        try {
            $remaining = $this->write($type, $request, $guard, $audit);
            $this->connection->commit();
        } catch (InvalidComprobanteWrite|InvalidEgreso $e) {
            $this->connection->rollback();

            throw new InvalidCambioBanco($e->getMessage());
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return $remaining;
    }

    private function write(TipoDocumento $type, SolicitudCambio $request, WriteGuard $guard, AuditContext $audit): int
    {
        $ficha = $type->ficha();
        $this->lock($ficha, $request->number);
        // El repositorio lee por otra conexión: con el bloqueo ya ve lo que confirmó quien guardó antes.
        $document = $this->documents->find($type, $request->number);
        if ($document === null) {
            throw new InvalidCambioBanco("No existe {$ficha->article} {$request->number}.");
        }
        $refusal = $this->lockReason($document, $guard);
        if ($refusal !== '') {
            throw new InvalidCambioBanco("No se puede cambiar el banco: {$refusal}.");
        }
        if ($request->version !== $document->version()) {
            throw new InvalidCambioBanco(self::STALE);
        }
        $account = $this->destination($document, $request);
        $isOtherAccount = $account->account !== $document->account;
        if (! $isOtherAccount && $document->storedAccount === $document->account && ! self::changesPayment($document, $request)) {
            throw new InvalidCambioBanco(self::NOTHING_CHANGED);
        }

        if ($ficha->isPayment && $isOtherAccount && $document->amount() > 0) {
            $refusal = $this->funds->refusalToSave($this->connection, [$account->account => $document->amount()], $document->date);
            if ($refusal !== '') {
                throw new InvalidCambioBanco($refusal);
            }
        }

        $payment = new FormaPago($request->method, $account->account, $account->number, $request->reference);
        $isOtherDocument = $type === TipoDocumento::Egreso
            && [$document->method, $document->accountNumber, $document->reference] !== [$request->method, $account->number, $request->reference];
        if ($isOtherDocument) {
            $this->cheques->assertAvailable($payment, $document->thirdParty);
        }
        $this->updateDocument($type, $request, $account);
        if ($isOtherDocument) {
            $this->cheques->release($document->number, $document->method, $document->accountNumber, $document->reference, 'CAMBIO DE BANCO');
            $this->cheques->use($document->number, $payment);
        }

        $movesLines = array_filter($document->entries, static fn (array $entry): bool => $entry['moves']) !== [];
        if ($movesLines) {
            (new ComprobanteStore($this->connection))->reassignLines(
                new ComprobanteKey($ficha->voucherType, $document->number),
                $document->account,
                $account->account,
                $guard,
                cheque: $ficha->isPayment ? $request->reference : null,
            );
        }
        $this->log($document, $request, $account, $guard->userDocument, $audit->recordedAt);
        (new AuditLog($this->connection))->record($this->auditEntry($document, $request, $account, $audit));

        return $document->remainingChanges() - 1;
    }

    private function lock(FichaDocumento $ficha, int $number): void
    {
        [$where, $values] = self::rowOf($ficha, $number);
        Query::select($this->connection, "SELECT {$ficha->key} FROM {$ficha->table} WHERE {$where} FOR UPDATE", $values);
    }

    /**
     * @throws InvalidCambioBanco
     */
    private function destination(DocumentoBanco $document, SolicitudCambio $request): CuentaDestino
    {
        foreach ($this->documents->accountsFor($document, $request->method) as $row) {
            if ($row['account'] !== $request->account) {
                continue;
            }
            if (trim($row['number']) === '' && $document->type->ficha()->bankNumber !== '') {
                throw new InvalidCambioBanco(self::ACCOUNT_WITHOUT_NUMBER);
            }

            return CuentaDestino::fromRow($row);
        }

        throw new InvalidCambioBanco(self::ACCOUNT_NOT_ALLOWED);
    }

    /**
     * Si cambia la forma de pago o su número. Un pago guardado sin ninguno de
     * los dos no cambia por escogerle la forma.
     */
    private static function changesPayment(DocumentoBanco $document, SolicitudCambio $request): bool
    {
        return $document->reference !== $request->reference || ($document->method !== $request->method && $document->method !== '');
    }

    private function updateDocument(TipoDocumento $type, SolicitudCambio $request, CuentaDestino $account): void
    {
        $ficha = $type->ficha();
        $columns = $type->columns($request, $account);
        [$where, $values] = self::rowOf($ficha, $request->number);
        $set = implode(', ', array_map(static fn (string $column): string => "{$column} = ?", array_keys($columns)));
        Query::execute($this->connection, "UPDATE {$ficha->table} SET {$set} WHERE {$where}", [...array_values($columns), ...$values]);
    }

    private function log(DocumentoBanco $document, SolicitudCambio $request, CuentaDestino $account, string $user, string $changedAt): void
    {
        $values = [
            $document->type->value, $document->number, count($document->changes) + 1, $changedAt, $user, $request->reason,
            $document->account, $account->account, $document->accountNumber, $account->number,
            $document->method, $request->method, $document->reference, $request->reference,
        ];
        Query::execute(
            $this->connection,
            'INSERT INTO '.HistorialRepository::TABLE.' (tipo, numero, orden, fecha, usuario, causa, cuenta_ant, cuenta_nueva, numero_ant, numero_nuevo, forma_ant, forma_nueva, referencia_ant, referencia_nueva)
             VALUES ('.implode(', ', array_fill(0, count($values), '?')).')',
            $values,
        );
    }

    private function auditEntry(DocumentoBanco $document, SolicitudCambio $request, CuentaDestino $account, AuditContext $audit): AuditEntry
    {
        $ficha = $document->type->ficha();
        $context = [
            $ficha->name => (string) $document->number,
            'Fecha del documento' => implode('/', array_reverse(explode('-', $document->date))),
            'Tercero' => trim($document->thirdParty.' - '.$document->thirdPartyName, ' -'),
            'Valor' => AuditDetail::amount($document->value),
            'Cambio' => (count($document->changes) + 1).' de '.DocumentoBanco::MAX_CHANGES,
            'Causa' => $request->reason,
        ];
        $rows = [
            ['Banco', $document->bankName, $account->holderName],
            ['Cuenta contable', $document->account, $account->account],
            ['No. cuenta bancaria', $document->accountNumber, $account->number],
        ];
        if ($document->storedAccount !== $document->account) {
            $rows[] = ['Cuenta contable del documento', $document->storedAccount, $account->account];
        }
        if ($document->method !== $request->method) {
            $rows[] = ['Forma', FormaPago::label($document->method, ''), $request->method === '' ? 'Banco' : FormaPago::label($request->method, '')];
        }
        if ($ficha->isPayment) {
            $rows[] = ['No. cheque / transferencia', $document->reference, $request->reference];
        }

        return new AuditEntry($audit, AuditAction::Edit, $ficha->auditFunction, (string) $document->number, new AuditDetail($context, ['Dato', 'Anterior', 'Nuevo'], $rows));
    }

    /**
     * @return array{0: string, 1: list<int|string>}
     */
    private static function rowOf(FichaDocumento $ficha, int $number): array
    {
        return $ficha->movement === null
            ? ["{$ficha->key} = ?", [$number]]
            : ["{$ficha->key} = ? AND {$ficha->movement[0]} = ?", [$number, $ficha->movement[1]]];
    }
}
