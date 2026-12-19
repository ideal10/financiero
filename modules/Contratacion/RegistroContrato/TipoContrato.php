<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

/**
 * The contract types the registration screen offers
 * (`ccp_registro_contrato.tipo_contrato`, `plan_solicitud_cdp.tipo_contrato`),
 * with the names the legacy screen gave them: the minuta and the start
 * record print them as they are, unaccented "Prestacion" included.
 */
enum TipoContrato: int
{
    case Obra = 1;
    case Consultoria = 2;
    case Suministro = 3;
    case ServiciosProfesionales = 4;
    case Otro = 5;
    case ApoyoGestion = 6;

    public function label(): string
    {
        return match ($this) {
            self::Obra => 'Obra',
            self::Consultoria => 'Consultora servicio',
            self::Suministro => 'Suministro y/o compraventa',
            self::ServiciosProfesionales => 'Prestacion de servicios profesionales',
            self::Otro => 'Otro',
            self::ApoyoGestion => 'Prestacion de servicios de apoyo a la gestión',
        };
    }

    /**
     * The label of a stored type, '' for none or an unknown one.
     */
    public static function labelOf(int $type): string
    {
        return self::tryFrom($type)?->label() ?? '';
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    public static function options(): array
    {
        return array_map(static fn (self $type): array => ['value' => $type->value, 'label' => $type->label()], self::cases());
    }
}
