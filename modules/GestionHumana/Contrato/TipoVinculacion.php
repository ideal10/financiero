<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

/**
 * Qué clase de servidor es la persona de un contrato: de eso dependen sus
 * prestaciones. No es la "vinculación" del presupuesto (hum_contratos_ptto), que
 * dice si el cargo es temporal o permanente.
 */
enum TipoVinculacion: string
{
    case PorDefinir = '';
    case EmpleadoPublico = 'empleado_publico';
    case TrabajadorOficial = 'trabajador_oficial';
    case EleccionPopular = 'eleccion_popular';
    case Pensionado = 'pensionado';
    case Aprendiz = 'aprendiz';

    public function nombre(): string
    {
        return match ($this) {
            self::PorDefinir => 'Por definir',
            self::EmpleadoPublico => 'Empleado público',
            self::TrabajadorOficial => 'Trabajador oficial',
            self::EleccionPopular => 'Elección popular',
            self::Pensionado => 'Pensionado',
            self::Aprendiz => 'Aprendiz',
        };
    }

    public function ayuda(): string
    {
        return match ($this) {
            self::PorDefinir => 'Escoja el tipo: de él dependen las prestaciones.',
            self::EmpleadoPublico => 'Lo nombra la entidad, sea de carrera, provisional o de libre nombramiento.',
            self::TrabajadorOficial => 'Trabaja en la construcción o el sostenimiento de obras públicas. Además de la ley, lo rigen su contrato y la convención.',
            self::EleccionPopular => 'Lo eligen los ciudadanos, como al alcalde.',
            self::Pensionado => 'Recibe una mesada que paga la entidad.',
            self::Aprendiz => 'Tiene contrato de aprendizaje y recibe un apoyo de sostenimiento.',
        };
    }

    /** @throws InvalidContrato si no está en la lista */
    public static function leer(string $valor): self
    {
        return self::tryFrom($valor) ?? throw new InvalidContrato('Escoja un tipo de vinculación de la lista.');
    }

    /**
     * Los tipos de contrato que admite. Solo el trabajador oficial y el aprendiz tienen
     * contrato de trabajo; un contrato por definir conserva el que tenga.
     *
     * @return non-empty-list<TipoContrato>
     */
    public function contratos(): array
    {
        return match ($this) {
            self::PorDefinir => TipoContrato::cases(),
            self::TrabajadorOficial => [TipoContrato::Indefinido, TipoContrato::Fijo],
            self::Aprendiz => [TipoContrato::Aprendizaje],
            self::EmpleadoPublico, self::EleccionPopular, self::Pensionado => [TipoContrato::NoAplica],
        };
    }

    /** El tipo de contrato para mostrar: el guardado, o "No aplica" si no hay contrato de trabajo. */
    public function contrato(int $guardado): TipoContrato
    {
        return $this->contratos() === [TipoContrato::NoAplica] ? TipoContrato::NoAplica : TipoContrato::tryFrom($guardado) ?? TipoContrato::NoAplica;
    }

    /** Si hay contrato de trabajo, con su horario, obligaciones y cláusulas. */
    public function tieneContrato(): bool
    {
        return $this === self::TrabajadorOficial || $this === self::Aprendiz;
    }

    /** @return list<string> las vinculaciones en las que el tipo de contrato guardado significa algo */
    public static function conContrato(): array
    {
        return array_values(array_map(static fn (self $tipo): string => $tipo->value, array_filter(self::cases(), static fn (self $tipo): bool => $tipo->contratos() !== [TipoContrato::NoAplica])));
    }

    /** @return list<array{codigo: string, nombre: string, ayuda: string, contratos: list<array{codigo: int, nombre: string, ayuda: string}>}> en el orden de la lista */
    public static function opciones(): array
    {
        return array_map(static fn (self $tipo): array => [
            'codigo' => $tipo->value,
            'nombre' => $tipo->nombre(),
            'ayuda' => $tipo->ayuda(),
            'contratos' => array_map(static fn (TipoContrato $contrato): array => ['codigo' => $contrato->value, 'nombre' => $contrato->nombre(), 'ayuda' => $contrato->ayuda()], $tipo->contratos()),
        ], self::cases());
    }
}
