<?php
/**
 * La solicitud de certificado guarda el PAA como estaba al hacerla
 * (paa_datos): si otra solicitud lo modifica antes de aprobarla, el
 * certificado sale con lo que se solicitó. El certificado guarda además los
 * datos del PAA que antes no imprimía. Los ya expedidos toman los de hoy o,
 * si el PAA se modificó después, los que tenía antes de esa modificación.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE inve_solicitud_paa ADD COLUMN IF NOT EXISTS paa_datos LONGTEXT NULL COMMENT 'JSON con la fila del PAA al solicitar el certificado'", []);
        $this->con->update("ALTER TABLE inve_certificado_paa
            ADD COLUMN IF NOT EXISTS paa_registro DATE NULL,
            ADD COLUMN IF NOT EXISTS paa_valor_total DOUBLE NULL,
            ADD COLUMN IF NOT EXISTS paa_vigencias_futuras VARCHAR(2) NULL,
            ADD COLUMN IF NOT EXISTS paa_estado_futuras VARCHAR(14) NULL,
            ADD COLUMN IF NOT EXISTS paa_codigos TEXT NULL", []);
        $this->con->update("UPDATE inve_certificado_paa c
            INNER JOIN inve_solicitud_paa s ON s.certificado_id = c.id
            INNER JOIN inve_solicitud_paa_cambio m ON m.solicitud_id = (
                SELECT p.id FROM inve_solicitud_paa p WHERE p.paa_id = s.paa_id AND p.tipo = 'M' AND p.estado = 'A' AND p.fecha_revision > s.fecha_revision ORDER BY p.fecha_revision, p.id LIMIT 1)
            SET c.paa_registro = JSON_VALUE(m.anterior, '$.fecharegistro'), c.paa_valor_total = JSON_VALUE(m.anterior, '$.valortotalest'),
                c.paa_vigencias_futuras = JSON_VALUE(m.anterior, '$.requierevigfut'), c.paa_estado_futuras = JSON_VALUE(m.anterior, '$.estadovigfut'),
                c.paa_codigos = JSON_VALUE(m.anterior, '$.codigosunspsc')
            WHERE c.paa_registro IS NULL AND m.anterior IS NOT NULL", []);
        $this->con->update("UPDATE inve_certificado_paa c
            INNER JOIN contraplancompras p ON p.codplan = c.codigo_paa AND p.vigencia = c.vigencia
            SET c.paa_registro = p.fecharegistro, c.paa_valor_total = p.valortotalest, c.paa_vigencias_futuras = p.requierevigfut,
                c.paa_estado_futuras = p.estadovigfut, c.paa_codigos = p.codigosunspsc
            WHERE c.paa_registro IS NULL", []);
    }

    // No se quitan: se perderían los datos con los que se expidió cada certificado.
    public function down(){}
};
