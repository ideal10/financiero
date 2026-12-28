<?php

declare(strict_types=1);

/** Stand-ins for the functions of Librerias/core/Helpers.php the audit writer calls. */
function getConexion(): object
{
    return new class () {
        /** @param list<mixed> $values */
        public function insert(string $sql, array $values): int
        {
            $GLOBALS['auditInserts'][] = $values;

            return 1;
        }
    };
}

function getRealIP(): string
{
    return '10.0.0.1';
}
