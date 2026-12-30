<?php
/**
 * Las normas de la bonificación por servicios y de la prima de servicios de los empleados
 * públicos territoriales, leídas en su página oficial, para el botón Norma de Variables
 * generales y Preliquidación. No agrega las que ya están, así que volver a correrla no
 * cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const GESTOR = 'https://www.funcionpublica.gov.co/eva/gestornormativo/norma.php?i=';

    /** concepto, vigencia, norma, artículo, enlace, qué dice */
    private const NORMAS = [
        ['bonificacion_servicios', null, 'Decreto 2418 de 2015', 'Artículos 2 y 3', self::GESTOR.'68933', 'Se paga cada vez que el empleado público cumple un año continuo en la misma entidad, sobre la asignación básica y los gastos de representación que tenga ese día.'],
        ['bonificacion_servicios', null, 'Decreto 2418 de 2015', 'Artículo 4', self::GESTOR.'68933', 'Quien se retira sin cumplir el año recibe la parte proporcional.'],
        ['bonificacion_servicios', 2026, 'Decreto 320 de 2026', 'Artículo 1', self::GESTOR.'273976', 'Es el 53 % para quien recibe hasta $2.968.262 al mes entre asignación básica y gastos de representación, y el 38 % para los demás.'],
        ['bonificacion_servicios', 2027, 'Decreto 320 de 2026', 'Artículo 1', self::GESTOR.'273976', 'En 2027 sube un punto porcentual. El tope se reajusta cada año como la asignación básica del nivel nacional.'],
        ['prima_servicios', null, 'Decreto 2351 de 2014', 'Artículo 1', self::GESTOR.'60026', 'Los empleados públicos territoriales tienen la prima de servicios del Decreto 1042 de 1978, en sus mismos términos.'],
        ['prima_servicios', null, 'Decreto 2351 de 2014', 'Artículo 2, modificado por el Decreto 2278 de 2018', self::GESTOR.'60026', 'Se liquida sobre la asignación básica y, si los recibe, el auxilio de transporte, el subsidio de alimentación y la bonificación por servicios. Para alcaldes y gobernadores, también los gastos de representación.'],
        ['prima_servicios', null, 'Decreto 1042 de 1978', 'Artículo 58', 'https://www.alcaldiabogota.gov.co/sisjur/normas/Norma1.jsp?i=1467', 'Equivale a quince días de remuneración y se paga en los primeros quince días de julio.'],
        ['prima_servicios', null, 'Concepto 005171 de 2026', 'Función Pública', self::GESTOR.'274217', 'Quien no ha trabajado el año completo al 30 de junio la recibe en proporción a los meses o días trabajados.'],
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
