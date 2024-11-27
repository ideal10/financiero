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
        private $intDescuento;
        private $strVinculacion;
        private $strPttoPagos;
        private $strPttoSalarios;
        private $intUnidad;
        private $intSeccion;
        private $strCentro;
        private $strTerceroEps;
        private $strTerceroArl;
        private $strTerceroAfp;
        private $strTerceroFondo;
        private $strFechaEps;
        private $strFechaArl;
        private $strFechaAfp;
        private $strFechaFondo;
        private $intCesantias;
        private $intRiesgo;
        private $floatSalud;
        private $floatPension;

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
            $dataRequisitos = $this->selectRequisitos();
            if(!empty($request)){
                $totalCargos = count($request);
                for ($i=0; $i < $totalCargos ; $i++) {
                    $id = $request[$i]['codigo'];
                    $sql = "SELECT hf.id as funciones_id, ht.id as tipo_id, hr.id as requisito_id
                    FROM planaccargos_requisitos pr
                    INNER JOIN hum_caracterizacion_requisito hr ON hr.id = pr.requisito_id
                    INNER JOIN hum_caracterizacion_tipo ht ON ht.id = hr.tipo_id
                    INNER JOIN hum_caracterizacion_funciones hf ON hf.id = ht.funcion_id
                    WHERE hr.estado = 'S' AND ht.estado = 'S' AND hf.estado = 'S' AND pr.cargo_id = $id";
                    $arrCargoRequisitos = $this->select_all($sql);
                    if(!empty($arrCargoRequisitos)){
                        for ($j=0; $j < count($dataRequisitos) ; $j++) {
                            $areas = $dataRequisitos[$j];
                            $tipos = $areas['tipos'];
                            for ($k=0; $k < count($tipos) ; $k++) {
                                $tipo = $tipos[$k];
                                $requisitos = $tipo['requisitos'];
                                for ($l=0; $l < count($requisitos)  ; $l++) {
                                    $requisito = $requisitos[$l];
                                    $cargoReq = array_filter($arrCargoRequisitos,function($e)use($requisito,$areas,$tipo){
                                        return $requisito['id'] == $e['requisito_id'] && $tipo['id'] == $e['tipo_id']
                                        && $areas['id'] == $e['funciones_id'];
                                    });
                                    $requisito['is_checked'] = !empty($cargoReq) ? 1 : 0;
                                    $requisito['checked'] = 0;
                                    $requisitos[$l] = $requisito;
                                }
                                $tipos[$k]['requisitos'] = $requisitos;
                                $tipos[$k]['is_checked'] = !empty(array_filter($requisitos,function($e){return $e['is_checked'] == 1;})) ? 1 : 0;
                            }
                            $dataRequisitos[$j]['tipos'] = $tipos;
                            $dataRequisitos[$j]['is_checked'] = !empty(array_filter($tipos,function($e){return $e['is_checked'] == 1;})) ? 1 : 0;
                        }
                    }
                    $request[$i]['requisitos'] = $dataRequisitos;
                }
            }
            return $request;
        }
        public function selectRequisitos(){
            $sql = "SELECT * FROM hum_caracterizacion_funciones ORDER BY orden";
            $request = $this->select_all($sql);
            $arrData = [];
            if(!empty($request)){
                $total = count($request);
                for ($i=0; $i < $total ; $i++) {
                    $e = $request[$i];
                    $idFuncion = $e['id'];
                    $sqlTipos = "SELECT * FROM hum_caracterizacion_tipo WHERE funcion_id = $idFuncion ORDER BY orden ";
                    $arrTipos = $this->select_all($sqlTipos);
                    if(!empty($arrTipos)){
                        $totalTipos = count($arrTipos);
                        for ($j=0; $j < $totalTipos ; $j++) {
                            $idTipo = $arrTipos[$j]['id'];
                            $sqlRequisitos = "SELECT * FROM hum_caracterizacion_requisito WHERE tipo_id = $idTipo";
                            $arrRequisitos = $this->select_all($sqlRequisitos);
                            $totalRequisitos = count($arrRequisitos);
                            for ($k=0; $k < $totalRequisitos ; $k++) {
                                $arrRequisitos[$k]['is_checked'] = 0;
                            }
                            $arrTipos[$j]['requisitos'] = $arrRequisitos;
                            $arrTipos[$j]['is_checked'] = 0;
                        }
                        $arrTipos = array_values(array_filter($arrTipos,function($e){return !empty($e['requisitos']);}));
                        $request[$i]['tipos'] = $arrTipos;
                        $request[$i]['is_checked'] = 0;
                        array_push($arrData,$request[$i]);
                    }
                }
            }
            return $arrData;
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
            cab.descuento,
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
                $idCargo = $request['cargo_id'];
                $sqlRuta = "SELECT ruta FROM hum_contratos_anexos WHERE documento_id = $this->intConsecutivo AND tipo = 'CONTRATO'";

                $sqlPtto = "SELECT * FROM hum_contratos_ptto WHERE contrato_id = $this->intConsecutivo
                AND fecha = (SELECT MAX(fecha) FROM hum_contratos_ptto WHERE contrato_id =$this->intConsecutivo)";

                $sqlSeguridad = "SELECT *,DATE_FORMAT(fecha_eps,'%Y-%m-%d') as fecha_eps,
                DATE_FORMAT(fecha_afp,'%Y-%m-%d') as fecha_afp,
                DATE_FORMAT(fecha_arl,'%Y-%m-%d') as fecha_arl,
                DATE_FORMAT(fecha_fondo,'%Y-%m-%d') as fecha_fondo
                FROM hum_contratos_seguridad WHERE contrato_id = $this->intConsecutivo
                AND fecha = (SELECT MAX(fecha) FROM hum_contratos_seguridad WHERE contrato_id =$this->intConsecutivo)";

                $requestRuta = $this->select($sqlRuta);

                $sqlRequisitos = "SELECT hf.id as funciones_id, ht.id as tipo_id, hr.id as requisito_id,pr.estado
                    FROM hum_contratos_requisitos pr
                    INNER JOIN hum_caracterizacion_requisito hr ON hr.id = pr.requisito_id
                    INNER JOIN hum_caracterizacion_tipo ht ON ht.id = hr.tipo_id
                    INNER JOIN hum_caracterizacion_funciones hf ON hf.id = ht.funcion_id
                    WHERE hr.estado = 'S' AND ht.estado = 'S' AND hf.estado = 'S' AND
                    pr.documento_id = $this->intConsecutivo AND pr.cargo_id = $idCargo AND pr.tipo ='CONTRATO'";

                $request['anexo'] = !empty($requestRuta) ? $requestRuta['ruta'] : "";
                $request['jornada'] = json_decode($request['jornada'],JSON_UNESCAPED_UNICODE);
                $request['contrato'] = json_decode($request['contrato'],JSON_UNESCAPED_UNICODE);
                $request['ptto'] = $this->select($sqlPtto);
                $request['seguridad']=$this->select($sqlSeguridad);
                $request['requisitos'] = $this->select_all($sqlRequisitos);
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
            string $strBancoId, string $strCuentaBanco, int $intCargoId, string $strJornada, string $strContrato, int $intAutomatico,array $requisitos){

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
                if(!empty($requisitos)){
                    foreach ($requisitos as $e) {
                        $tipos = $e['tipos'];
                        foreach ($tipos as $f) {
                            $req = $f['requisitos'];
                            foreach ($req as $g) {
                                if($g['is_checked'] && $f['is_checked'] && $e['is_checked']){
                                    $sqlReq = "INSERT INTO hum_contratos_requisitos(cargo_id,requisito_id,documento_id,tipo,estado) VALUES(?,?,?,?,?)";
                                    $this->insert($sqlReq,[$this->intCargoId,$g['id'],$return,"CONTRATO",$g['checked']]);
                                }
                            }
                        }
                    }
                }
            }else{
                $return = "existe";
            }
            return $return;
        }
        public function insertPtto(int $intConsecutivo,string $strVinculacion,string $strPttoSalarios,string $strPttoPagos,int $intUnidad,int $intSeccion,string $strCentro){
            $this->intConsecutivo = $intConsecutivo;
            $this->strVinculacion = $strVinculacion;
            $this->strPttoSalarios = $strPttoSalarios;
            $this->strPttoPagos = $strPttoPagos;
            $this->intUnidad = $intUnidad;
            $this->intSeccion = $intSeccion;
            $this->strCentro = $strCentro;
            $sql = "INSERT INTO hum_contratos_ptto(contrato_id,vinculacion,ptto_salario,ptto_pago,unidad_id,seccion_id,cc_id) VALUES(?,?,?,?,?,?,?)";
            $request = $this->insert($sql,[
                $this->intConsecutivo,
                $this->strVinculacion,
                $this->strPttoSalarios,
                $this->strPttoPagos,
                $this->intUnidad,
                $this->intSeccion,
                $this->strCentro
            ]);
            return $request;
        }
        public function insertSeguridad(int $intConsecutivo,string $strTerceroEps,string $strTerceroArl,string $strTerceroAfp,string $strTerceroFondo,string $strFechaEps,string $strFechaArl,string $strFechaAfp,
        string $strFechaFondo,int $intCesantias,int $intRiesgo,float $floatSalud,float $floatPension){
            $this->intConsecutivo = $intConsecutivo;
            $this->strTerceroEps = $strTerceroEps;
            $this->strTerceroArl = $strTerceroArl;
            $this->strTerceroAfp = $strTerceroAfp;
            $this->strTerceroFondo = $strTerceroFondo;
            $this->strFechaEps = $strFechaEps;
            $this->strFechaArl = $strFechaArl;
            $this->strFechaAfp = $strFechaAfp;
            $this->strFechaFondo = $strFechaFondo;
            $this->intCesantias = $intCesantias;
            $this->intRiesgo = $intRiesgo;
            $this->floatSalud = $floatSalud;
            $this->floatPension = $floatPension;
            $sql = "INSERT INTO hum_contratos_seguridad(contrato_id,tercero_eps,tercero_arl,tercero_afp,tercero_fondo,
            fecha_eps,fecha_arl,fecha_afp,fecha_fondo,cesantias,riesgo_id,salud,pension) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)";
            $request = $this->insert($sql,[
                $this->intConsecutivo,
                $this->strTerceroEps,
                $this->strTerceroArl,
                $this->strTerceroAfp,
                $this->strTerceroFondo,
                $this->strFechaEps,
                $this->strFechaArl,
                $this->strFechaAfp,
                $this->strFechaFondo,
                $this->intCesantias,
                $this->intRiesgo,
                $this->floatSalud,
                $this->floatPension,
            ]);
            return $request;
        }
        public function updateContrato(int $intConsecutivo,string $strTercero, int $intAutomatico, array $requisitos,int $intCargoId){
            $this->intConsecutivo = $intConsecutivo;
            $this->strTercero = $strTercero;
            $this->intAutomatico = $intAutomatico;
            $this->intCargoId = $intCargoId;
            $sql = "SELECT * FROM hum_contratos WHERE id = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sql = "UPDATE hum_contratos SET tercero=?,automatico=? WHERE id = $this->intConsecutivo";
                $request = $this->update($sql,[$this->strTercero,$this->intAutomatico]);
                if(!empty($requisitos)){
                    $this->delete("DELETE FROM hum_contratos_requisitos WHERE cargo_id = $this->intCargoId
                    AND documento_id = $this->intConsecutivo AND tipo = 'CONTRATO'");
                    foreach ($requisitos as $e) {
                        $tipos = $e['tipos'];
                        foreach ($tipos as $f) {
                            $req = $f['requisitos'];
                            foreach ($req as $g) {
                                if($g['is_checked'] && $f['is_checked'] && $e['is_checked']){
                                    $sqlReq = "INSERT INTO hum_contratos_requisitos(cargo_id,requisito_id,documento_id,tipo,estado) VALUES(?,?,?,?,?)";
                                    $this->insert($sqlReq,[$this->intCargoId,$g['id'],$this->intConsecutivo,"CONTRATO",$g['checked']]);
                                }
                            }
                        }
                    }
                }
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
