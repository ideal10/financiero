<?php
/**
 * Las normas de cada tipo de vinculación, leídas en su página oficial, para el botón
 * Norma de Contratos laborales. No agrega las que ya están, así que volver a correrla
 * no cambia nada. Cuando ideal-10.com entregue las suyas, reemplazan la copia.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const SENADO = 'http://www.secretariasenado.gov.co/senado/basedoc/';
    private const SISJUR = 'https://www.alcaldiabogota.gov.co/sisjur/normas/Norma1.jsp?i=';

    /** concepto, norma, artículo, enlace, qué dice */
    private const NORMAS = [
        ['tipo_vinculacion', 'Constitución Política', 'Artículo 123', self::SENADO.'constitucion_politica_1991_pr004.html', 'Son servidores públicos los miembros de las corporaciones públicas, los empleados y los trabajadores del Estado.'],
        ['tipo_vinculacion', 'Constitución Política', 'Artículo 125', self::SENADO.'constitucion_politica_1991_pr004.html', 'Los empleos del Estado son de carrera, menos los de elección popular, los de libre nombramiento y remoción, los de trabajadores oficiales y los demás que diga la ley.'],
        ['tipo_vinculacion', 'Constitución Política', 'Artículo 314', self::SENADO.'constitucion_politica_1991_pr010.html', 'El alcalde es elegido popularmente para un periodo de cuatro años.'],
        ['tipo_vinculacion', 'Decreto 1333 de 1986', 'Artículo 292', self::SISJUR.'1234', 'Los servidores municipales son empleados públicos. Los trabajadores de la construcción y el sostenimiento de obras públicas son trabajadores oficiales.'],
        ['tipo_vinculacion', 'Decreto 1333 de 1986', 'Artículo 293', self::SISJUR.'1234', 'A los empleados públicos los rige la ley. A los trabajadores oficiales, la ley, su contrato y la convención colectiva, si la hay.'],
        ['tipo_vinculacion', 'Ley 100 de 1993', 'Artículo 50', self::SENADO.'ley_0100_1993_pr001.html', 'Los pensionados reciben cada año una mensualidad adicional, en la primera quincena de diciembre.'],
        ['tipo_vinculacion', 'Ley 2466 de 2025', 'Artículo 21', self::SENADO.'ley_2466_2025.html', 'El aprendizaje es un contrato laboral especial y a término fijo, de hasta tres años, con un apoyo de sostenimiento mensual. En la fase práctica o en la formación dual da derecho a las prestaciones del contrato laboral.'],
    ];

    public function up(){
        foreach (self::NORMAS as [$concepto, $norma, $articulo, $enlace, $dice]) {
            $this->con->update(
                "INSERT INTO hum_normas (concepto, vigencia, norma, articulo, enlace, dice)
                SELECT ?, NULL, ?, ?, ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM hum_normas WHERE concepto = ? AND norma = ? AND articulo = ?)",
                [$concepto, $norma, $articulo, $enlace, $dice, $concepto, $norma, $articulo]
            );
        }
    }

    public function down(){}
};
