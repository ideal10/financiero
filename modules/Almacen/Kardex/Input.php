<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

use App\Search\SearchInput;

/**
 * Lee lo que envían los formularios del kardex, o dice qué le falta.
 */
final readonly class Input
{
    private SearchInput $read;

    /**
     * @param  array<array-key, mixed>  $input
     */
    public function __construct(private array $input)
    {
        $this->read = new SearchInput($input);
    }

    /**
     * Sin espacios de más; '' si no llegó.
     */
    public function text(string $key, int $max = 1000): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $this->read->text($key)));
        if (mb_strlen($text) > $max) {
            throw new InvalidKardex("Hay un texto de más de {$max} caracteres.");
        }

        return $text;
    }

    /**
     * @param  string  $name  con su artículo: "el nombre"
     *
     * @throws InvalidKardex si está vacío
     */
    public function required(string $key, string $name, int $max): string
    {
        $text = $this->text($key, $max);

        return $text !== '' ? $text : throw new InvalidKardex("Escriba {$name}.");
    }

    public function id(string $key): ?int
    {
        return $this->read->number($key) ?: null;
    }

    public function flag(string $key): bool
    {
        return in_array($this->read->text($key), ['1', 'true', 'S'], true);
    }

    /**
     * Una fecha que existe, o ''.
     */
    public function date(string $key): string
    {
        $date = $this->read->date($key);

        return $date !== '' && checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4)) ? $date : '';
    }

    /**
     * @param  array<string, string>  $options  valor => nombre
     *
     * @throws InvalidKardex si no es una de ellas
     */
    public function choice(string $key, array $options, string $message): string
    {
        $value = $this->read->choice($key, $options);

        return $value !== '' ? $value : throw new InvalidKardex($message);
    }

    /**
     * Un número sin signo, en la escala de Cifras; 0 si no llegó.
     *
     * @param  int  $decimals  los que admite
     *
     * @throws InvalidKardex
     */
    public function number(string $key, string $name, int $scale, int $decimals): int
    {
        $text = str_replace(',', '', $this->read->text($key));
        if ($text === '') {
            return 0;
        }
        if (preg_match('/^(\d{1,12})(?:\.(\d+))?$/', $text, $parts) !== 1) {
            throw new InvalidKardex("No es un número válido: {$name}.");
        }
        if (strlen(rtrim($parts[2] ?? '', '0')) > $decimals) {
            throw new InvalidKardex($decimals === 0 ? "Va sin decimales: {$name}." : "Admite hasta {$decimals} decimales: {$name}.");
        }

        return (int) round((float) $text * $scale);
    }

    /**
     * Las filas de un campo en JSON.
     *
     * @return list<self>
     */
    public function rows(string $key): array
    {
        $rows = json_decode($this->read->text($key), true);

        return array_map(static fn (array $row): self => new self($row), array_values(array_filter(is_array($rows) ? $rows : [], is_array(...))));
    }

    /**
     * @return list<string>
     */
    public function words(string $key): array
    {
        return array_values(array_filter(explode(',', $this->read->text($key))));
    }
}
