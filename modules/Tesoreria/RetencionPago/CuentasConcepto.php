<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

use App\Query;
use Closure;
use Illuminate\Database\ConnectionInterface;
use mysqli;

/**
 * La cuenta contable vigente de un concepto de tesorería
 * (`conceptoscontables_det`, módulo 4) en un centro de costo y una fecha: la
 * de la parametrización activa más reciente que empezó ese día o antes.
 *
 * getConceptoDet() no miraba la fecha (su condición siempre se cumplía) y
 * tomaba la más nueva aunque empezara después del documento.
 */
final class CuentasConcepto
{
    public const string INCOME = 'RI';

    public const string CAUSATION = 'RE';

    public const string SGR = 'SR';

    public const array NAMES = [self::INCOME => 'de ingreso', self::CAUSATION => 'de causación', self::SGR => 'SGR'];

    /** @var array<string, list<array{account: string, debit: bool, credit: bool}>> */
    private array $read = [];

    /**
     * @param  Closure(string, list<string>): list<array<string, mixed>>  $select
     */
    public function __construct(private readonly Closure $select)
    {
    }

    public static function forMysqli(mysqli $connection): self
    {
        return new self(static fn (string $sql, array $bindings): array => Query::select($connection, $sql, $bindings));
    }

    public static function forConnection(ConnectionInterface $db): self
    {
        return new self(static fn (string $sql, array $bindings): array => array_map(
            static fn (object $row): array => (array) $row,
            $db->select($sql, $bindings),
        ));
    }

    /**
     * La cuenta marcada para ese lado (débito o crédito). Si el concepto solo
     * tiene cuentas del otro lado, la vigente de ellas, salvo que se pida
     * estricta. '' cuando no hay.
     *
     * @param  string  $type  INCOME, CAUSATION o SGR
     * @param  string  $date  Y-m-d
     */
    public function find(string $type, string $concept, string $costCenter, string $date, bool $debit, bool $strict = false): string
    {
        $rows = $concept === '' ? [] : $this->rows($type, $concept, $costCenter, $date);
        foreach ($rows as $row) {
            if ($debit ? $row['debit'] : $row['credit']) {
                return $row['account'];
            }
        }

        return $strict ? '' : ($rows[0]['account'] ?? '');
    }

    /**
     * Como find(), pero no acepta que falte.
     *
     * @throws InvalidRetencionPago con la retención, el concepto, el centro de costo y la fecha
     */
    public function require(RetencionDefinicion $withholding, string $type, string $concept, string $costCenter, string $date, bool $debit, bool $strict = false): string
    {
        $account = $this->find($type, $concept, $costCenter, $date, $debit, $strict);
        if ($account !== '') {
            return $account;
        }

        throw new InvalidRetencionPago(sprintf(
            'La retención %s no se puede contabilizar: %s. Corríjalo en Contabilidad (conceptos contables) o en Tesorería › Recursos › Retenciones Pagos.',
            $withholding->label(),
            $concept === ''
                ? 'no tiene concepto '.self::NAMES[$type]
                : sprintf(
                    'el concepto %s %s no tiene cuenta contable%s vigente al %s en el centro de costo %s',
                    self::NAMES[$type],
                    $concept,
                    $strict ? ($debit ? ' débito' : ' crédito') : '',
                    implode('/', array_reverse(explode('-', $date))),
                    $costCenter,
                ),
        ));
    }

    /**
     * Las cuentas activas del concepto hasta la fecha, la más reciente primero.
     *
     * @return list<array{account: string, debit: bool, credit: bool}>
     */
    private function rows(string $type, string $concept, string $costCenter, string $date): array
    {
        return $this->read["{$type}|{$concept}|{$costCenter}|{$date}"] ??= array_map(
            static fn (array $row): array => ['account' => (string) $row['cuenta'], 'debit' => $row['debito'] === 'S', 'credit' => $row['credito'] === 'S'],
            ($this->select)(
                "SELECT cuenta, debito, credito FROM conceptoscontables_det
                  WHERE estado = 'S' AND modulo = '4' AND tipo = ? AND codigo = ? AND cc = ? AND cuenta <> '' AND fechainicial <= ?
                  ORDER BY fechainicial DESC, id_det DESC",
                [$type, $concept, $costCenter, $date],
            ),
        );
    }
}
