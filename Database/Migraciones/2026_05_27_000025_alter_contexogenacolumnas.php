    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE contexogenacolumnas ADD COLUMN IF NOT EXISTS estado varchar(1) NOT NULL DEFAULT 'S'", []);
    }

    public function down(){
        $this->con->update("ALTER TABLE contexogenacolumnas DROP COLUMN IF EXISTS estado", []);
    }
};
?>