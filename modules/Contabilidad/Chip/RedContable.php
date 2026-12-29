<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip;

use App\Database;
use App\TenantNetwork;
use Closure;
use mysqli;
use mysqli_result;
use mysqli_sql_exception;
use RuntimeException;

/**
 * The databases of the entity's network a CHIP report adds up, each read in
 * turn. Every report takes the members of the accounting consolidation except
 * Razonabilidad and Recíprocas acumuladas, which take the whole network, as
 * the legacy screens did.
 */
final class RedContable
{
    /** @var array<int, mysqli> */
    private array $open = [];

    /**
     * @param  list<Closure(): mysqli>  $members  each opens the connection of one database
     */
    public function __construct(private readonly array $members)
    {
    }

    public static function consolidation(): self
    {
        return self::of(TenantNetwork::members(['in_accounting_consolidation' => true]));
    }

    public static function all(): self
    {
        return self::of(TenantNetwork::members());
    }

    /**
     * One connection per member, in the network's order.
     *
     * @return iterable<mysqli>
     */
    public function connections(): iterable
    {
        foreach ($this->members as $index => $open) {
            yield $this->open[$index] ??= $open();
        }
    }

    /**
     * The query's rows of every member, one member after the other.
     *
     * @param  list<scalar>  $params
     * @return iterable<array<string, string|null>>
     */
    public function rows(string $sql, array $params = []): iterable
    {
        foreach ($this->connections() as $connection) {
            yield from self::result($connection, $sql, $params)->fetch_all(MYSQLI_ASSOC);
        }
    }

    /**
     * A query of one member. A base that cannot answer stops the report: the
     * legacy screens left it out and showed figures without it.
     *
     * @param  list<scalar>  $params
     *
     * @throws InvalidChip
     */
    public static function result(mysqli $connection, string $sql, array $params = []): mysqli_result
    {
        try {
            $result = $connection->execute_query($sql, $params);
        } catch (mysqli_sql_exception) {
            $result = false;
        }

        return $result instanceof mysqli_result
            ? $result
            : throw new InvalidChip('No fue posible leer los movimientos de una base de datos de la red.');
    }

    /**
     * @param  list<array{base: string, usuario: string}>  $members
     */
    private static function of(array $members): self
    {
        return new self(array_map(
            static fn (array $member): Closure => static function () use ($member): mysqli {
                try {
                    return Database::mysqli($member['base'] ?: null, $member['usuario'] ?: null);
                } catch (RuntimeException) {
                    throw new InvalidChip("No fue posible conectarse a la base de datos {$member['base']} de la red.");
                }
            },
            $members,
        ));
    }
}
