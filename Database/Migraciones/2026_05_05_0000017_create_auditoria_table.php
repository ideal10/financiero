<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE auditoria(
            id bigint primary key auto_increment not null,
            modulo_id int not null,
            opcion_id int not null,
            usuario_id int not null,
            accion enum('crear','editar','anular','eliminar','reversar','reflejar','exportar'),
            ip varchar(100) not null,
            nombre_funcion varchar(300),
            fecha datetime not null default CURRENT_TIMESTAMP,
            consecutivo text not null
        )";

        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS auditoria",[]);
    }
};
?>