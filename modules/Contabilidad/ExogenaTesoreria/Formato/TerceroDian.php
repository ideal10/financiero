<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Formato;

use Illuminate\Database\Connection;

/**
 * The third party's columns as the DIAN workbooks write them.
 */
final readonly class TerceroDian
{
    private function __construct(private ?object $row)
    {
    }

    public static function find(Connection $db, string $document): self
    {
        return new self($db->selectOne('SELECT * FROM terceros WHERE cedulanit = ?', [$document]));
    }

    public static function fromRow(?object $row): self
    {
        return new self($row);
    }

    /** A column of `terceros`; '' when there is no third party. */
    public function cell(string $column): string
    {
        return (string) ($this->row?->{$column} ?? '');
    }
}
