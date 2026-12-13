<?php
/**
 * auditoria.accion gains 'reabrir', the action the bank reconciliation logs
 * when a closed one is opened again. Administración › Reportes › Auditoría
 * reads the enum's values for its filter, so it lists the new one by itself.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update(
            "ALTER TABLE auditoria MODIFY accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir')",
            []
        );
    }

    public function down(){
        $this->con->update("UPDATE auditoria SET accion = 'editar' WHERE accion = 'reabrir'", []);
        $this->con->update(
            "ALTER TABLE auditoria MODIFY accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar')",
            []
        );
    }
};
