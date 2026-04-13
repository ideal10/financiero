    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE srvdetalles_facturacion ADD INDEX IF NOT EXISTS idx_corte_tipo_movimiento (corte, tipo_movimiento)",[]);
    }

    public function down(){
        $this->con->update("ALTER TABLE srvdetalles_facturacion DROP INDEX IF EXISTS idx_corte_tipo_movimiento",[]);
    }
};
?>