<?php
/**
 * Las normas que dicen quién tiene contrato de trabajo en la entidad y cuánto puede
 * durar, leídas en su página oficial, para el botón Norma de Contratos laborales. No
 * agrega las que ya están, así que volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const DECRETO_1083 = 'https://www.funcionpublica.gov.co/eva/gestornormativo/norma.php?i=62866';

    /** norma, artículo, enlace, qué dice */
    private const NORMAS = [
        ['Decreto 1848 de 1969', 'Artículo 1', 'https://www.alcaldiabogota.gov.co/sisjur/normas/Norma1.jsp?i=1291', 'Quien tiene una relación legal y reglamentaria con la entidad es empleado público. En caso contrario es trabajador oficial, con contrato de trabajo.'],
        ['Decreto 1083 de 2015', 'Artículo 2.2.30.6.2', self::DECRETO_1083, 'El contrato a término fijo de un trabajador oficial va por escrito y no pasa de dos años. Se puede renovar indefinidamente.'],
        ['Decreto 1083 de 2015', 'Artículos 2.2.30.6.4 y 2.2.30.6.7', self::DECRETO_1083, 'El contrato indefinido o sin término se entiende pactado por seis meses y se prorroga por periodos iguales si el trabajador sigue en su puesto, salvo que se pacte otra cosa.'],
    ];

    public function up(){
        foreach (self::NORMAS as [$norma, $articulo, $enlace, $dice]) {
            $this->con->update(
                "INSERT INTO hum_normas (concepto, vigencia, norma, articulo, enlace, dice)
                SELECT 'tipo_vinculacion', NULL, ?, ?, ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM hum_normas WHERE concepto = 'tipo_vinculacion' AND norma = ? AND articulo = ?)",
                [$norma, $articulo, $enlace, $dice, $norma, $articulo]
            );
        }
    }

    public function down(){}
};
