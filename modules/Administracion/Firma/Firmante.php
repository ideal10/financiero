<?php

declare(strict_types=1);

namespace Modules\Administracion\Firma;

use Modules\Administracion\Fecha;
use Modules\Administracion\Texto;

/**
 * Quién firma un documento, con qué cargo y entre qué fechas. El mismo usuario
 * puede estar varias veces.
 */
final readonly class Firmante
{
    private const int ROLE_LENGTH = 200;

    public function __construct(public int $userId, public string $role, public string $from, public string $to, public int $order)
    {
    }

    /**
     * @param  array<array-key, mixed>  $input  usuario, cargo, desde, hasta y orden
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        return new self((int) $text('usuario'), Texto::clean($input['cargo'] ?? ''), $text('desde'), $text('hasta'), (int) $text('orden'));
    }

    /**
     * Qué impide guardarlo, o ''.
     */
    public function problem(): string
    {
        return match (true) {
            ! Fecha::isValid($this->from) || ! Fecha::isValid($this->to) => 'escriba desde y hasta cuándo firma.',
            mb_strlen($this->role) > self::ROLE_LENGTH => 'el cargo admite hasta '.self::ROLE_LENGTH.' caracteres.',
            default => '',
        };
    }

    /**
     * @return array{usuario: int, cargo: string, fecha_inicial: string, fecha_final: string, orden: int}
     */
    public function toRow(): array
    {
        return ['usuario' => $this->userId, 'cargo' => $this->role, 'fecha_inicial' => $this->from, 'fecha_final' => $this->to, 'orden' => $this->order];
    }
}
