<?php
/**
 * Las normas del encargo y del promedio de las cesantías, leídas en su página oficial, para el
 * botón Norma. No agrega las que ya están, así que volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const GESTOR = 'https://www.funcionpublica.gov.co/eva/gestornormativo/norma.php?i=';

    /** concepto, norma, artículo, enlace, qué dice */
    private const NORMAS = [
        ['encargo', 'Ley 344 de 1996', 'Artículo 18', self::GESTOR.'345', 'Quien reemplaza por un tiempo al titular no recibe el sueldo de ese empleo mientras el titular lo esté recibiendo. No se puede encargar a alguien en un cargo de mayor jerarquía sin disponibilidad presupuestal.'],
        ['encargo', 'Decreto 1083 de 2015', 'Artículo 2.2.5.5.44', self::GESTOR.'62866', 'El empleado encargado tiene derecho al salario del empleo que desempeña por un tiempo, si su titular no lo debe recibir.'],
        ['cesantias', 'Decreto 1160 de 1947', 'Artículo 6', self::GESTOR.'3290', 'Se liquidan con el último sueldo. Si cambió en los tres últimos meses, con el promedio de los últimos doce, o de todo el tiempo de servicio si es menos.'],
    ];

    public function up(){
        foreach (self::NORMAS as [$concepto, $norma, $articulo, $enlace, $dice]) {
            $this->con->update(
                "INSERT INTO hum_normas (concepto, vigencia, norma, articulo, enlace, dice)
                SELECT ?, NULL, ?, ?, ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM hum_normas WHERE concepto = ? AND norma = ?)",
                [$concepto, $norma, $articulo, $enlace, $dice, $concepto, $norma]
            );
        }
    }

    public function down(){}
};
