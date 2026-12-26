<?php
/**
 * El certificado guarda los datos del PAA con los que se expidió: desde que un
 * PAA certificado se puede modificar por solicitud, leerlos del PAA cambiaría
 * los certificados ya firmados. Los existentes toman los datos de hoy, que son
 * los que imprimen (un PAA con certificados no se podía cambiar).
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE inve_certificado_paa
            ADD COLUMN IF NOT EXISTS informacion VARCHAR(500) NOT NULL DEFAULT '',
            ADD COLUMN IF NOT EXISTS paa_descripcion VARCHAR(800) NULL,
            ADD COLUMN IF NOT EXISTS paa_valor DOUBLE NULL,
            ADD COLUMN IF NOT EXISTS paa_modalidad VARCHAR(200) NULL,
            ADD COLUMN IF NOT EXISTS paa_fuente VARCHAR(800) NULL,
            ADD COLUMN IF NOT EXISTS paa_inicio DATE NULL,
            ADD COLUMN IF NOT EXISTS paa_meses VARCHAR(20) NULL,
            ADD COLUMN IF NOT EXISTS paa_dias INT NULL,
            ADD COLUMN IF NOT EXISTS paa_responsable VARCHAR(255) NULL", []);
        $this->con->update("UPDATE inve_certificado_paa c
            INNER JOIN contraplancompras p ON p.codplan = c.codigo_paa AND p.vigencia = c.vigencia
            LEFT JOIN plan_modalidad_seleccion m ON m.codigo = p.modalidad
            LEFT JOIN plan_fuentes_paa f ON f.codigo = p.fuente
            SET c.paa_descripcion = p.descripcion, c.paa_valor = p.valorestvigactual, c.paa_modalidad = COALESCE(m.nombre, ''), c.paa_fuente = COALESCE(f.nombre, ''),
                c.paa_inicio = p.fechaestinicio, c.paa_meses = p.duracionest, c.paa_dias = p.dias, c.paa_responsable = p.contacto_respon
            WHERE c.paa_descripcion IS NULL", []);
    }

    // No se quitan: se perderían los datos con los que se expidió cada certificado.
    public function down(){}
};
