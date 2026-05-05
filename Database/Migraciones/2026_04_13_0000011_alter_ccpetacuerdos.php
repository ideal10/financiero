    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE ccpetacuerdos ADD COLUMN IF NOT EXISTS plan_acuerdo_id smallint(6) not null",[]);
    }

    public function down(){
        $this->con->update("ALTER TABLE ccpetacuerdos DROP COLUMN IF EXISTS plan_acuerdo_id",[]);
    }
};
?>