<?php
/**
 * Las normas de las vacaciones, su prima, la bonificación especial de recreación y la
 * compensación en dinero, leídas en su página oficial, para el botón Norma de Vacaciones,
 * Preliquidación y Variables generales. No agrega las que ya están, así que volver a
 * correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const GESTOR = 'https://www.funcionpublica.gov.co/eva/gestornormativo/norma.php?i=';

    private const DECRETO_1045 = 'https://www.alcaldiabogota.gov.co/sisjur/normas/Norma1.jsp?i=1466';

    private const FACTORES = 'Se liquida con lo que le corresponda al empleado el día en que empieza a disfrutarlas: la asignación básica, los gastos de representación, los auxilios de alimentación y transporte, la prima de servicios y la bonificación por servicios, entre otros.';

    /** concepto, vigencia, norma, artículo, enlace, qué dice */
    private const NORMAS = [
        ['vacaciones', null, 'Decreto 1045 de 1978', 'Artículo 8', self::DECRETO_1045, 'Son quince días hábiles por cada año de servicio. Si la entidad trabaja de lunes a viernes, el sábado no es hábil.'],
        ['vacaciones', null, 'Decreto 1045 de 1978', 'Artículo 17', self::DECRETO_1045, self::FACTORES],
        ['vacaciones', null, 'Decreto 1045 de 1978', 'Artículo 18', self::DECRETO_1045, 'Se pagan completas, por lo menos cinco días antes de empezar el descanso.'],
        ['vacaciones', null, 'Concepto 380271 de 2022', 'Función Pública', self::GESTOR.'199728', 'Se pagan los quince días hábiles y los domingos y festivos que haya entre el primero y el último.'],
        ['vacaciones', null, 'Concepto 138331 de 2026', 'Función Pública', self::GESTOR.'276776', 'Los empleados públicos territoriales tienen las mismas prestaciones sociales de los nacionales, con los mismos factores (Decreto 1919 de 2002, artículo 1).'],
        ['prima_vacaciones', null, 'Decreto 1045 de 1978', 'Artículo 25', self::DECRETO_1045, 'Equivale a quince días de salario por cada año de servicio.'],
        ['prima_vacaciones', null, 'Decreto 1045 de 1978', 'Artículo 17', self::DECRETO_1045, self::FACTORES],
        ['prima_vacaciones', null, 'Decreto 1045 de 1978', 'Artículo 28', self::DECRETO_1045, 'Se paga dentro de los cinco días hábiles anteriores al inicio del descanso.'],
        ['prima_vacaciones', null, 'Decreto 1045 de 1978', 'Artículo 29', self::DECRETO_1045, 'No se pierde cuando se autoriza pagar las vacaciones en dinero.'],
        ['bonificacion_recreacion', 2026, 'Decreto 312 de 2026', 'Artículo 16', self::GESTOR.'273856', 'Son tres días de la asignación básica mensual por cada periodo de vacaciones, también si se compensan en dinero. No es factor de salario.'],
        ['bonificacion_recreacion', null, 'Concepto 138331 de 2026', 'Función Pública', self::GESTOR.'276776', 'La del Decreto 312 de 2026 también es para los empleados públicos territoriales.'],
        ['indemnizacion_vacaciones', null, 'Decreto 1045 de 1978', 'Artículo 20', self::DECRETO_1045, 'Solo se pagan en dinero si el jefe del organismo lo necesita para no perjudicar el servicio, y por un solo año, o si la persona se retira sin haberlas disfrutado.'],
        ['indemnizacion_vacaciones', null, 'Concepto 050101 de 2026', 'Función Pública', self::GESTOR.'274937', 'Se cuentan los mismos quince días hábiles desde la fecha en que empezaría el descanso, con los domingos y festivos: 18, 21, 23, 25 o 27 días calendario, según el caso.'],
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
