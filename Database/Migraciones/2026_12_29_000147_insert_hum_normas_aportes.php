<?php
/**
 * Las normas de los aportes, para el botón Norma de Variables de pago,
 * Parafiscales y Parámetros de nómina, leídas en su página oficial. No agrega
 * las de un concepto que ya tenga la misma norma, así que volver a correrla no
 * cambia nada. Cuando ideal-10.com entregue las suyas, reemplazan la copia.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const FUNCION_PUBLICA = 'https://www.funcionpublica.gov.co/eva/gestornormativo/norma.php?i=';

    /** concepto, norma, artículo, id de la página, qué dice; rigen siempre */
    private const NORMAS = [
        ['base_cotizacion', 'Decreto 1158 de 1994', 'Artículo 1', '76599', 'Forman la base de los servidores públicos: la asignación básica, los gastos de representación, la prima técnica y las de antigüedad, ascensional y de capacitación cuando son salario, los dominicales y festivos, las horas extras o nocturnas y la bonificación por servicios prestados.'],
        ['base_cotizacion', 'Concepto 066321 de 2026, Función Pública', 'Conclusiones 1 y 2', '274458', 'La salud se cotiza sobre la misma base de pensión y riesgos laborales: no se calcula sobre pagos distintos a los del Decreto 1158 de 1994.'],
        ['base_cotizacion', 'Ley 797 de 2003', 'Artículo 5', '7223', 'La base llega hasta veinticinco salarios mínimos mensuales.'],
        ['salud', 'Ley 1122 de 2007', 'Artículo 10', '22600', 'El aporte es del 12,5 % de la base: 8,5 % el empleador y 4 % el empleado.'],
        ['pension', 'Decreto 4982 de 2007', 'Artículo 1', '28144', 'Desde 2008 el aporte es del 16 % de la base.'],
        ['pension', 'Ley 797 de 2003', 'Artículo 7', '7223', 'El empleador paga el 75 % del aporte y el trabajador el 25 %: el 12 % y el 4 % de la base.'],
        ['parafiscales', 'Ley 21 de 1982', 'Artículo 17', '4827', 'Se calculan sobre todos los pagos que son salario y, además, sobre los descansos remunerados de ley, convencionales o contractuales.'],
    ];

    public function up(){
        foreach (self::NORMAS as [$concepto, $norma, $articulo, $pagina, $dice]) {
            $this->con->update(
                'INSERT INTO hum_normas (concepto, vigencia, norma, articulo, enlace, dice)
                SELECT ?, NULL, ?, ?, ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM hum_normas WHERE concepto = ? AND norma = ? AND articulo = ?)',
                [$concepto, $norma, $articulo, self::FUNCION_PUBLICA.$pagina, $dice, $concepto, $norma, $articulo]
            );
        }
    }

    public function down(){}
};
