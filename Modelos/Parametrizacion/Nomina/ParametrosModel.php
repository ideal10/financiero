<?php
    class ParametrosModel extends Mysql{
        public function __construct(){
            parent::__construct();
        }
        public function insertData(array $data){
            $this->delete("DELETE FROM humparametrosliquida");
            $sql = "INSERT INTO humparametrosliquida(sueldo,sub_alimentacion,aux_transporte,cajacompensacion,icbf,sena,iti,esap,arp,
            salud_empleador,salud_empleado,pension_empleado,pension_empleador,provi_cesantias,int_cesantiaspara,aprueba,horas_mensuales,aprendiz_sena,retencion,salario_retroactivo,sub_alimentacion_retroactivo,aux_transporte_retroactivo)
            VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
            $arrData = [
                $data['sueldo'],
                $data['alimentacion'],
                $data['transporte'],
                $data['caja'],
                $data['icbf'],
                $data['sena'],
                $data['instituto'],
                $data['esap'],
                $data['arl'],
                $data['salud_empleador'],
                $data['salud_empleado'],
                $data['pension_empleado'],
                $data['pension_empleador'],
                $data['cesantias'],
                $data['interes_cesantias'],
                $data['aprueba'],
                $data['horas_mensuales'],
                $data['aprendiz_sena'],
                $data['retencion'],
                $data['sueldo_Retro'],
                $data['alimentacion_Retro'],
                $data['transporte_Retro']
            ];
            $request = $this->insert($sql,$arrData);
            return $request;
        }
        public function selectData(){
            $sql = "SELECT * FROM humparametrosliquida";
            $request = $this->select("SELECT * FROM humparametrosliquida");
            $sql_tercero="SELECT CONCAT(razonsocial,' ',nombre1,' ',nombre2,' ',apellido1,' ',apellido2) as nombre, cedulanit as documento
            FROM terceros WHERE cedulanit = '{$request['aprueba']}'";
            $request['tercero'] = $this->select($sql_tercero);
            return $request;
        }
        public function selectHorasMensuales(){
            $sql = "SELECT id as codigo, valor FROM hum_horas_mesuales WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectVariables(){
            $sql = "SELECT codigo, nombre,estado FROM ccpethumvariables WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectParafiscales(){
            $sql = "SELECT codigo, nombre,estado FROM humparafiscalesccpet WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectTerceros(){
            $sql = "SELECT CONCAT(razonsocial,' ',nombre1,' ',nombre2,' ',apellido1,' ',apellido2) as nombre, cedulanit as documento
            FROM terceros WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectRetenciones(){
            $sql = "SELECT id, codigo, nombre FROM tesoretenciones WHERE estado='S' AND nomina ='1' ORDER BY codigo";
            $request = $this->select_all($sql);
            return $request;
        }
    }
?>