<?php

declare(strict_types=1);

namespace Modules\Contabilidad\BalancePrueba;

use App\Database;
use App\TenantNetwork;
use Closure;
use InvalidArgumentException;
use mysqli;

/**
 * Where a trial balance reads its vouchers from, as the Balance de Prueba
 * screen offered it: the entity's own ledger (the network's internal member),
 * Agregado (every member in the accounting consolidation, added up) or
 * Externo (one external member of the consolidation).
 */
final readonly class BalancePruebaSource
{
    public const string ENTITY = 'entidad';

    public const string AGGREGATE = 'agregado';

    public const string EXTERNAL = 'externo';

    /**
     * @param  list<Closure(): mysqli>  $ledgers  each opens a new connection to one of the
     *                                           databases, so the calculator can query them
     *                                           side by side
     * @param  bool  $aggregate  whether the ledgers' amounts are added up (Agregado)
     */
    private function __construct(public array $ledgers, public bool $aggregate)
    {
    }

    /**
     * @param  string  $scope  one of ENTITY, AGGREGATE or EXTERNAL
     * @param  string  $externalCode  the network code of the external member, for EXTERNAL
     *
     * @throws InvalidArgumentException when the scope is unknown or the external member is not in the network
     */
    public static function resolve(string $scope, string $externalCode = ''): self
    {
        return match ($scope) {
            self::ENTITY => new self([self::entityLedger()], false),
            self::AGGREGATE => new self(array_map(
                fn (array $member): Closure => self::ledger($member['base'], $member['usuario']),
                TenantNetwork::members(['in_accounting_consolidation' => true]),
            ), true),
            self::EXTERNAL => new self([self::externalLedger($externalCode)], false),
            default => throw new InvalidArgumentException("Unknown trial balance source: {$scope}"),
        };
    }

    /**
     * The external members the Externo option offers.
     *
     * @return list<array{code: string, name: string}>
     */
    public static function externalEntities(): array
    {
        return array_map(
            fn (array $member): array => ['code' => $member['codigo'], 'name' => $member['nombre']],
            TenantNetwork::members(['type' => 'external', 'in_accounting_consolidation' => true]),
        );
    }

    /**
     * The network's internal member, or the current tenant's own database
     * when the network has none.
     */
    private static function entityLedger(): Closure
    {
        $central = TenantNetwork::members(['type' => 'internal'])[0] ?? null;

        return $central === null || $central['base'] === ''
            ? self::ledger(null, null)
            : self::ledger($central['base'], $central['usuario'] !== '' ? $central['usuario'] : null);
    }

    private static function externalLedger(string $code): Closure
    {
        foreach (TenantNetwork::members(['type' => 'external', 'in_accounting_consolidation' => true]) as $member) {
            if ($member['codigo'] === $code) {
                return self::ledger($member['base'], $member['usuario']);
            }
        }

        throw new InvalidArgumentException("The entity {$code} is not an external member of the accounting consolidation.");
    }

    /**
     * Opens a connection of its own to the database each time it is called
     * (not a persistent one, as a report opens several at once).
     *
     * @return Closure(): mysqli
     */
    private static function ledger(?string $database, ?string $username): Closure
    {
        return fn (): mysqli => Database::mysqli($database, $username, persistent: false);
    }
}
