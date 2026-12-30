<?php
/**
 * Las normas de las horas extras, los recargos y las incapacidades, leídas en su
 * página oficial, para los botones Norma de Preliquidación e Incapacidades. No agrega
 * las que ya están, así que volver a correrla no cambia nada. Cuando ideal-10.com
 * entregue las suyas, reemplazan la copia.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const SISJUR = 'https://www.alcaldiabogota.gov.co/sisjur/normas/Norma1.jsp?i=';
    private const FUNCION_PUBLICA = 'https://www.funcionpublica.gov.co/eva/gestornormativo/norma.php?i=';

    /** concepto, norma, artículo, enlace, qué dice */
    private const NORMAS = [
        ['horas_extras', 'Decreto 1042 de 1978', 'Artículos 34 y 35', self::SISJUR.'1467', 'El trabajo ordinario entre las 6 de la tarde y las 6 de la mañana tiene un recargo del 35 %.'],
        ['horas_extras', 'Decreto 1042 de 1978', 'Artículos 36 y 37', self::SISJUR.'1467', 'La hora extra diurna se paga con un recargo del 25 % y la nocturna con uno del 75 %. Debe autorizarse antes, por escrito.'],
        ['horas_extras', 'Decreto 1042 de 1978', 'Artículos 39 y 40', self::SISJUR.'1467', 'El domingo o festivo trabajado se paga al doble, sin quitar nada del sueldo del mes. Si es habitual, da además un día de descanso; si es ocasional, el empleado escoge entre el dinero y el descanso.'],
        ['horas_extras', 'Concepto 581081 de 2023, Función Pública', 'Respuesta a la consulta', self::FUNCION_PUBLICA.'240545', 'El doble equivale al 200 % por cada hora. Dice quiénes tienen derecho y que no se pagan más de 50 horas extras al mes.'],
        ['horas_extras', 'Sentencia 00611 de 2018, Consejo de Estado', 'Consideraciones', self::FUNCION_PUBLICA.'88563', 'Dice que pagar el 200 % por el domingo o festivo de día y el 235 % por el de noche corresponde a los artículos 34 y 39 del decreto.'],
        ['incapacidades', 'Decreto 3135 de 1968', 'Artículo 18', self::SISJUR.'1567', 'La enfermedad profesional se paga con el sueldo completo, hasta 180 días. La que no es profesional, con dos terceras partes los primeros 90 días y la mitad los 90 siguientes.'],
        ['incapacidades', 'Decreto 1848 de 1969', 'Artículo 9', self::SISJUR.'1291', 'Dice cómo se paga la enfermedad no profesional de un empleado oficial, y la atención médica que le corresponde.'],
        ['incapacidades', 'Concepto 093321 de 2022, Función Pública', 'Respuesta a la consulta', self::FUNCION_PUBLICA.'191327', 'Los dos primeros días de enfermedad general se pagan completos, a cargo de la entidad. Desde el tercero paga la EPS.'],
        ['incapacidades', 'Concepto 389071 de 2019, Función Pública', 'Respuesta a la consulta', self::FUNCION_PUBLICA.'111002', 'La EPS paga hasta el día 180. Después se debe iniciar el trámite para calificar la incapacidad permanente o la invalidez.'],
        ['incapacidades', 'Sentencia C-543 de 2007, Corte Constitucional', 'Decisión', 'https://www.corteconstitucional.gov.co/relatoria/2007/C-543-07.htm', 'El auxilio por enfermedad no puede ser inferior al salario mínimo. Lo dice sobre el artículo 227 del Código Sustantivo del Trabajo.'],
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
