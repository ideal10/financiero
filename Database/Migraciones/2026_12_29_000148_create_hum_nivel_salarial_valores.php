<?php
/**
 * El salario de cada nivel, por año (Parametrización > Nómina > Nivel salarial).
 * Antes había uno solo, en humnivelsalarial.valor: cambiarlo para el año nuevo
 * cambiaba también lo que se calculaba del anterior. El que hay hoy queda como el de
 * 2026. Volver a correrla no cambia los niveles que ya tienen salario.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        // Vigencia con signo: la consulta que busca la más cercana resta.
        $this->con->update(
            'CREATE TABLE IF NOT EXISTS hum_nivel_salarial_valores (
                nivel_id MEDIUMINT NOT NULL COMMENT "humnivelsalarial.id_nivel",
                vigencia SMALLINT NOT NULL,
                valor DOUBLE NOT NULL,
                PRIMARY KEY (nivel_id, vigencia)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci',
            []
        );
        $this->con->update(
            'INSERT INTO hum_nivel_salarial_valores (nivel_id, vigencia, valor)
            SELECT n.id_nivel, 2026, n.valor FROM humnivelsalarial n
            WHERE NOT EXISTS (SELECT 1 FROM hum_nivel_salarial_valores v WHERE v.nivel_id = n.id_nivel)',
            []
        );
    }

    public function down(){}
};
