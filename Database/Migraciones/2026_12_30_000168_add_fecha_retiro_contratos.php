<?php
/**
 * La fecha de retiro de un contrato, para liquidar las prestaciones de quien se va
 * (Modules\GestionHumana\Prestacion\CalculadoraRetiro). Los retiros que ya existen quedan sin
 * fecha: la entidad la puede escribir en Novedades de contratos.
 *
 * `hum_novedadespagos.calculo` crece porque la cuenta de las cesantías suma más factores.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE hum_contratos_novedades ADD COLUMN IF NOT EXISTS fecha_retiro DATE NULL COMMENT 'El último día que trabajó; solo en los retiros'", []);
        $this->con->update("ALTER TABLE hum_novedadespagos MODIFY calculo VARCHAR(700) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT 'La cuenta, en palabras'", []);
    }

    public function down(){}
};
