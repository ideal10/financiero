<?php
/**
 * Marca como certificadas (`A`) las solicitudes de proyecto que figuran
 * pendientes (`S`) y tienen un certificado vigente (`CE`). Quedaron así porque
 * guardar un certificado anulado lo volvía a activar sin tocar su solicitud;
 * ya no se puede (docs/es/planeacion/certificado-proyecto.md).
 *
 * Los números quedan en el registro de errores de PHP. Ejecutarla otra vez no
 * cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const PENDIENTES = "FROM plan_solicitud_proyectos_cab
        WHERE estado = 'S' AND id IN (SELECT solicitud_id FROM contrasolicitudproyecto WHERE estado = 'CE')";

    /** Solo datos. */
    public function usesTransaction(): bool{
        return true;
    }

    public function up(){
        $ids = array_column($this->con->select_all("SELECT id ".self::PENDIENTES." ORDER BY id"), 'id');
        if($ids === []){
            return;
        }
        error_log("Solicitudes de proyecto marcadas como certificadas: ".implode(", ", $ids));
        $marcas = implode(",", array_fill(0, count($ids), "?"));
        $this->con->update("UPDATE plan_solicitud_proyectos_cab SET estado = 'A' WHERE id IN ($marcas)", $ids);
    }

    // No se deshace: no se distinguirían de las certificadas antes.
    public function down(){}
};
