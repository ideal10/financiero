<?php
/**
 * La norma del redondeo de los aportes, leída en su página oficial, para el
 * botón Norma de la liquidación y la planilla. No la agrega si ya está, así que
 * volver a correrla no cambia nada. Cuando ideal-10.com entregue las suyas,
 * reemplazan la copia.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const NORMA = 'Decreto 1990 de 2016';
    private const ARTICULO = 'Artículo 1';

    public function up(){
        $this->con->update(
            "INSERT INTO hum_normas (concepto, vigencia, norma, articulo, enlace, dice)
            SELECT 'redondeo_aportes', NULL, ?, ?, ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM hum_normas WHERE concepto = 'redondeo_aportes' AND norma = ? AND articulo = ?)",
            [
                self::NORMA, self::ARTICULO, 'https://www.funcionpublica.gov.co/eva/gestornormativo/norma.php?i=78396',
                'Los aportes de cada cotizante se aproximan al múltiplo de 100 superior más cercano.',
                self::NORMA, self::ARTICULO,
            ]
        );
    }

    public function down(){}
};
