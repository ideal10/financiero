<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Reflejo\TrasladoBancario;

use App\Database;
use App\Query;
use App\TenantNetwork;
use Closure;
use mysqli;

/**
 * Reads a bank transfer as cont-trasladosreflejar.php did: the header and
 * lines from the current database; the cost center, bank account and third
 * party names of each line from the database of the network member the
 * transfer left from (the destination's names from the current database
 * when the line names no external destination); and the accounts the
 * voucher needs from the current database.
 */
final class TrasladoBancarioRepository
{
    /** @var Closure(array<string, string>): list<array<string, mixed>> */
    private readonly Closure $members;

    /** @var Closure(string, string): mysqli */
    private readonly Closure $connect;

    /**
     * @param  (Closure(array<string, string>): list<array<string, mixed>>)|null  $members  the network members matching some filters (TenantNetwork::members)
     * @param  (Closure(string, string): mysqli)|null  $connect  a connection to a member's database and user (Database::mysqli)
     */
    public function __construct(private readonly mysqli $connection, ?Closure $members = null, ?Closure $connect = null)
    {
        $this->members = $members ?? TenantNetwork::members(...);
        $this->connect = $connect ?? static fn (string $database, string $user): mysqli => Database::mysqli($database, $user);
    }

    /**
     * The lowest and highest transfer numbers, null when there are none.
     *
     * @return array{min: int|null, max: int|null}
     */
    public function range(): array
    {
        $row = Query::select($this->connection, 'SELECT MAX(id_consignacion) AS maximum, MIN(id_consignacion) AS minimum FROM tesotraslados_cab')[0] ?? [];

        return [
            'min' => isset($row['minimum']) ? (int) $row['minimum'] : null,
            'max' => isset($row['maximum']) ? (int) $row['maximum'] : null,
        ];
    }

    public function find(int $number): ?TrasladoBancario
    {
        $header = Query::select($this->connection, 'SELECT fecha, concepto, origen, estado FROM tesotraslados_cab WHERE id_consignacion = ?', [$number])[0] ?? null;
        if ($header === null) {
            return null;
        }

        $originCode = (string) $header['origen'];
        $origin = $this->member($originCode);
        $originDatabase = (string) ($origin['base'] ?? '');
        $originConnection = $originDatabase === '' ? $this->connection : ($this->connect)($originDatabase, (string) ($origin['usuario'] ?? ''));

        $lines = [];
        $rows = Query::select(
            $this->connection,
            'SELECT tipo_traslado, destino_ext, ntransaccion, cco, ncuentaban1, tercero1, ccd, ncuentaban2, tercero2, valor FROM tesotraslados WHERE id_trasladocab = ?',
            [$number],
        );
        foreach ($rows as $row) {
            $destinationCode = (string) $row['destino_ext'];
            $destinationConnection = $destinationCode !== '' ? $originConnection : $this->connection;
            $lines[] = new TrasladoBancarioLine(
                type: (string) $row['tipo_traslado'],
                destinationCode: $destinationCode,
                destinationName: (string) ($this->member($destinationCode)['nombre'] ?? ''),
                transaction: (string) $row['ntransaccion'],
                originCostCenter: (string) $row['cco'],
                originCostCenterName: $this->costCenterName($originConnection, (string) $row['cco']),
                originBankNumber: (string) $row['ncuentaban1'],
                originAccount: $this->bankAccount($originConnection, (string) $row['ncuentaban1']),
                originThirdParty: (string) $row['tercero1'],
                originThirdPartyName: $this->thirdPartyName($originConnection, (string) $row['tercero1']),
                destinationCostCenter: (string) $row['ccd'],
                destinationCostCenterName: $this->costCenterName($destinationConnection, (string) $row['ccd']),
                destinationBankNumber: (string) $row['ncuentaban2'],
                destinationAccount: $this->bankAccount($originConnection, (string) $row['ncuentaban2']),
                destinationThirdParty: (string) $row['tercero2'],
                destinationThirdPartyName: $this->thirdPartyName($destinationConnection, (string) $row['tercero2']),
                value: (float) $row['valor'],
                localDestinationAccount: $this->bankAccount($this->connection, (string) $row['ncuentaban2']),
                originEquityAccount: $this->equityAccount((string) $row['cco']),
                destinationEquityAccount: $this->equityAccount((string) $row['ccd']),
            );
        }

        return new TrasladoBancario(
            number: $number,
            date: (string) $header['fecha'],
            concept: (string) $header['concepto'],
            status: (string) $header['estado'],
            originCode: $originCode,
            originName: (string) ($origin['nombre'] ?? ''),
            localCode: (string) (($this->members)(['type' => 'internal'])[0]['codigo'] ?? ''),
            transferAccount: $this->transferAccount(),
            lines: $lines,
        );
    }

    /**
     * The treasury transfer account: the last active parameters row's.
     */
    private function transferAccount(): string
    {
        $rows = Query::select($this->connection, "SELECT cuentatraslado FROM tesoparametros WHERE estado = 'S'");

        return $rows === [] ? '' : (string) $rows[array_key_last($rows)]['cuentatraslado'];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function member(string $code): ?array
    {
        return ($this->members)(['code' => $code])[0] ?? null;
    }

    private function costCenterName(mysqli $connection, string $costCenter): string
    {
        return (string) (Query::select($connection, "SELECT nombre FROM centrocosto WHERE estado = 'S' AND id_cc = ?", [$costCenter])[0]['nombre'] ?? '');
    }

    private function bankAccount(mysqli $connection, string $bankNumber): string
    {
        return (string) (Query::select($connection, 'SELECT cuenta FROM tesobancosctas WHERE ncuentaban = ?', [$bankNumber])[0]['cuenta'] ?? '');
    }

    private function thirdPartyName(mysqli $connection, string $document): string
    {
        return (string) (Query::select($connection, 'SELECT razonsocial FROM terceros WHERE cedulanit = ?', [$document])[0]['razonsocial'] ?? '');
    }

    /**
     * buscarcuentapatrimonio() (funciones.inc): the cost center's equity
     * account in the current database, whatever its status.
     */
    private function equityAccount(string $costCenter): string
    {
        return (string) (Query::select($this->connection, 'SELECT cuenta_patrimonio FROM centrocosto WHERE id_cc = ?', [$costCenter])[0]['cuenta_patrimonio'] ?? '');
    }
}
