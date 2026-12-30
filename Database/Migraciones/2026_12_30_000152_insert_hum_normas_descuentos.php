<?php
/**
 * Las normas de los descuentos a favor de terceros (libranzas, embargos, cuotas
 * sindicales), leídas en su página oficial, para el botón Norma de Variables
 * de descuentos. No agrega las que ya estén, así que volver a correrla no cambia nada.
 * Cuando ideal-10.com entregue las suyas, reemplazan la copia.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const SISJUR = 'https://www.alcaldiabogota.gov.co/sisjur/normas/Norma1.jsp?i=';

    /** norma, artículo, enlace, qué dice; todas rigen siempre */
    private const NORMAS = [
        ['Decreto 3135 de 1968', 'Artículo 12', self::SISJUR.'1567', 'Para descontar del sueldo se necesita una orden judicial o una orden escrita del trabajador. No la necesitan las cuotas sindicales, la previsión social, las cooperativas ni las sanciones disciplinarias.'],
        ['Decreto 1848 de 1969', 'Artículos 93 y 94', self::SISJUR.'1291', 'El empleado autoriza por escrito cada descuento. No se hace si afecta el salario mínimo o la parte del sueldo que no se puede embargar.'],
        ['Decreto 1848 de 1969', 'Artículos 95 y 96', self::SISJUR.'1291', 'Se embarga hasta la mitad del salario por alimentos y por la protección de la mujer y los hijos. En los demás casos, solo la quinta parte de lo que pase del salario mínimo.'],
        ['Ley 1527 de 2012', 'Artículo 3, numeral 5', 'http://www.secretariasenado.gov.co/senado/basedoc/ley_1527_2012.html', 'Con las libranzas, el empleado no puede recibir menos del 50 % del neto de su salario, después de los descuentos de ley.'],
    ];

    public function up(){
        foreach (self::NORMAS as [$norma, $articulo, $enlace, $dice]) {
            $this->con->update(
                "INSERT INTO hum_normas (concepto, vigencia, norma, articulo, enlace, dice)
                SELECT 'descuentos', NULL, ?, ?, ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM hum_normas WHERE concepto = 'descuentos' AND norma = ? AND articulo = ?)",
                [$norma, $articulo, $enlace, $dice, $norma, $articulo]
            );
        }
    }

    public function down(){}
};
