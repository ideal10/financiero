<?php

declare(strict_types=1);

namespace App\Search;

/**
 * Lee lo que envían los filtros de las pantallas Buscar
 * (Vistas/Templates/Buscar/filtros.php y assets/js/utils/buscador.js) y
 * descarta lo que no sirve: una fecha mal escrita queda vacía. La usan los
 * `…Search::fromInput()` de cada módulo.
 */
final readonly class SearchInput
{
    public const int PER_PAGE = 25;

    private const int MAX_PER_PAGE = 1000;

    /**
     * @param  array<array-key, mixed>  $input
     */
    public function __construct(private array $input)
    {
    }

    public function text(string $key): string
    {
        return is_scalar($this->input[$key] ?? null) ? trim((string) $this->input[$key]) : '';
    }

    /**
     * Los valores escogidos en un filtro de selección múltiple ("clave[]"), sin
     * vacíos ni repetidos. Un solo valor suelto también vale.
     *
     * @return list<string>
     */
    public function texts(string $key): array
    {
        $values = array_map(static fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : '', (array) ($this->input[$key] ?? []));

        return array_values(array_unique(array_filter($values, static fn (string $value): bool => $value !== '')));
    }

    /**
     * Una fecha Y-m-d, o ''.
     */
    public function date(string $key): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->text($key)) === 1 ? $this->text($key) : '';
    }

    /**
     * El número exacto de un documento, o null si no se escribió uno.
     */
    public function number(string $key): ?int
    {
        return ctype_digit($this->text($key)) ? (int) $this->text($key) : null;
    }

    /**
     * Un valor sin sus comas de miles, como texto para no perder decimales, o null.
     */
    public function amount(string $key): ?string
    {
        $value = str_replace(',', '', $this->text($key));

        return preg_match('/^\d+(\.\d*)?$/', $value) === 1 ? $value : null;
    }

    /**
     * Una de las opciones ofrecidas, o ''.
     *
     * @param  array<array-key, string>  $options  valor => nombre
     */
    public function choice(string $key, array $options): string
    {
        return isset($options[$this->text($key)]) ? $this->text($key) : '';
    }

    public function page(): int
    {
        return max(1, (int) $this->text('pagina'));
    }

    /**
     * Las filas por página; null, si viene vacío, las trae todas.
     */
    public function perPage(): ?int
    {
        $perPage = $this->text('por_pagina');
        if ($perPage === '') {
            return null;
        }

        return (int) $perPage >= 1 && (int) $perPage <= self::MAX_PER_PAGE ? (int) $perPage : self::PER_PAGE;
    }
}
