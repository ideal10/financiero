<?php

declare(strict_types=1);

namespace Modules\Planeacion\InformeSgp;

/**
 * Las participaciones del Sistema General de Participaciones. La de una fuente
 * sale de su código CUIPO: 1.2.4 los recursos de la vigencia, 1.3.3 los del
 * balance y 1.3.2.2 los rendimientos, que los numera seguidos.
 */
enum ParticipacionSgp: string
{
    case Educacion = 'educacion';
    case Salud = 'salud';
    case PropositoGeneral = 'proposito-general';
    case AsignacionEspecial = 'asignacion-especial';
    case AguaPotable = 'agua-potable';

    /** Balance de primera infancia: el CUIPO la numera con Propósito general, y es Asignación especial. */
    private const string PRIMERA_INFANCIA = '1.3.3.8.05';

    /** null si la fuente no es del SGP. */
    public static function deFuente(string $fuente): ?self
    {
        if (trim($fuente) === self::PRIMERA_INFANCIA) {
            return self::AsignacionEspecial;
        }
        [$grupo, $numero] = match (1) {
            preg_match('/^1\.2\.4\.(\d+)(\.|$)/', trim($fuente), $partes) => ['vigencia', (int) $partes[1]],
            preg_match('/^1\.3\.3\.(\d+)(\.|$)/', trim($fuente), $partes) => ['balance', (int) $partes[1]],
            preg_match('/^1\.3\.2\.2\.(\d+)$/', trim($fuente), $partes) => ['rendimientos', (int) $partes[1]],
            default => ['', 0],
        };

        return match ($grupo) {
            'vigencia' => [1 => self::Educacion, 2 => self::Salud, 3 => self::PropositoGeneral, 4 => self::AsignacionEspecial, 6 => self::AguaPotable][$numero] ?? null,
            'balance' => [6 => self::Educacion, 7 => self::Salud, 8 => self::PropositoGeneral, 9 => self::AsignacionEspecial, 10 => self::AguaPotable][$numero] ?? null,
            'rendimientos' => match (true) {
                $numero >= 1 && $numero <= 4 => self::Educacion,
                $numero >= 5 && $numero <= 7 => self::Salud,
                $numero === 8 => self::PropositoGeneral,
                $numero >= 9 && $numero <= 11 => self::AsignacionEspecial,
                $numero === 13 => self::AguaPotable,
                default => null,
            },
            default => null,
        };
    }

    public function nombre(): string
    {
        return match ($this) {
            self::Educacion => 'Educación',
            self::Salud => 'Salud',
            self::PropositoGeneral => 'Propósito general',
            self::AsignacionEspecial => 'Asignación especial',
            self::AguaPotable => 'Agua potable y saneamiento básico',
        };
    }

    /**
     * @return array<string, string>  valor => nombre
     */
    public static function nombres(): array
    {
        return array_column(array_map(static fn (self $participacion): array => [$participacion->value, $participacion->nombre()], self::cases()), 1, 0);
    }
}
