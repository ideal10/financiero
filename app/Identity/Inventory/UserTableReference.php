<?php

declare(strict_types=1);

namespace App\Identity\Inventory;

/**
 * One PHP statement whose SQL strings reference the legacy `usuarios` table.
 */
final readonly class UserTableReference
{
    /**
     * @param  string  $path  path relative to the scanned root, with `/` separators
     * @param  int  $line  line of the first string literal of the statement
     * @param  list<string>  $columns  `usuarios` columns named in the statement, `*` for SELECT *
     */
    public function __construct(
        public string $path,
        public int $line,
        public UserTableAccess $access,
        public array $columns,
    ) {
    }
}
