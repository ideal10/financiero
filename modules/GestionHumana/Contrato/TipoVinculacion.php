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

    /** hum_contratos.tipo de un contrato de aprendizaje. */
    private const int CONTRATO_APRENDIZ = 4;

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

    /**
     * Lee lo que manda el formulario.
     *
     * @param  int  $tipoContrato  hum_contratos.tipo
     *
     * @throws InvalidContrato si el tipo no existe o no va con el contrato
     */
    public static function leer(string $valor, int $tipoContrato): self
    {
        $tipo = self::tryFrom($valor) ?? throw new InvalidContrato('Escoja un tipo de vinculación de la lista.');
        if ($tipoContrato === self::CONTRATO_APRENDIZ && $tipo !== self::Aprendiz && $tipo !== self::PorDefinir) {
            throw new InvalidContrato('El contrato es de aprendizaje: el tipo de vinculación debe ser Aprendiz.');
        }

        return $tipo;
    }

    /** @return list<array{codigo: string, nombre: string, ayuda: string}> en el orden de la lista */
    public static function opciones(): array
    {
        return array_map(static fn (self $tipo): array => ['codigo' => $tipo->value, 'nombre' => $tipo->nombre(), 'ayuda' => $tipo->ayuda()], self::cases());
    }
}
