<?php
/**
 * La norma de la aprobación de la nómina, leída en su página oficial, para el botón Norma
 * de Aprobar nómina. No agrega la que ya está, así que volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update(
            "INSERT INTO hum_normas (concepto, vigencia, norma, articulo, enlace, dice)
            SELECT 'aprobacion_nomina', NULL, 'Decreto 111 de 1996', 'Artículo 71', ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM hum_normas WHERE concepto = 'aprobacion_nomina')",
            [
                'https://www.alcaldiabogota.gov.co/sisjur/normas/Norma1.jsp?i=5306#71',
                'Todo acto que afecte el presupuesto necesita antes un certificado de disponibilidad (CDP), y el compromiso debe tener registro presupuestal (RP) con su valor. Sin ellos no se pueden contraer obligaciones, y quien lo haga responde personalmente.',
            ]
        );
    }

    public function down(){}
};
