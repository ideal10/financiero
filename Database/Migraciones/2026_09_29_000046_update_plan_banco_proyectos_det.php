    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "SELECT 
            banco_proyecto_id,
            vigencia 
        FROM 
            plan_inscripcion_proyectos
        WHERE estado = 'S'";
        $inscritos = $this->con->select_all($sql);
        foreach($inscritos as $det){
            $sql = "UPDATE 
                plan_banco_proyectos_det
            SET 
                vigencia = ?
            WHERE 
                banco_proyecto_id = ?";
            $this->con->update($sql,[
                $det["vigencia"],
                $det["banco_proyecto_id"],
            ]);
        }
    }

    public function down(){}
};
?>