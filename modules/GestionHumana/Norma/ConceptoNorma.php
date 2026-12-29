<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Norma;

/**
 * El catálogo de las normas que las pantallas de nómina dejan consultar, por
 * concepto. Es la única fuente: una pantalla pide los conceptos que muestra.
 *
 * Solo entran enlaces a páginas oficiales cuyo texto se leyó. Las que cambian
 * cada año llevan su vigencia: al salir la norma del año siguiente se agrega
 * otra Cita, sin quitar la anterior.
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

    private const string FUNCION_PUBLICA = 'https://www.funcionpublica.gov.co/eva/gestornormativo/norma.php?i=';

    private const string MINTIC = 'https://normograma.mintic.gov.co/mintic/compilacion/docs/';

    private const string SENADO = 'http://www.secretariasenado.gov.co/senado/basedoc/';

    /**
     * @return array<string, array<string, mixed>>  concepto => Norma::toArray()
     */
    public static function catalogo(self ...$conceptos): array
    {
        $normas = [];
        foreach ($conceptos as $concepto) {
            $normas[$concepto->value] = $concepto->norma()->toArray();
        }

        return $normas;
    }

    public function norma(): Norma
    {
        return match ($this) {
            self::Uvt => new Norma(
                'Unidad de Valor Tributario (UVT)',
                'Es la medida con la que se calcula la retención en la fuente sobre los salarios. La DIAN la fija cada año, en pesos.',
                true,
                [new Cita('Resolución DIAN 238 de 2025', 'Artículo 1', 'https://normograma.dian.gov.co/dian/compilacion/docs/resolucion_dian_0238_2025.htm', 'Fija la UVT de 2026 en $52.374.', 2026)],
            ),
            self::SalarioMinimo => new Norma(
                'Salario mínimo legal mensual',
                'De él salen los topes de la nómina: quién recibe auxilio de transporte y desde qué ingreso se aporta al fondo de solidaridad pensional.',
                true,
                [
                    new Cita('Decreto 1469 de 2025', 'Artículo 1', self::MINTIC.'decreto_1469_2025.htm', 'Fija el salario mínimo de 2026 en $1.750.905.', 2026),
                    new Cita('Decreto 159 de 2026', 'Artículos 1 y 2', self::MINTIC.'decreto_0159_2026.htm', 'Lo fija de forma transitoria en el mismo valor, mientras el Consejo de Estado decide la demanda contra el decreto anterior.', 2026),
                ],
            ),
            self::Transporte => new Norma(
                'Auxilio de transporte',
                'Es un valor mensual que ayuda a pagar el transporte al trabajo. El Gobierno lo fija cada año.',
                true,
                [
                    new Cita('Ley 15 de 1959', 'Artículo 2', self::FUNCION_PUBLICA.'172765', 'Crea el auxilio de transporte.'),
                    new Cita('Decreto 1470 de 2025', 'Artículo 1', self::MINTIC.'decreto_1470_2025.htm', 'Fija el auxilio de transporte de 2026 en $249.095.', 2026),
                ],
            ),
            self::TopeTransporte => new Norma(
                'Tope para recibir auxilio de transporte',
                'Lo reciben los servidores públicos que devengan hasta dos salarios mínimos. Aquí va ese tope, en pesos.',
                true,
                [new Cita('Decreto 1470 de 2025', 'Artículo 1', self::MINTIC.'decreto_1470_2025.htm', 'Lo reconoce a quienes devengan hasta dos veces el salario mínimo mensual vigente.', 2026)],
            ),
            self::Alimentacion => new Norma(
                'Subsidio de alimentación',
                'Es un valor mensual, o proporcional al tiempo servido. No se paga en vacaciones, licencia o suspensión, ni cuando la entidad da la alimentación.',
                true,
                [new Cita('Decreto 323 de 2026', 'Artículo 10', self::FUNCION_PUBLICA.'273817', 'Para los empleados públicos de las entidades territoriales, lo fija en $105.857 mensuales.', 2026)],
            ),
            self::TopeAlimentacion => new Norma(
                'Tope para recibir subsidio de alimentación',
                'Lo reciben quienes tienen una asignación básica mensual que no pasa de este valor.',
                true,
                [new Cita('Decreto 323 de 2026', 'Artículo 10', self::FUNCION_PUBLICA.'273817', 'Lo reconoce a los empleados públicos con asignación básica de hasta $2.968.261.', 2026)],
            ),
            self::FondoSolidaridad => new Norma(
                'Fondo de solidaridad pensional',
                'Es un aporte adicional a pensión, a cargo del empleado, para subsidiar a quienes no pueden cotizar solos. Se paga desde un ingreso base de cotización de cuatro salarios mínimos.',
                false,
                [new Cita('Ley 797 de 2003', 'Artículos 7 y 8', self::SENADO.'ley_0797_2003.html', 'Desde cuatro salarios mínimos el aporte es del 1 %. Desde dieciséis se suma otro, que crece con el ingreso.')],
            ),
            self::Arl => new Norma(
                'Riesgos laborales (ARL)',
                'La entidad paga la cotización de sus empleados a la administradora de riesgos a la que los afilió. El porcentaje depende de la clase de riesgo.',
                false,
                [new Cita('Decreto 1772 de 1994', 'Artículos 11 y 13', self::FUNCION_PUBLICA.'8803', 'Dice sobre qué salario se cotiza en el sector público y trae la tabla de porcentajes por clase de riesgo.')],
            ),
            self::Parafiscales => new Norma(
                'Aportes parafiscales',
                'Son los aportes que la entidad paga sobre la nómina a la caja de compensación, el ICBF, el SENA, la ESAP y los institutos técnicos. Aquí se dice a nombre de quién quedan.',
                false,
                [
                    new Cita('Ley 21 de 1982', 'Artículos 7, 8 y 11', self::FUNCION_PUBLICA.'4827', 'Obliga a los municipios y departamentos a aportar al subsidio familiar, el SENA, la ESAP y los institutos técnicos, y dice cuánto va a cada uno.'),
                    new Cita('Ley 89 de 1988', 'Artículo 1', 'https://normograma.sena.edu.co/compilacion/docs/ley_0089_1988.htm', 'Fija el aporte al ICBF en el 3 % de la nómina mensual de salarios.'),
                ],
            ),
        };
    }
}
