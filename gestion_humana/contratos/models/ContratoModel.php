<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class ContratoModel extends Mysql{
        private $intConsecutivo;
        private $strTercero;
        private $intPeriodoId;
        private $strFechaInicio;
        private $strFechaFinal;
        private $strBancoId;
        private $strCuentaBanco;
        private $intCargoId;
        private $strJornada;
        private $strContrato;
        private $intTipoContrato;
        private $strRuta;
        private $intAutomatico;

        function __construct(){
            parent::__construct();
        }

        public function selectCargos(){
            $sql = "SELECT
            c.codcargo as codigo,
            c.nombrecargo as nombre,
            c.clasificacion,
            s.valor,
            s.id_nivel as escala,
            s.nombre as nivel_salarial
            FROM planaccargos c
            INNER JOIN humnivelsalarial s ON s.id_nivel=c.clasificacion
            WHERE c.estado = 'S' AND s.estado = 'S' ORDER BY c.codcargo DESC";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectBancos(){
            $sql = "SELECT codigo, nombre FROM hum_bancosfun WHERE estado='S' ORDER BY CONVERT(codigo, SIGNED INTEGER)";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectPeriodos(){
            $sql = "SELECT id_periodo as codigo,nombre,dias FROM humperiodos ORDER BY id_periodo";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectUnidades(){
            $sql = "SELECT id_cc as codigo, nombre FROM pptouniejecu WHERE estado = 'S' ORDER BY id_cc ASC";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selecSecciones(){
            $sql = "SELECT id_seccion_presupuestal as codigo, nombre,id_unidad_ejecutora as unidad FROM pptoseccion_presupuestal";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectRiesgos(){
            $sql = "SELECT id as codigo, tarifa, detalle as nombre FROM hum_nivelesarl WHERE estado = 'S' ORDER BY id";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectCentros(){
            $sql = "SELECT T1.id_cc as codigo, T1.nombre,T3.id_seccion_presupuestal as seccion
            FROM centrocosto AS T1
            INNER JOIN centrocostos_seccionpresupuestal AS T2 ON T1.id_cc = T2.id_cc
            INNER JOIN pptoseccion_presupuestal AS T3 ON T3.id_seccion_presupuestal = T2.id_sp
            WHERE T1.estado = 'S'  ORDER BY CONVERT(T1.id_cc, SIGNED INTEGER)";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectEdit(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT
            cab.id,
            cab.tercero,
            cab.tipo,
            cab.periodo,
            DATE_FORMAT(cab.fecha_inicial,'%Y-%m-%d') as fecha_inicial,
            DATE_FORMAT(cab.fecha_final,'%Y-%m-%d') as fecha_final,
            cab.banco,
            cab.cuenta,
            cab.cargo_id,
            cab.jornada,
            cab.contrato,
            cab.estado,
            cab.automatico,
            c.nombrecargo as nombre_cargo,
            s.valor as salario,
            s.id_nivel as escala,
            s.nombre as nivel_salarial,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre_tercero,
            b.nombre as nombre_banco,
            p.nombre as nombre_periodo,
            t.direccion,
            t.tipodoc
            FROM hum_contratos cab
            INNER JOIN terceros t ON cab.tercero = t.cedulanit
            INNER JOIN planaccargos c ON cab.cargo_id = c.codcargo
            INNER JOIN humnivelsalarial s ON s.id_nivel=c.clasificacion
            INNER JOIN humperiodos p ON cab.periodo = p.id_periodo
            INNER JOIN hum_bancosfun b ON cab.banco = b.codigo
            WHERE cab.id = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sqlRuta = "SELECT ruta FROM hum_contratos_anexos WHERE documento_id = $this->intConsecutivo AND tipo = 'CONTRATO'";
                $requestRuta = $this->select($sqlRuta);
                $request['anexo'] = !empty($requestRuta) ? $requestRuta['ruta'] : "";
                $request['jornada'] = json_decode($request['jornada'],JSON_UNESCAPED_UNICODE);
                $request['contrato'] = json_decode($request['contrato'],JSON_UNESCAPED_UNICODE);
            }
            return $request;
        }
        public function selectSearch(){

            $sql = "SELECT
            cab.id,
            cab.tercero,
            cab.tipo,
            cab.periodo,
            DATE_FORMAT(cab.fecha_inicial,'%d/%m/%Y') as fecha_inicial,
            DATE_FORMAT(cab.fecha_final,'%d/%m/%Y') as fecha_final,
            cab.banco,
            cab.cuenta,
            cab.cargo_id,
            cab.estado,
            cab.automatico,
            c.nombrecargo as nombre_cargo,
            s.valor as salario,
            s.id_nivel as escala,
            s.nombre as nivel_salarial,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre_tercero,
            b.nombre as nombre_banco,
            p.nombre as nombre_periodo,
            t.direccion,
            t.tipodoc
            FROM hum_contratos cab
            INNER JOIN terceros t ON cab.tercero = t.cedulanit
            INNER JOIN planaccargos c ON cab.cargo_id = c.codcargo
            INNER JOIN humnivelsalarial s ON s.id_nivel=c.clasificacion
            INNER JOIN humperiodos p ON cab.periodo = p.id_periodo
            INNER JOIN hum_bancosfun b ON cab.banco = b.codigo
            ORDER BY cab.id DESC";
            $request = $this->select_all($sql);
            return $request;
        }
        public function insertContrato(string $strTercero, int $intTipoContrato, int $intPeriodoId, string $strFechaInicio, string $strFechaFinal,
            string $strBancoId, string $strCuentaBanco, int $intCargoId, string $strJornada, string $strContrato, int $intAutomatico){

            $this->strTercero = $strTercero;
            $this->intTipoContrato = $intTipoContrato;
            $this->intPeriodoId = $intPeriodoId;
            $this->strFechaInicio = $strFechaInicio;
            $this->strFechaFinal = $strFechaFinal;
            $this->strBancoId = $strBancoId;
            $this->strCuentaBanco = $strCuentaBanco;
            $this->intCargoId = $intCargoId;
            $this->strJornada = $strJornada;
            $this->strContrato = $strContrato;
            $this->intAutomatico = $intAutomatico;
            $sql = "SELECT * FROM hum_contratos WHERE tercero = '$this->strTercero'";
            $request = $this->select($sql);
            $return ="";
            if(empty($request)){
                $sql = "INSERT INTO hum_contratos(tercero,tipo,periodo,fecha_inicial,fecha_final,banco,cuenta,cargo_id,jornada,contrato,automatico)
                VALUES(?,?,?,?,?,?,?,?,?,?,?)";
                $request = $this->insert($sql,[
                    $this->strTercero,
                    $this->intTipoContrato,
                    $this->intPeriodoId,
                    $this->strFechaInicio,
                    $this->strFechaFinal,
                    $this->strBancoId,
                    $this->strCuentaBanco,
                    $this->intCargoId,
                    $this->strJornada,
                    $this->strContrato,
                    $this->intAutomatico,
                ]);
                $return = $request;
            }else{
                $return = "existe";
            }
            return $return;
        }
        public function updateContrato(int $intConsecutivo,string $strTercero, int $intAutomatico){
            $this->intConsecutivo = $intConsecutivo;
            $this->strTercero = $strTercero;
            $this->intAutomatico = $intAutomatico;
            $sql = "SELECT * FROM hum_contratos WHERE id = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sql = "UPDATE hum_contratos SET tercero=?,automatico=? WHERE id = $this->intConsecutivo";
                $request = $this->update($sql,[$this->strTercero,$this->intAutomatico]);
            }
            return $request;
        }
        public function insertRuta($id,$ruta){
            $sql = "INSERT INTO hum_contratos_anexos(tipo,documento_id,ruta) VALUES(?,?,?)";
            $this->intConsecutivo = $id;
            $this->strRuta = $ruta;
            $request = $this->insert($sql,["CONTRATO",$this->intConsecutivo,$this->strRuta]);
            return $request;
        }
        public function updateRuta($id,$ruta){
            $this->intConsecutivo = $id;
            $this->strRuta = $ruta;
            $sql = "SELECT * FROM hum_contratos_anexos WHERE documento_id = $id";
            $request = $this->select($sql);
            if(!empty($request)){
                $sql = "UPDATE  hum_contratos_anexos SET ruta = ? WHERE documento_id =$this->intConsecutivo";
                $request = $this->update($sql,[$this->strRuta]);
            }else{
                $request = $this->insertRuta($id,$ruta);
            }
            return $request;
        }
    }
?>
