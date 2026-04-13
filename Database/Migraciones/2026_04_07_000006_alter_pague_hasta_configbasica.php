    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE IF EXISTS configbasica ADD COLUMN IF NOT EXISTS pague_hasta double not null default '0'",[]);
    }

    public function down(){
        $this->con->update("ALTER TABLE IF EXISTS configbasica DROP COLUMN IF EXISTS pague_hasta",[]);
    }
};
?>