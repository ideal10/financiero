<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use App\Query;
use mysqli;

/**
 * El cheque o la transferencia con que se paga un egreso: si se puede usar, y
 * lo que queda en la chequera (`tesocheques`, `tesochequeras`) y en
 * `tesoegresos_cheque` al usarlo o soltarlo. Lo usan los egresos y su cambio de
 * banco, dentro de su transacción.
 */
final class ChequesEgreso
{
    public const string CHEQUE_NOT_AVAILABLE = 'El cheque %s ya se usó o está anulado.';

    public const string CHEQUE_OF_ANOTHER = 'El cheque %s ya paga el egreso %d, de otro beneficiario.';

    public function __construct(private readonly mysqli $connection, private readonly EgresoCatalog $catalog)
    {
    }

    /**
     * Un mismo cheque puede pagar varias obligaciones de un beneficiario, pero
     * no las de dos.
     *
     * @throws InvalidEgreso
     */
    public function assertAvailable(FormaPago $payment, string $thirdParty): void
    {
        if ($payment->type !== FormaPago::CHEQUE) {
            return;
        }
        $others = $this->catalog->paymentsWithDocument($payment);
        foreach ($others as $other) {
            if ($other['third_party'] !== $thirdParty) {
                throw new InvalidEgreso(sprintf(self::CHEQUE_OF_ANOTHER, $payment->document, $other['number']));
            }
        }
        $status = Query::select($this->connection, 'SELECT estado FROM tesocheques WHERE cuentabancaria = ? AND cheque = ? LIMIT 1', [$payment->bankAccount, $payment->document])[0]['estado'] ?? 'S';
        if ($status !== 'S' && $others === []) {
            throw new InvalidEgreso(sprintf(self::CHEQUE_NOT_AVAILABLE, $payment->document));
        }
    }

    public function use(int $number, FormaPago $payment): void
    {
        if ($payment->type === FormaPago::CHEQUE) {
            $used = Query::execute($this->connection, "UPDATE tesocheques SET estado = 'P', destino = 'EGRESO', idcomp = ? WHERE cuentabancaria = ? AND cheque = ? AND estado = 'S'", [(string) $number, $payment->bankAccount, $payment->document]);
            // Con un cheque que ya paga otra obligación del beneficiario la chequera no avanza.
            if ($used > 0 || $this->catalog->paymentsWithDocument($payment) === []) {
                Query::execute($this->connection, "UPDATE tesochequeras SET consecutivo = consecutivo + 1 WHERE cuentabancaria = ? AND estado = 'S'", [$payment->bankAccount]);
            }
        }
        // El egreso puede volver a un documento que ya había usado.
        Query::execute($this->connection, 'DELETE FROM tesoegresos_cheque WHERE id_cheque = ? AND id_egreso = ?', [$payment->document, (string) $number]);
        Query::execute($this->connection, "INSERT INTO tesoegresos_cheque (id_cheque, id_egreso, estado, motivo) VALUES (?, ?, 'S', '')", [$payment->document, (string) $number]);
    }

    /**
     * Suelta el documento de un egreso que ya no lo usa: anulado, reversado o
     * pasado a otro banco.
     *
     * @param  string  $method  `tesoegresos.pago`
     * @param  string  $reason  por qué: "ANULADO"
     * @param  bool  $isReusable  si el cheque no se entregó y se puede volver a usar; si no, queda anulado
     * @return string qué pasó con el cheque, o '' si no se pagó con uno
     */
    public function release(int $number, string $method, string $bankAccount, string $document, string $reason, bool $isReusable = false): string
    {
        Query::execute($this->connection, "UPDATE tesoegresos_cheque SET estado = 'N', motivo = ? WHERE id_egreso = ?", [$reason, (string) $number]);
        if ($method !== FormaPago::CHEQUE) {
            return '';
        }

        // Si paga también otra obligación, sigue usado.
        $other = Query::select(
            $this->connection,
            "SELECT id_egreso FROM tesoegresos WHERE tipo_mov = '201' AND estado NOT IN ('N', 'R') AND pago = 'cheque' AND cuentabanco = ? AND cheque = ? LIMIT 1",
            [$bankAccount, $document],
        )[0]['id_egreso'] ?? null;
        if ($other !== null) {
            Query::execute($this->connection, 'UPDATE tesocheques SET idcomp = ? WHERE cuentabancaria = ? AND cheque = ?', [(int) $other, $bankAccount, $document]);

            return 'Sigue usado en el egreso '.(int) $other;
        }
        Query::execute(
            $this->connection,
            $isReusable
                ? "UPDATE tesocheques SET estado = 'S', destino = '', idcomp = '' WHERE cuentabancaria = ? AND cheque = ? AND destino = 'EGRESO' AND idcomp = ?"
                : "UPDATE tesocheques SET estado = 'N' WHERE cuentabancaria = ? AND cheque = ? AND destino = 'EGRESO' AND idcomp = ?",
            [$bankAccount, $document, (string) $number],
        );

        return $isReusable ? 'Usado → Disponible' : 'Usado → Anulado';
    }
}
