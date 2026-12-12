<?php

declare(strict_types=1);

namespace App\Accounting\Voucher;

use InvalidArgumentException;

/**
 * Reads what the voucher screens' script posts, under the legacy key names
 * it sends.
 */
final class VoucherScreenRequest
{
    /**
     * The voucher lines posted as JSON in `items`. Anything but a JSON list
     * gives no lines, as the legacy update read it.
     *
     * @return list<VoucherLine>
     */
    public static function lines(string $items): array
    {
        $decoded = json_decode($items, true);
        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_map(
            fn (mixed $item): VoucherLine => new VoucherLine(
                self::text($item, 'numero_cuenta'),
                self::text($item, 'documento'),
                self::text($item, 'centro_costo'),
                self::text($item, 'detalle'),
                self::text($item, 'valor_debito'),
                self::text($item, 'valor_credito'),
            ),
            $decoded,
        ));
    }

    /**
     * The picker's page size and page. "Todo" posts an empty page size,
     * which the legacy search never answered either.
     *
     * @param  array<string, mixed>  $post
     * @return array{per_page: int, page: int}
     *
     * @throws InvalidArgumentException when either is not a number
     */
    public static function pickerPage(array $post): array
    {
        $perPage = $post['limite_pagina'] ?? '';
        $page = $post['pagina_actual'] ?? '';
        if (! is_numeric($perPage) || ! is_numeric($page)) {
            throw new InvalidArgumentException('The page size and page must be numbers.');
        }

        return ['per_page' => (int) $perPage, 'page' => (int) $page];
    }

    /**
     * A posted value as text; numbers keep every digit.
     */
    private static function text(mixed $item, string $key): string
    {
        $value = is_array($item) ? ($item[$key] ?? '') : '';

        return match (true) {
            is_float($value) => (string) json_encode($value),
            is_scalar($value) => (string) $value,
            default => '',
        };
    }
}
