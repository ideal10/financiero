<?php
/**
 * Las normas de la prima de Navidad de los empleados públicos territoriales, leídas en su
 * página oficial, para el botón Norma de Preliquidación. No agrega las que ya están, así que
 * volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const GESTOR = 'https://www.funcionpublica.gov.co/eva/gestornormativo/norma.php?i=';

    private const DECRETO_1045 = 'https://www.alcaldiabogota.gov.co/sisjur/normas/Norma1.jsp?i=1466';

    /** concepto, vigencia, norma, artículo, enlace, qué dice */
    private const NORMAS = [
        ['prima_navidad', null, 'Decreto 1045 de 1978', 'Artículo 32', self::DECRETO_1045, 'Equivale a un mes del salario del cargo que la persona tiene al 30 de noviembre, y se paga en la primera quincena de diciembre.'],
        ['prima_navidad', null, 'Decreto 1045 de 1978', 'Artículo 33', self::DECRETO_1045, 'Se liquida con la asignación básica, los gastos de representación, los auxilios de alimentación y de transporte, la prima de servicios, la de vacaciones y la bonificación por servicios.'],
        ['prima_navidad', 2026, 'Decreto 312 de 2026', 'Artículo 17', self::GESTOR.'273856', 'Quien no trabajó todo el año civil la recibe en proporción al tiempo laborado, con el último salario.'],
        ['prima_navidad', null, 'Concepto Guía 001 de 2025', 'Función Pública', self::GESTOR.'269899', 'Ya no se cuenta por meses completos sino por el tiempo trabajado, desde el ingreso hasta el retiro o el 31 de diciembre. Cada factor cuenta si la persona lo recibió.'],
        ['prima_navidad', null, 'Concepto 020891 de 2026', 'Función Pública', self::GESTOR.'274222', 'El Decreto 1919 de 2002 extiende esta prima a los empleados públicos territoriales. Las horas extras y los recargos no son factores.'],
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
