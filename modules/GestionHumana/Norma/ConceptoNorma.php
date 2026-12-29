<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Norma;

/**
 * Los parámetros y cálculos de nómina que tienen norma, con su porqué. La lista
 * está en el código porque cada uno va unido a un campo; sus normas las escribe
 * Ideal 10 en ideal-10.com (NormasIdeal10), que usa los valores de este enum.
 */
enum ConceptoNorma: string
{
    case Uvt = 'uvt';
    case SalarioMinimo = 'salario';
    case Transporte = 'transporte';
    case TopeTransporte = 'base_transporte';
    case Alimentacion = 'alimentacion';
    case TopeAlimentacion = 'base_alimentacion';
    case FondoSolidaridad = 'base_fondo';
    case Arl = 'arl';
    case Parafiscales = 'parafiscales';

    public function titulo(): string
    {
        return match ($this) {
            self::Uvt => 'Unidad de Valor Tributario (UVT)',
            self::SalarioMinimo => 'Salario mínimo legal mensual',
            self::Transporte => 'Auxilio de transporte',
            self::TopeTransporte => 'Tope para recibir auxilio de transporte',
            self::Alimentacion => 'Subsidio de alimentación',
            self::TopeAlimentacion => 'Tope para recibir subsidio de alimentación',
            self::FondoSolidaridad => 'Fondo de solidaridad pensional',
            self::Arl => 'Riesgos laborales (ARL)',
            self::Parafiscales => 'Aportes parafiscales',
        };
    }

    public function porque(): string
    {
        return match ($this) {
            self::Uvt => 'Es la medida con la que se calcula la retención en la fuente sobre los salarios. La DIAN la fija cada año, en pesos.',
            self::SalarioMinimo => 'De él salen los topes de la nómina: quién recibe auxilio de transporte y desde qué ingreso se aporta al fondo de solidaridad pensional.',
            self::Transporte => 'Es un valor mensual que ayuda a pagar el transporte al trabajo. El Gobierno lo fija cada año.',
            self::TopeTransporte => 'Lo reciben los servidores públicos que devengan hasta dos salarios mínimos. Aquí va ese tope, en pesos.',
            self::Alimentacion => 'Es un valor mensual, o proporcional al tiempo servido. No se paga en vacaciones, licencia o suspensión, ni cuando la entidad da la alimentación.',
            self::TopeAlimentacion => 'Lo reciben quienes tienen una asignación básica mensual que no pasa de este valor.',
            self::FondoSolidaridad => 'Es un aporte adicional a pensión, a cargo del empleado, para subsidiar a quienes no pueden cotizar solos. Se paga desde un ingreso base de cotización de cuatro salarios mínimos.',
            self::Arl => 'La entidad paga la cotización de sus empleados a la administradora de riesgos a la que los afilió. El porcentaje depende de la clase de riesgo.',
            self::Parafiscales => 'Son los aportes que la entidad paga sobre la nómina a la caja de compensación, el ICBF, el SENA, la ESAP y los institutos técnicos. Aquí se dice a nombre de quién quedan.',
        };
    }

    /** Si cada vigencia tiene su propia norma: en las que falta, la ventana lo dice. */
    public function cambiaCadaAnio(): bool
    {
        return match ($this) {
            self::FondoSolidaridad, self::Arl, self::Parafiscales => false,
            default => true,
        };
    }
}
