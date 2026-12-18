<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

/**
 * The filters of Buscar: the text the legacy screen filtered by as it was
 * typed (part of the code or of the name, case ignored) and, new, the
 * state. The legacy screen listed every withholding; so does this one, the
 * filters only narrow the list and the Excel.
 */
final readonly class RetencionPagoSearch
{
    public const array STATES = ['' => 'Todos', 'S' => 'Activos', 'N' => 'Inactivos'];

    public function __construct(
        public string $text = '',
        public string $status = '',
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  texto, estado ('', S or N)
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        return new self($text('texto'), array_key_exists($text('estado'), self::STATES) ? $text('estado') : '');
    }

    /**
     * @param  array{code: string, name: string, status: string}  $row
     */
    public function matches(array $row): bool
    {
        if ($this->status === 'S' && $row['status'] !== 'S' || $this->status === 'N' && $row['status'] === 'S') {
            return false;
        }
        $text = mb_strtolower($this->text);

        return $text === '' || str_contains(mb_strtolower($row['name']), $text) || str_contains(mb_strtolower($row['code']), $text);
    }

    public function label(): string
    {
        $parts = array_filter([
            $this->text !== '' ? 'Texto: '.$this->text : '',
            $this->status !== '' ? 'Estado: '.self::STATES[$this->status] : '',
        ]);

        return $parts === [] ? 'Sin filtros' : implode('   ·   ', $parts);
    }
}
