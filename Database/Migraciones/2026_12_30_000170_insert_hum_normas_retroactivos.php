<?php
/**
 * Las normas de los retroactivos, leídas en su página oficial, para el botón Norma de
 * Retroactivos. No agrega las que ya están, así que volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const GESTOR = 'https://www.funcionpublica.gov.co/eva/gestornormativo/norma.php?i=';

    /** norma, enlace, qué dice */
    private const NORMAS = [
        ['Concepto 241371 de 2023', self::GESTOR.'232910', 'Los empleados territoriales tienen derecho al reajuste anual desde el 1 de enero, cuando el concejo fija las escalas. Quien se retiró antes también lo recibe, por los meses en que trabajó.'],
        ['Concepto 366751 de 2019', self::GESTOR.'109394', 'El aumento retroactivo obliga a reliquidar cada mes los aportes a seguridad social y los parafiscales, y también lo pagado por incapacidades.'],
        ['Concepto 041481 de 2021', self::GESTOR.'161021', 'Las vacaciones, su prima y la bonificación por recreación que se pagaron con el salario anterior se reliquidan.'],
    ];

    public function up(){
        foreach (self::NORMAS as [$norma, $enlace, $dice]) {
            $this->con->update(
                "INSERT INTO hum_normas (concepto, vigencia, norma, articulo, enlace, dice)
                SELECT 'retroactivos', NULL, ?, 'Función Pública', ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM hum_normas WHERE concepto = 'retroactivos' AND norma = ?)",
                [$norma, $enlace, $dice, $norma]
            );
        }
    }

    public function down(){}
};
