<?php
/**
 * hum_normas pasa a ser la copia de las normas que administra Ideal 10 en
 * ideal-10.com: solo llegan las activas, así que el estado sobra.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->schema->dropColumnIfExists('hum_normas', 'estado');
    }

    public function down(){}
};
