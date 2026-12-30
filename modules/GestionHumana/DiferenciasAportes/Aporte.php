<?php

declare(strict_types=1);

namespace Modules\GestionHumana\DiferenciasAportes;

/** Un aporte de la nómina; el valor es su campo en el cálculo. */
enum Aporte: string
{
    case SaludEmpleado = 'valor_salud_empleado';
    case PensionEmpleado = 'valor_pension_empleado';
    case Fondo = 'valor_fondo';
    case SaludEmpresa = 'valor_salud_empresa';
    case PensionEmpresa = 'valor_pension_empresa';
    case Arl = 'valor_arl';
    case Ccf = 'valor_aporte_ccf';
    case Sena = 'valor_aporte_sena';
    case Icbf = 'valor_aporte_icbf';
    case Inst = 'valor_aporte_inst';
    case Esap = 'valor_aporte_esap';

    public function titulo(): string
    {
        return match ($this) {
            self::SaludEmpleado, self::SaludEmpresa => 'Salud',
            self::PensionEmpleado, self::PensionEmpresa => 'Pensión',
            self::Fondo => 'Fondo de solidaridad',
            self::Arl => 'Riesgos laborales',
            self::Ccf => 'Caja de compensación',
            self::Sena => 'SENA',
            self::Icbf => 'ICBF',
            self::Inst => 'Institutos técnicos',
            self::Esap => 'ESAP',
        };
    }

    /** Su columna en humnomina_det: lo del empleado, en el pago; lo de la entidad, en la planilla. */
    public function columna(): string
    {
        return match ($this) {
            self::SaludEmpleado => 'salud',
            self::PensionEmpleado => 'pension',
            self::Fondo => 'fondosolid',
            self::SaludEmpresa => 'saludemp',
            self::PensionEmpresa => 'pensionemp',
            self::Arl => 'arp',
            self::Ccf => 'cajacf',
            self::Sena => 'sena',
            self::Icbf => 'icbf',
            self::Inst => 'instecnicos',
            self::Esap => 'esap',
        };
    }

    public function loPagaElEmpleado(): bool
    {
        return in_array($this, [self::SaludEmpleado, self::PensionEmpleado, self::Fondo], true);
    }

    /** @return list<self> */
    public static function deQuien(bool $empleado): array
    {
        return array_values(array_filter(self::cases(), static fn (self $aporte): bool => $aporte->loPagaElEmpleado() === $empleado));
    }
}
