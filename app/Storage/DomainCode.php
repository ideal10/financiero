<?php

declare(strict_types=1);

namespace App\Storage;

use App\Tenancy;

/**
 * The legacy domain code of the entity being served. Clones hosting several
 * entities kept each one's files in a <code> folder or with a <code> suffix
 * (logos, signatures, bank statements), and the tenant registry keeps that
 * code as legacy_domain_code so the imported files are found where the
 * clone left them.
 */
final class DomainCode
{
    /**
     * The session's code (codigo_dominio, set by the legacy host lookup),
     * else the current tenant's, reduced to a safe path segment; null when
     * there is none.
     */
    public static function current(): ?string
    {
        $code = $_SESSION['codigo_dominio'] ?? null;

        if (($code === null || $code === '') && Tenancy::isEnabled()) {
            $code = Tenancy::current()['legacy_domain_code'];
        }

        $code = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $code);

        return $code === '' ? null : $code;
    }
}
