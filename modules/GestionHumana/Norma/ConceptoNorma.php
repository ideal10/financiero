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
    case BaseCotizacion = 'base_cotizacion';
    case Salud = 'salud';
    case Pension = 'pension';
    case NivelSalarial = 'nivel_salarial';
    case HorasMensuales = 'horas_mensuales';
    case PeriodoPago = 'periodo_pago';
    case Descuentos = 'descuentos';
    case RedondeoAportes = 'redondeo_aportes';
    case RetencionPagos = 'retencion_pagos';
    case RetencionProcedimiento = 'retencion_procedimiento';
    case RetencionDeducciones = 'retencion_deducciones';
    case RetencionExenta = 'retencion_exenta';
    case RetencionTope = 'retencion_tope';
    case RetencionTarifa = 'retencion_tarifa';
    case HorasExtras = 'horas_extras';
    case Incapacidades = 'incapacidades';
    case TipoVinculacion = 'tipo_vinculacion';
    case BonificacionServicios = 'bonificacion_servicios';
    case PrimaServicios = 'prima_servicios';
    case PrimaNavidad = 'prima_navidad';
    case Cesantias = 'cesantias';
    case InteresesCesantias = 'intereses_cesantias';
    case Vacaciones = 'vacaciones';
    case PrimaVacaciones = 'prima_vacaciones';
    case BonificacionRecreacion = 'bonificacion_recreacion';
    case IndemnizacionVacaciones = 'indemnizacion_vacaciones';
    case Retroactivos = 'retroactivos';
    case AprobacionNomina = 'aprobacion_nomina';
    case CertificadoLaboral = 'certificado_laboral';
    case Encargo = 'encargo';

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
            self::BaseCotizacion => 'Pagos que cotizan a salud y pensión',
            self::Salud => 'Aporte a salud',
            self::Pension => 'Aporte a pensión',
            self::NivelSalarial => 'Salario de cada nivel',
            self::HorasMensuales => 'Horas mensuales',
            self::PeriodoPago => 'Periodo de pago',
            self::Descuentos => 'Descuentos a favor de terceros',
            self::RedondeoAportes => 'Redondeo de los aportes',
            self::RetencionPagos => 'Pagos que tienen retención',
            self::RetencionProcedimiento => 'Procedimientos 1 y 2',
            self::RetencionDeducciones => 'Deducciones del empleado',
            self::RetencionExenta => 'Parte exenta del 25 %',
            self::RetencionTope => 'Tope de deducciones y rentas exentas',
            self::RetencionTarifa => 'Tabla de retención',
            self::HorasExtras => 'Horas extras y recargos',
            self::Incapacidades => 'Incapacidades y licencias',
            self::TipoVinculacion => 'Tipo de vinculación',
            self::BonificacionServicios => 'Bonificación por servicios prestados',
            self::PrimaServicios => 'Prima de servicios',
            self::PrimaNavidad => 'Prima de Navidad',
            self::Cesantias => 'Cesantías',
            self::InteresesCesantias => 'Intereses de las cesantías',
            self::Vacaciones => 'Vacaciones',
            self::PrimaVacaciones => 'Prima de vacaciones',
            self::BonificacionRecreacion => 'Bonificación especial de recreación',
            self::IndemnizacionVacaciones => 'Vacaciones compensadas en dinero',
            self::Retroactivos => 'Retroactivos',
            self::AprobacionNomina => 'Aprobación de la nómina',
            self::CertificadoLaboral => 'Certificado laboral',
            self::Encargo => 'Salario en un encargo',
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
            self::Parafiscales => 'Son los aportes que la entidad paga sobre la nómina a la caja de compensación, el ICBF, el SENA, la ESAP y los institutos técnicos. Se calculan sobre los pagos que son salario y los descansos remunerados.',
            self::BaseCotizacion => 'No todo lo que recibe el empleado cotiza. La norma dice cuáles pagos de un servidor público forman la base; los demás se dejan sin marcar.',
            self::Salud => 'Lo pagan la entidad y el empleado, cada uno su parte, sobre los pagos que cotizan.',
            self::Pension => 'Lo pagan la entidad y el empleado, cada uno su parte, sobre los pagos que cotizan.',
            self::NivelSalarial => 'Lo fija cada entidad para el año, sin pasar del límite del Gobierno nacional. Es la base del sueldo y de casi todos los pagos.',
            self::HorasMensuales => 'El salario se divide entre estas horas para saber cuánto vale una, y con ese valor se pagan las horas extras y los recargos. Con más horas de las debidas, cada una vale menos.',
            self::PeriodoPago => 'Sus días dividen el salario para saber cuánto vale un día.',
            self::Descuentos => 'Son las libranzas, los embargos, las cuotas sindicales y otros pagos que la entidad descuenta del sueldo y le gira a un tercero. La norma dice cuándo se pueden hacer y hasta cuánto.',
            self::RedondeoAportes => 'Cada aporte se lleva a la centena siguiente. Se redondea el aporte completo; la entidad paga lo que falta después de lo que se le descontó al empleado.',
            self::RetencionPagos => 'La retención es un anticipo del impuesto de renta. Se calcula sobre lo que el empleado recibe por su trabajo, sin sus aportes a salud y pensión. Las libranzas y los embargos no se restan.',
            self::RetencionProcedimiento => 'La entidad escoge uno. El 1 busca en la tabla lo pagado en el mes. El 2 aplica un porcentaje fijo, que se calcula en junio y en diciembre con lo pagado en los doce meses anteriores.',
            self::RetencionDeducciones => 'El empleado puede restar estos gastos si entrega los soportes. Cada uno tiene un tope mensual.',
            self::RetencionExenta => 'Una cuarta parte de lo que queda después de restar los aportes y las deducciones no paga impuesto, hasta un valor en el año.',
            self::RetencionTope => 'Todo lo que se resta por deducciones y rentas exentas no puede pasar de este tope.',
            self::RetencionTarifa => 'La tabla cobra por tramos, medidos en UVT. Los ingresos más bajos no tienen retención.',
            self::HorasExtras => 'La hora extra se paga completa con su recargo, porque no está en el sueldo. La hora ordinaria de noche ya está: solo se paga el recargo. El domingo o festivo trabajado se paga doble, además del sueldo del mes.',
            self::Incapacidades => 'La enfermedad general baja con los días; la laboral se paga completa. Los días de una prórroga siguen la cuenta de la incapacidad anterior.',
            self::TipoVinculacion => 'Dice qué normas rigen a la persona y, por eso, qué prestaciones recibe y cómo se calculan.',
            self::BonificacionServicios => 'Es un porcentaje del sueldo y los gastos de representación que el empleado público recibe cada vez que cumple un año continuo en la entidad. Quien gana hasta el tope recibe el porcentaje más alto.',
            self::PrimaServicios => 'Son quince días de remuneración por el año que termina el 30 de junio, y se pagan en los primeros quince días de julio. Quien no trabajó todo el año recibe la parte de su tiempo.',
            self::PrimaNavidad => 'Es un mes del salario que la persona tiene al 30 de noviembre. Quien no trabajó todo el año recibe la parte de sus días.',
            self::Cesantias => 'Son un mes de salario por cada año, o la parte de los días trabajados. Las del año van al fondo; las de quien se retira se le pagan directamente.',
            self::InteresesCesantias => 'Son el 12 % al año de las cesantías, y se le pagan a la persona.',
            self::Vacaciones => 'Son quince días hábiles de descanso por cada año de servicio. Se pagan todos los días del calendario, del primero al último, con los domingos y festivos.',
            self::PrimaVacaciones => 'Son quince días de salario por cada año de servicio, con la misma base de las vacaciones. También se paga si las vacaciones se compensan en dinero.',
            self::BonificacionRecreacion => 'Son unos días de sueldo por cada periodo de vacaciones, sin auxilios ni doceavas. También se paga si las vacaciones se compensan en dinero.',
            self::IndemnizacionVacaciones => 'Se pagan los días que la persona habría descansado, contados igual que en unas vacaciones disfrutadas. Solo se permite en los casos que dice la norma.',
            self::Retroactivos => 'Cuando el aumento del año se aprueba después de pagar algunas nóminas, se paga la diferencia desde el 1 de enero, con sus aportes.',
            self::AprobacionNomina => 'Una liquidación se aprueba cuando su solicitud, su CDP y sus RP valen lo mismo.',
            self::CertificadoLaboral => 'Dice desde cuándo trabaja la persona, en qué cargo y, si se pide, cuánto gana y qué funciones cumple.',
            self::Encargo => 'Quien reemplaza a otro en su cargo recibe el sueldo de ese cargo solo si el titular no lo está recibiendo.',
        };
    }

    /** Si cada vigencia tiene su propia norma: en las que falta, la ventana lo dice. */
    public function cambiaCadaAnio(): bool
    {
        return match ($this) {
            self::FondoSolidaridad, self::Arl, self::Parafiscales, self::BaseCotizacion, self::Salud, self::Pension, self::HorasMensuales, self::PeriodoPago, self::Descuentos, self::RedondeoAportes,
            self::RetencionPagos, self::RetencionProcedimiento, self::RetencionDeducciones, self::RetencionExenta, self::RetencionTope, self::RetencionTarifa,
            self::HorasExtras, self::Incapacidades, self::TipoVinculacion, self::PrimaServicios, self::Cesantias, self::InteresesCesantias, self::Vacaciones, self::PrimaVacaciones, self::IndemnizacionVacaciones, self::Retroactivos, self::AprobacionNomina, self::CertificadoLaboral, self::Encargo => false,
            default => true,
        };
    }
}
