<?php

declare(strict_types=1);

namespace Modules\Planeacion\BancoProyectos;

/**
 * En qué va un proyecto del banco. La base guarda `estado` (S o N) y la marca
 * `inscrito`: sin inscribir no se puede solicitar ni certificar.
 */
enum EstadoProyecto: string
{
    case SinInscribir = 'P';
    case Inscrito = 'I';
    case Anulado = 'N';

    public static function de(string $guardado, bool $inscrito): self
    {
        return match (true) {
            $guardado !== 'S' => self::Anulado,
            $inscrito => self::Inscrito,
            default => self::SinInscribir,
        };
    }

    public function nombre(): string
    {
        return match ($this) {
            self::SinInscribir => 'Por inscribir',
            self::Inscrito => 'Inscrito',
            self::Anulado => 'Anulado',
        };
    }

    /**
     * @return array<string, string>  valor => nombre
     */
    public static function nombres(): array
    {
        return array_column(array_map(static fn (self $estado): array => [$estado->value, $estado->nombre()], self::cases()), 1, 0);
    }
}
