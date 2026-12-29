<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Formato;

use Illuminate\Database\Connection;

/**
 * The third party's columns as the DIAN workbooks write them.
 *
 * Kept legacy quirk: the text already comes as UTF-8 and the legacy export
 * converted it from ISO-8859-1 again, so accented letters reach the workbook
 * garbled ("Ñ" as "Ã‘").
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

    /** A column of `terceros`, garbled as the legacy export left it; '' when there is no third party. */
    public function cell(string $column): string
    {
        return self::legacy($this->row?->{$column} ?? '');
    }

    public static function legacy(mixed $value): string
    {
        return mb_convert_encoding((string) $value, 'UTF-8', 'ISO-8859-1');
    }
}
