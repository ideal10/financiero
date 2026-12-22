<?php
/**
 * Renames to "Documentos de Calidad" the menu option that opens
 * meci-gestiondocbusca.php. It was called "Gestión Documental", the name of
 * the archive menu (Modules\Mipg\GestionDocumental), but it keeps the
 * procedures, policies and forms of the quality system. The option has no
 * llave, so the menu sync (Variables.php) does not name it.
 *
 * Running it again changes nothing.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update(
            "UPDATE opciones SET nom_opcion = 'Documentos de Calidad'
            WHERE tipo = 1 AND (llave = '' OR llave IS NULL)
            AND ruta_opcion IN ('meci-gestiondocbusca', 'meci-gestiondocbusca.php')",
            []
        );
    }

    public function down(){}
};
