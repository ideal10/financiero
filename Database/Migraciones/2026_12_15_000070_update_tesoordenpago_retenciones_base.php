<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $colBase = $this->con->select(
            "SELECT COLUMN_NAME
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'tesoordenpago_retenciones'
               AND COLUMN_NAME = 'base'"
        );

        if (empty($colBase)) {
            $this->con->update(
                "ALTER TABLE tesoordenpago_retenciones ADD COLUMN base DOUBLE NULL DEFAULT NULL",
                []
            );
        }

        $sql = "UPDATE tesoordenpago_retenciones tr
            LEFT JOIN tesoordenpago tp
                ON tp.id_orden = tr.id_orden
               AND tp.tipo_mov = '201'
            LEFT JOIN tesoretenciones ret
                ON ret.id = tr.id_retencion
            SET tr.base = CASE
                WHEN (CASE WHEN COALESCE(tr.porcentaje, 0) > 0 THEN tr.porcentaje ELSE COALESCE(ret.retencion, 0) END) > 0 THEN
                    CASE
                        WHEN COALESCE(ret.iva, '0') = '1' THEN
                            CASE
                                WHEN COALESCE(tp.iva, 0) > 0 AND (
                                    ABS(ROUND((tp.iva * (CASE WHEN COALESCE(tr.porcentaje, 0) > 0 THEN tr.porcentaje ELSE ret.retencion END)) / 100, 0) - tr.valor) <= 2
                                    OR (
                                        MOD(tr.valor, 1000) = 0
                                        AND ABS(ROUND((tp.iva * (CASE WHEN COALESCE(tr.porcentaje, 0) > 0 THEN tr.porcentaje ELSE ret.retencion END)) / 100, 0) - tr.valor) <= 500
                                    )
                                ) THEN tp.iva
                                ELSE ROUND((tr.valor * 100) / (CASE WHEN COALESCE(tr.porcentaje, 0) > 0 THEN tr.porcentaje ELSE ret.retencion END), 2)
                            END
                        ELSE
                            CASE
                                WHEN COALESCE(tp.base, 0) > 0 AND (
                                    ABS(ROUND((tp.base * (CASE WHEN COALESCE(tr.porcentaje, 0) > 0 THEN tr.porcentaje ELSE ret.retencion END)) / 100, 0) - tr.valor) <= 2
                                    OR (
                                        MOD(tr.valor, 1000) = 0
                                        AND ABS(ROUND((tp.base * (CASE WHEN COALESCE(tr.porcentaje, 0) > 0 THEN tr.porcentaje ELSE ret.retencion END)) / 100, 0) - tr.valor) <= 500
                                    )
                                ) THEN tp.base
                                ELSE ROUND((tr.valor * 100) / (CASE WHEN COALESCE(tr.porcentaje, 0) > 0 THEN tr.porcentaje ELSE ret.retencion END), 2)
                            END
                    END
                WHEN COALESCE(ret.iva, '0') = '1' AND COALESCE(tp.iva, 0) > 0 THEN tp.iva
                WHEN COALESCE(tp.base, 0) > 0 THEN tp.base
                WHEN GREATEST(COALESCE(tp.valorpagar, 0) - COALESCE(tp.iva, 0), 0) > 0 THEN ROUND(tp.valorpagar - COALESCE(tp.iva, 0), 2)
                WHEN COALESCE(tp.valorpagar, 0) > 0 THEN tp.valorpagar
                ELSE tr.valor
            END
            WHERE tr.valor > 0
              AND (tr.base IS NULL OR tr.base <= 0)";

        $this->con->update($sql, []);
    }

    public function down(){}
};
