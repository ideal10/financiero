<?php
/**
 * Las normas de las cesantías, sus intereses y lo que se paga a quien se retira, leídas en
 * su página oficial, para el botón Norma de Preliquidación. No agrega las que ya están, así
 * que volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const GESTOR = 'https://www.funcionpublica.gov.co/eva/gestornormativo/norma.php?i=';

    private const DECRETO_1045 = 'https://www.alcaldiabogota.gov.co/sisjur/normas/Norma1.jsp?i=1466';

    /** concepto, vigencia, norma, artículo, enlace, qué dice */
    private const NORMAS = [
        ['cesantias', null, 'Decreto 1045 de 1978', 'Artículo 45', self::DECRETO_1045, 'Se liquidan con la asignación básica, los gastos de representación, los dominicales y las horas extras, los auxilios de alimentación y transporte, las primas de Navidad, de servicios y de vacaciones y la bonificación por servicios, entre otros.'],
        ['cesantias', null, 'Concepto 042881 de 2026', 'Función Pública', self::GESTOR.'274956', 'Explica la Ley 50 de 1990, artículo 99, que rige para los empleados territoriales vinculados desde el 31 de diciembre de 1996: se liquidan cada 31 de diciembre y se consignan en el fondo antes del 15 de febrero. A quien se retira se le paga lo que no esté en el fondo.'],
        ['cesantias', null, 'Concepto 223041 de 2024', 'Función Pública', self::GESTOR.'228770', 'Lo que se recibe cada mes cuenta completo; lo que se recibe una vez al año, por su doceava parte. Si no trabajó todo el año, se liquidan en proporción.'],
        ['intereses_cesantias', null, 'Concepto 042881 de 2026', 'Función Pública', self::GESTOR.'274956', 'El 12 % anual, o la parte del tiempo trabajado, a cargo de la entidad y directamente a la persona, hasta el 31 de enero. En las entidades territoriales también si está en el Fondo Nacional del Ahorro.'],
        ['prima_servicios', null, 'Decreto 312 de 2026', 'Artículo 7', self::GESTOR.'273856', 'Quien se retira la recibe en proporción, con lo que gana a la fecha de retiro.'],
        ['indemnizacion_vacaciones', null, 'Ley 995 de 2005', 'Artículo 1', 'https://www.alcaldiabogota.gov.co/sisjur/normas/Norma1.jsp?i=18192', 'Quien se retira sin completar el año recibe en dinero las vacaciones, en proporción al tiempo trabajado.'],
        ['indemnizacion_vacaciones', null, 'Concepto Marco 02 de 2014', 'Función Pública', self::GESTOR.'62920', 'Se pagan los quince días hábiles con los domingos y festivos que tengan en medio.'],
        ['prima_vacaciones', null, 'Decreto 404 de 2006', 'Artículo 1', self::GESTOR.'18993', 'Quien se retira sin completar el año la recibe en proporción al tiempo trabajado. Rige para las entidades territoriales.'],
        ['bonificacion_recreacion', null, 'Decreto 404 de 2006', 'Artículo 1', self::GESTOR.'18993', 'Quien se retira sin completar el año la recibe en proporción al tiempo trabajado. Rige para las entidades territoriales.'],
    ];

    public function up(){
        foreach (self::NORMAS as [$concepto, $vigencia, $norma, $articulo, $enlace, $dice]) {
            $this->con->update(
                "INSERT INTO hum_normas (concepto, vigencia, norma, articulo, enlace, dice)
                SELECT ?, ?, ?, ?, ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM hum_normas WHERE concepto = ? AND norma = ? AND articulo = ? AND vigencia <=> ?)",
                [$concepto, $vigencia, $norma, $articulo, $enlace, $dice, $concepto, $norma, $articulo, $vigencia]
            );
        }
    }

    public function down(){}
};
