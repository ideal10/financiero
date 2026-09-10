    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        /* $sql = "SELECT a.*,
        fu.nombre,
        u.id_usu
        FROM hum_auditoria a
        INNER JOIN usuarios u ON u.cc_usu = a.cedula
        INNER JOIN hum_funciones fu ON fu.id = a.hum_funciones_id";
        $auditoria = $this->con->select_all($sql);
        
        $nomina = $this->con->select("SELECT id_opcion as id,modulo FROM opciones WHERE  ruta_opcion = 'gestion-humana/procesos/nomina/menu'");
        $contrato = $this->con->select("SELECT id_opcion as id,modulo FROM opciones WHERE  ruta_opcion = 'gestion-humana/procesos/contratos/menu'");
        $tablaParafiscal = $this->con->select("SELECT id_opcion as id,modulo FROM opciones WHERE  ruta_opcion = 'parametrizacion/nomina/parafiscales/buscar'"); 
        $variableGeneral = $this->con->select("SELECT id_opcion as id,modulo FROM opciones WHERE  ruta_opcion = 'parametrizacion/nomina/generales/buscar'"); 
        $horasMensuales = $this->con->select("SELECT id_opcion as id,modulo FROM opciones WHERE  ruta_opcion = 'parametrizacion/nomina/horas-mensuales/buscar'"); 
        $nivelSalarial = $this->con->select("SELECT id_opcion as id,modulo FROM opciones WHERE  ruta_opcion = 'parametrizacion/nomina/nivel-salarial/buscar'"); 


        $nominaFunciones = [15,5,13,9,6,10,12];
        $contratosFunciones = [4,7,8,5];
        
        foreach ($auditoria as $det) {
            $det['accion'] = strtolower($det['accion']);

            $sql = "INSERT INTO auditoria(
                modulo_id,
                opcion_id,
                usuario_id,
                accion,
                ip,
                nombre_funcion,
                fecha,
                consecutivo
            ) VALUES(?,?,?,?,?,?,?,?)";

            if($det['hum_funciones_id'] == 11){
                $this->con->insert($sql,[
                    $horasMensuales['modulo'],
                    $horasMensuales['id'],
                    $det['id_usu'],
                    $det['accion'],
                    $det['ip'],
                    $det['nombre'],
                    $det['fecha_hora'],
                    $det['consecutivo']
                ]);
            }

            if($det['hum_funciones_id'] == 14){
                $this->con->insert($sql,[
                    $tablaParafiscal['modulo'],
                    $tablaParafiscal['id'],
                    $det['id_usu'],
                    $det['accion'],
                    $det['ip'],
                    $det['nombre'],
                    $det['fecha_hora'],
                    $det['consecutivo']
                ]);
            }

            if($det['hum_funciones_id'] == 3){
                $this->con->insert($sql,[
                    $variableGeneral['modulo'],
                    $variableGeneral['id'],
                    $det['id_usu'],
                    $det['accion'],
                    $det['ip'],
                    $det['nombre'],
                    $det['fecha_hora'],
                    $det['consecutivo']
                ]);
            }

            if($det['hum_funciones_id'] == 2){
                $this->con->insert($sql,[
                    $nivelSalarial['modulo'],
                    $nivelSalarial['id'],
                    $det['id_usu'],
                    $det['accion'],
                    $det['ip'],
                    $det['nombre'],
                    $det['fecha_hora'],
                    $det['consecutivo']
                ]);
            }
            
            if(in_array($det['hum_funciones_id'],$nominaFunciones)){
                $this->con->insert($sql,[
                    $nomina['modulo'],
                    $nomina['id'],
                    $det['id_usu'],
                    $det['accion'],
                    $det['ip'],
                    $det['nombre'],
                    $det['fecha_hora'],
                    $det['consecutivo']
                ]);
            }

            if(in_array($det['hum_funciones_id'],$contratosFunciones)){
                $this->con->insert($sql,[
                    $contrato['modulo'],
                    $contrato['id'],
                    $det['id_usu'],
                    $det['accion'],
                    $det['ip'],
                    $det['nombre'],
                    $det['fecha_hora'],
                    $det['consecutivo']
                ]);
            }
        } */
    }

    public function down(){}
};
?>