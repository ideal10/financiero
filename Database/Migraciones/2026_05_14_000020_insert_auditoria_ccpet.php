    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        /* $sql = "SELECT a.*,
        fu.nombre,
        u.id_usu
        FROM ccpet_auditoria a
        INNER JOIN usuarios u ON u.cc_usu = a.cedula
        INNER JOIN ccpet_funciones fu ON fu.id = a.ccpet_funciones_id";
        $auditoria = $this->con->select_all($sql);
        
        $actoAdmin = $this->con->select("SELECT id_opcion as id,modulo FROM opciones WHERE  ruta_opcion = 'presupuesto/procesos/acto-administrativo/crear'");
        $cdp = $this->con->select("SELECT id_opcion as id,modulo FROM opciones WHERE  ruta_opcion = 'ccp-gestioncdp'");
        $rp = $this->con->select("SELECT id_opcion as id,modulo FROM opciones WHERE  ruta_opcion = 'presupuesto/procesos/registro-presupuestal/menu'");
        $solicitudCdp = $this->con->select("SELECT id_opcion as id,modulo FROM opciones WHERE  ruta_opcion = 'plan-creaSolicitudCdp'"); 
        $solicitudNomina = $this->con->select("SELECT id_opcion as id,modulo FROM opciones WHERE  ruta_opcion = 'gestion-humana/procesos/nomina/menu'"); 
        $registroContrato = $this->con->select("SELECT id_opcion as id,modulo FROM opciones WHERE  ruta_opcion = 'ccp-registroContratoCrear'"); 
        $dependencias = $this->con->select("SELECT id_opcion as id,modulo FROM opciones WHERE  ruta_opcion = 'parametrizacion/presupuesto/dependencias/buscar'"); 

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

            if($det['nombre'] == "Acto Administrativo"){
                $this->con->insert($sql,[
                    $actoAdmin['modulo'],
                    $actoAdmin['id'],
                    $det['id_usu'],
                    $det['accion'],
                    $det['ip'],
                    $det['nombre'],
                    $det['fecha_hora'],
                    $det['consecutivo']
                ]);
            }

            if($det['nombre'] == "Cdp"){
                $this->con->insert($sql,[
                    $cdp['modulo'],
                    $cdp['id'],
                    $det['id_usu'],
                    $det['accion'],
                    $det['ip'],
                    $det['nombre'],
                    $det['fecha_hora'],
                    $det['consecutivo']
                ]);
            }

            if($det['nombre'] == "Rp" || $det['nombre'] == "Registro Presupuestal"){
                $this->con->insert($sql,[
                    $rp['modulo'],
                    $rp['id'],
                    $det['id_usu'],
                    $det['accion'],
                    $det['ip'],
                    $det['nombre'],
                    $det['fecha_hora'],
                    $det['consecutivo']
                ]);
            }

            if($det['nombre'] == "Solicitud Cdp"){
                $this->con->insert($sql,[
                    $solicitudCdp['modulo'],
                    $solicitudCdp['id'],
                    $det['id_usu'],
                    $det['accion'],
                    $det['ip'],
                    $det['nombre'],
                    $det['fecha_hora'],
                    $det['consecutivo']
                ]);
            }

            if($det['nombre'] == "Solicitud Cdp Nomina"){
                $this->con->insert($sql,[
                    $solicitudNomina['modulo'],
                    $solicitudNomina['id'],
                    $det['id_usu'],
                    $det['accion'],
                    $det['ip'],
                    $det['nombre'],
                    $det['fecha_hora'],
                    $det['consecutivo']
                ]);
            }

            if($det['nombre'] == "Registro Contrato"){
                $this->con->insert($sql,[
                    $registroContrato['modulo'],
                    $registroContrato['id'],
                    $det['id_usu'],
                    $det['accion'],
                    $det['ip'],
                    $det['nombre'],
                    $det['fecha_hora'],
                    $det['consecutivo']
                ]);
            }

            if($det['nombre'] == "Dependencias"){
                $this->con->insert($sql,[
                    $dependencias['modulo'],
                    $dependencias['id'],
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