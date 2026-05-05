    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE ccpethumvariables ADD  COLUMN IF NOT EXISTS servicios varchar(4) not null",[]);
    }

    public function down(){
        $this->con->update("ALTER TABLE ccpethumvariables DROP COLUMN IF EXISTS servicios",[]);
    }
};
?>