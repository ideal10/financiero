<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

/** hum_contratos_cargos.motivo: por qué ocupa un cargo la persona de un contrato. */
enum MotivoCargo: string
{
    case Ingreso = 'ingreso';
    case Ascenso = 'ascenso';
    case Traslado = 'traslado';
    case Encargo = 'encargo';
    case FinEncargo = 'fin_encargo';
    /** Hasta diciembre de 2026 el cargo se cambiaba al renovar. */
    case Renovacion = 'renovacion';

    public function nombre(): string
    {
        return match ($this) {
            self::Ingreso => 'Ingreso',
            self::Ascenso => 'Ascenso',
            self::Traslado => 'Traslado',
            self::Encargo => 'Encargo',
            self::FinEncargo => 'Fin del encargo',
            self::Renovacion => 'Renovación',
        };
    }

    /** Los que se registran con Cambiar de cargo. */
    public function esCambio(): bool
    {
        return ! in_array($this, [self::Ingreso, self::Renovacion], true);
    }

    /** @return list<array{value: string, label: string}> */
    public static function opciones(): array
    {
        return array_values(array_map(static fn (self $motivo): array => ['value' => $motivo->value, 'label' => $motivo->nombre()], array_filter(self::cases(), static fn (self $motivo): bool => $motivo->esCambio())));
    }
}
