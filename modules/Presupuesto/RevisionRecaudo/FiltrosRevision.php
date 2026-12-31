<?php

declare(strict_types=1);

namespace Modules\Presupuesto\RevisionRecaudo;

use DateTimeImmutable;

/**
 * Los filtros: `fecha_inicial` y `fecha_final` (las del recaudo), `origen` (una
 * clave de OrigenRecaudo, o vacío) y `estado` (POR_REVISAR, TODOS o un
 * EstadoRevision). El origen y el estado escogen los documentos que se listan;
 * el resumen por origen es siempre de todo el periodo.
 */
final readonly class FiltrosRevision
{
    public const string POR_REVISAR = 'revisar';

    public const string TODOS = 'todos';

    public function __construct(
        public string $fechaInicial,
        public string $fechaFinal,
        public string $origen = '',
        public string $estado = self::POR_REVISAR,
    ) {
    }

    /**
     * @param  array<string, mixed>  $entrada
     *
     * @throws InvalidRevisionRecaudo
     */
    public static function desde(array $entrada): self
    {
        $texto = static fn (string $clave): string => is_string($entrada[$clave] ?? null) ? trim($entrada[$clave]) : '';
        $inicial = $texto('fecha_inicial');
        $final = $texto('fecha_final');
        $estado = $texto('estado') === '' ? self::POR_REVISAR : $texto('estado');
        if (! self::esFecha($inicial) || ! self::esFecha($final)) {
            throw new InvalidRevisionRecaudo('Escoja la fecha inicial y la final.');
        }
        if ($final < $inicial) {
            throw new InvalidRevisionRecaudo('La fecha final es anterior a la inicial.');
        }
        if ($texto('origen') !== '' && ! isset(OrigenRecaudo::nombres()[$texto('origen')])) {
            throw new InvalidRevisionRecaudo('El origen del recaudo no existe.');
        }
        if (! in_array($estado, [self::POR_REVISAR, self::TODOS], true) && EstadoRevision::tryFrom($estado) === null) {
            throw new InvalidRevisionRecaudo('El estado de la revisión no existe.');
        }

        return new self($inicial, $final, $texto('origen'), $estado);
    }

    /** @return list<string> los años de las dos fechas, los que lee la ejecución de ingresos */
    public function vigencias(): array
    {
        return array_values(array_unique([substr($this->fechaInicial, 0, 4), substr($this->fechaFinal, 0, 4)]));
    }

    public function incluye(RecaudoRevisado $recaudo): bool
    {
        return ($this->origen === '' || $this->origen === $recaudo->origen) && match ($this->estado) {
            self::TODOS => true,
            self::POR_REVISAR => $recaudo->estado()->porRevisar(),
            default => $recaudo->estado()->value === $this->estado,
        };
    }

    public function descripcion(): string
    {
        $mostrar = static fn (string $fecha): string => implode('/', array_reverse(explode('-', $fecha)));

        return implode(' · ', [
            'Del '.$mostrar($this->fechaInicial).' al '.$mostrar($this->fechaFinal),
            OrigenRecaudo::nombres()[$this->origen] ?? 'Todos los recaudos',
            match ($this->estado) {
                self::TODOS => 'Todos los estados',
                self::POR_REVISAR => 'Solo lo que hay que revisar',
                default => EstadoRevision::from($this->estado)->etiqueta(),
            },
        ]);
    }

    private static function esFecha(string $valor): bool
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        return $fecha !== false && $fecha->format('Y-m-d') === $valor;
    }
}
