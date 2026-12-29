<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria\FormatoF01;

use App\Database;
use App\TenantNetwork;
use mysqli;

/**
 * The databases the F01 adds up: the members of the entity's network named
 * Administración central or Regalías. The names are matched as the legacy
 * page did; with no member by those names the report is empty.
 */
final class RedF01
{
    private const array NAMES = ['ADMINISTRACIÓN CENTRAL', 'ADMINISTRACION CENTRAL', 'REGALIAS'];

    /**
     * @param  list<array{base: string, usuario: string, nombre: string}>  $members
     * @return list<array{base: string, usuario: string, nombre: string}>
     */
    public static function members(array $members): array
    {
        return array_values(array_filter(
            $members,
            static fn (array $member): bool => in_array(mb_strtoupper(trim($member['nombre'])), self::NAMES, true),
        ));
    }

    /**
     * @return list<mysqli>
     */
    public static function ledgers(): array
    {
        return array_map(
            static fn (array $member): mysqli => Database::mysqli($member['base'] ?: null, $member['usuario'] ?: null),
            self::members(TenantNetwork::members()),
        );
    }
}
