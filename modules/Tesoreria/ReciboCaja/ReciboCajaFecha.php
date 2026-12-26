<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use App\Audit\AuditContext;
use App\Audit\AuditLog;
use App\Query;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\CambioBanco\TipoRecibo;
use mysqli;
use Throwable;

/**
 * La fecha de un recibo de caja: no puede ser anterior a la de su liquidación,
 * ni al crearlo ni al cambiarla desde Ver.
 *
 * Cambiarla mueve el recibo, su comprobante (tipo 5) y la nota que tenía la
 * fecha del recibo. Las cuentas, los rubros y la vigencia quedan como estaban;
 * por eso solo se mueve dentro del mismo año. AMS no guarda esta fecha.
 */
final readonly class ReciboCajaFecha
{
    public function __construct(
        private mysqli $connection,
        private PeriodoCerrado $closedPeriod,
    ) {
    }

    /**
     * @param  string  $settlementDate  Y-m-d; vacía o 0000-00-00 si no se conoce, que no limita
     *
     * @throws InvalidReciboCaja si la fecha es anterior a la de la liquidación
     */
    public static function assertNotBefore(string $settlement, string $settlementDate, string $date): void
    {
        if ($date < $settlementDate) {
            throw new InvalidReciboCaja("La fecha del recibo no puede ser anterior a la de la liquidación {$settlement} (".self::display($settlementDate).').');
        }
    }

    /**
     * Lo que necesita Ver: por qué este usuario no puede cambiar la fecha ('' si
     * puede), entre qué fechas la puede poner y el recibo anterior, para el aviso
     * (ReciboCajaAvisoFecha).
     *
     * @param  string  $user  el documento del usuario (`$_SESSION['cedulausu']`)
     * @return array{refusal: string, min: string, max: string, last: array{number: int, date: string}|null}
     */
    public function limits(int $number, string $user): array
    {
        $row = $this->stored($number);
        $refusal = $this->refusalOf($number, $row, $user);
        if ($row === null || $refusal !== '') {
            return ['refusal' => $refusal, 'min' => '', 'max' => '', 'last' => null];
        }
        $year = substr((string) $row['fecha'], 0, 4);

        return ['refusal' => '', 'min' => max("{$year}-01-01", $this->settlementDate($row)), 'max' => "{$year}-12-31", 'last' => (new ReciboCajaAvisoFecha($this->connection))->last($number)];
    }

    /**
     * @param  string  $date  Y-m-d
     * @param  string  $user  el documento del usuario, para el periodo cerrado
     * @param  int|null  $acceptedNotice  el recibo del aviso que aceptó (ReciboCajaAvisoFecha)
     *
     * @throws InvalidReciboCaja con el motivo, si no se cambió nada
     */
    public function change(int $number, string $date, string $user, AuditContext $audit, ?int $acceptedNotice = null): void
    {
        if (! ReciboCaja::isDate($date)) {
            throw new InvalidReciboCaja('La fecha no es válida.');
        }

        $this->connection->begin_transaction();
        try {
            $row = $this->stored($number, ' FOR UPDATE');
            $refusal = $this->refusalOf($number, $row, $user);
            if ($row === null || $refusal !== '') {
                throw new InvalidReciboCaja($refusal);
            }
            $stored = (string) $row['fecha'];
            $this->assertAllowed($row, $stored, $date, $user);
            $dateNotice = (new ReciboCajaAvisoFecha($this->connection))->answer($date, $acceptedNotice, $number);

            $key = new ComprobanteKey(ContabilizacionContext::VOUCHER_TYPE, $number);
            $store = new ComprobanteStore($this->connection);
            $voucher = $store->reader()->activeHeader($key);
            if ($voucher !== null) {
                try {
                    $store->updateHeader($key, $date, $voucher->concept, WriteGuard::forUser($this->closedPeriod, $user));
                } catch (InvalidComprobanteWrite $e) {
                    throw new InvalidReciboCaja($e->getMessage());
                }
            }
            Query::execute($this->connection, 'UPDATE tesoreciboscaja SET fecha = ? WHERE id_recibos = ?', [$date, (string) $number]);
            Query::execute(
                $this->connection,
                "UPDATE teso_notasrevelaciones SET fecha = ? WHERE modulo = 'teso' AND tipo_documento = '5' AND numero_documento = ? AND fecha = ?",
                [$date, (string) $number, $stored],
            );
            (new AuditLog($this->connection))->record(ReciboCajaAudit::dateChanged($audit, $number, $row, $date, $voucher?->date, $dateNotice));
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $row
     *
     * @throws InvalidReciboCaja
     */
    private function assertAllowed(array $row, string $stored, string $date, string $user): void
    {
        if ($date === $stored) {
            throw new InvalidReciboCaja('El recibo ya tiene esa fecha.');
        }
        if (substr($date, 0, 4) !== substr($stored, 0, 4)) {
            throw new InvalidReciboCaja('La fecha tiene que ser del mismo año ('.substr($stored, 0, 4).'): los rubros y el comprobante son de esa vigencia. Para pasarlo a otro año, anúlelo y haga otro.');
        }
        self::assertNotBefore((string) (int) $row['id_recaudo'], $this->settlementDate($row), $date);
        if (! $this->closedPeriod->isOpenFor($user, $date)) {
            throw new InvalidReciboCaja('La fecha '.self::display($date).' está en un periodo cerrado.');
        }
    }

    /**
     * @param  array<string, mixed>|null  $row
     */
    private function refusalOf(int $number, ?array $row, string $user): string
    {
        return match (true) {
            $row === null => "El recibo {$number} no existe.",
            isset(ReciboCajaDetail::VOID_STATUSES[(string) $row['estado']]) => "El recibo {$number} ya está ".ReciboCajaDetail::VOID_STATUSES[(string) $row['estado']].'.',
            ! $this->closedPeriod->isOpenFor($user, (string) $row['fecha']) => "La fecha del recibo {$number} no se puede cambiar: está en un periodo cerrado.",
            // Su liquidación es el número del abono o del acuerdo, no una factura con la que comparar.
            $this->isAgreementReceipt($number) => "La fecha del recibo {$number} no se puede cambiar: es de un acuerdo de pago de predial.",
            default => '',
        };
    }

    /**
     * @return array<string, mixed>|null
     */
    private function stored(int $number, string $lock = ''): ?array
    {
        return Query::select(
            $this->connection,
            "SELECT fecha, CAST(id_recaudo AS CHAR) AS id_recaudo, tipo, estado, descripcion, valor FROM tesoreciboscaja WHERE id_recibos = ?{$lock}",
            [(string) $number],
        )[0] ?? null;
    }

    /**
     * La fecha de lo que recaudó, vacía si ya no existe.
     *
     * @param  array<string, mixed>  $row
     */
    private function settlementDate(array $row): string
    {
        $sql = match (TipoRecibo::tryFrom((string) $row['tipo'])) {
            TipoRecibo::PropertyTax => 'SELECT fecha FROM tesoliquidapredial WHERE idpredial = ?',
            // La reversión (401) es otra fila con el mismo número.
            TipoRecibo::IndustryAndCommerce => "SELECT fecha FROM tesoindustria WHERE id_industria = ? AND tipo_mov = '201'",
            TipoRecibo::Other => 'SELECT fecha FROM tesorecaudos WHERE id_recaudo = ?',
            null => null,
        };

        return $sql === null ? '' : (string) (Query::select($this->connection, $sql, [(string) (int) $row['id_recaudo']])[0]['fecha'] ?? '');
    }

    private function isAgreementReceipt(int $number): bool
    {
        return Query::select(
            $this->connection,
            'SELECT 1 FROM tesoabono WHERE recibo = ? AND tipomovimiento = ? UNION SELECT 1 FROM tesoacuerdopredial WHERE FIND_IN_SET(?, recibo) > 0 LIMIT 1',
            [(string) $number, ReciboCajaAnnulment::AGREEMENT_PAYMENT_MOVEMENT, (string) $number],
        ) !== [];
    }

    private static function display(string $date): string
    {
        return implode('/', array_reverse(explode('-', $date)));
    }
}
