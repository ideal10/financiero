<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    session_start();
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class LiquidacionIngresoModel extends Mysql{
        private $intConsecutivo;
        private $strFecha;
        private $strTercero;
        private $strConcepto;
        private $floatTotal;
        private $intCausacion;
        function __construct(){
            parent::__construct();
        }

        public function selectTerceros(){
            $sql="SELECT cedulanit as codigo,
            CASE WHEN razonsocial IS NULL OR razonsocial = ''
            THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
            ELSE razonsocial END AS nombre FROM terceros ORDER BY id_tercero";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectCentroCostos(){
            $sql = "SELECT id_cc as codigo, nombre FROM centrocosto WHERE estado='S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectIngresos(){
            $sql = "SELECT * FROM tesoingresos WHERE estado='S'";
            $request = $this->select_all($sql);
            if(!empty($request)){
                $total = count($request);
                for ($i=0; $i < $total ; $i++) {
                    $isStatus = false;
                    $codigo = $request[$i]['codigo'];
                    $arrFuentes = [];
                    if($request[$i]['is_cuenta']==2 && $request[$i]['is_tercero'] == 2){
                        $sqlTotalCuenta = "SELECT COALESCE(COUNT(cuentapres),0) as total FROM tesoingresos_det WHERE codigo = '$codigo'";
                        $sqlTotalFuente = "SELECT COALESCE(COUNT(*),0) as total FROM tesoingresos_fuentes WHERE codigo = '$codigo' AND estado = 'S'";
                        $totalCuentas = $this->select($sqlTotalCuenta)['total'];
                        $totalFuentes = $this->select($sqlTotalFuente)['total'];
                        $sqlFuentes = "SELECT f.codigo_fuente as codigo, f.nombre
                        FROM tesoingresos_fuentes tf
                        INNER JOIN ccpet_fuentes_cuipo f ON tf.fuente = f.codigo_fuente
                        WHERE codigo = '$codigo' AND estado = 'S' ";
                        //dep($sqlFuentes);exit;
                        $arrFuentes = $this->select_all($sqlFuentes);
                        if($totalCuentas > 0 && $totalFuentes > 0){
                            $isStatus = true;

                        }
                    }else if($request[$i]['is_cuenta']==1 || $request[$i]['is_tercero'] == 1){
                        $isStatus = true;
                    }
                    $request[$i]['is_status'] = $isStatus;
                    $request[$i]['fuentes'] = $arrFuentes;
                }
            }
            return $request;
        }
        public function insertComprobanteCab(int $intConsecutivo,string $strFecha,string $strConcepto,float $floatTotal){
            $this->intConsecutivo = $intConsecutivo;
            $this->strFecha = $strFecha;
            $this->strConcepto = $strConcepto;
            $this->floatTotal = $floatTotal;
            $sql = "INSERT INTO comprobante_cab(numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado)
            VALUES(?,?,?,?,?,?,?,?,?)";
            $arrData = [$this->intConsecutivo,26,$this->strFecha,$this->strConcepto,0,$this->floatTotal,$this->floatTotal,0,1];
            $request = $this->insert($sql,$arrData);
            return $request;
        }
        public function insertLiquidacionCab(int $intConsecutivo,string $strFecha,float $floatTotal,string $strConcepto,string $strTercero){
            insertAuditoria("teso_auditoria","teso_funciones_id",5,"Crear",$intConsecutivo);
            $this->intConsecutivo = $intConsecutivo;
            $this->strFecha = $strFecha;
            $this->strConcepto = $strConcepto;
            $this->floatTotal = $floatTotal;
            $this->strTercero = $strTercero;
            $strYear = explode("-",$strFecha)[0];
            $sql="INSERT INTO tesosinrecaudos (id_comp,fecha,vigencia,tercero,valortotal,concepto,estado)
            VALUES(?,?,?,?,?,?,?)";
            $arrData = [$this->intConsecutivo,$this->strFecha,$strYear,$this->strTercero,$this->floatTotal,$this->strConcepto,"S"];
            $request = $this->insert($sql,$arrData);
            return $request;
        }
        public function insertLiquidacionDet(int $intConsecutivo,array $arrData,int $intCausacion,int $intConsecLiquid,string $strTercero){
            $this->intConsecutivo = $intConsecutivo;
            $this->intCausacion = $intCausacion;
            $this->strTercero = $strTercero;
            $vigencia = date("Y");
            $request = 0;
            foreach ($arrData as $data) {
                if($intCausacion == 1){
                    $arrIngreso = getIngresosDet($data['ingreso']['codigo']);
                    foreach ($arrIngreso as $ingreso) {
                        $arrConcepto = getConceptoDet($ingreso['concepto'],4,"C",$data['centro']['codigo']);
                        foreach($arrConcepto as $concepto){
                            $intPorcentaje = $ingreso['porcentaje'];
                            $debito = 0;
                            $credito = 0;
                            if($concepto['debito'] == "S"){
                                $debito=$data['valor']*($intPorcentaje/100);
                            }else{
                                $credito=$data['valor']*($intPorcentaje/100);
                            }
                            $sql="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,vigencia)
                            VALUES (?,?,?,?,?,?,?,?,?)";
                            $arrValuesDet = [
                                '26 '.$intConsecLiquid,
                                $concepto['cuenta'],
                                $this->strTercero,
                                $data['centro']['codigo'],
                                'Causacion '.strtoupper($data['ingreso']['codigo'])." ".$data['ingreso']['nombre'],
                                $debito,
                                $credito,
                                1,
                                $vigencia
                            ];
                            $this->insert($sql,$arrValuesDet);
                        }
                    }
                }
                $sql="INSERT INTO tesosinrecaudos_det (id_recaudo,ingreso,valor,estado,cc,fuente)
                VALUES(?,?,?,?,?,?)";
                $arrValues = [$this->intConsecutivo,$data['ingreso']['codigo'],$data['valor'],'S',$data['centro']['codigo'],$data['fuente']['codigo']];
                $request = $this->insert($sql,$arrValues);
            }
            return $request;
        }
    }
?>
