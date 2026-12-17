<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

/**
 * Reads what the voucher screens' script posts, under the legacy key names
 * it sends.
 */
final class ComprobanteScreenRequest
{
    /**
     * The voucher lines posted as JSON in `items`. Anything but a JSON list
     * gives no lines, as the legacy update read it.
     *
     * @return list<ComprobanteLine>
     */
    public static function lines(string $items): array
    {
        $decoded = json_decode($items, true);
        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_map(
            fn (mixed $item): ComprobanteLine => new ComprobanteLine(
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
     * The picker's page size and page. "Todo" posts an empty page size, which
     * shows every match on one page (null); a missing or invalid page is the
     * first.
     *
     * @param  array<string, mixed>  $post
     * @return array{per_page: int|null, page: int}
     */
    public static function pickerPage(array $post): array
    {
        $perPage = $post['limite_pagina'] ?? '';
        $page = $post['pagina_actual'] ?? '';

        return [
            'per_page' => is_numeric($perPage) && (int) $perPage > 0 ? (int) $perPage : null,
            'page' => is_numeric($page) ? (int) $page : 1,
        ];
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
