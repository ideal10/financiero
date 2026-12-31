<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class LiquidacionIngresoModel extends Mysql{
        private $intConsecutivo;
        private $intIdComp;
        private $strFecha;
        private $strFechaFinal;
        private $strTercero;
        private $strConcepto;
        private $floatTotal;
        private $intCausacion;
        private $strFechaBusqueda;
        /** The voucher store's message when it refused the voucher. */
        protected string $strMsgComprobante = "";
        public function __construct(){
            parent::__construct();
        }
        public function selectSeccionesPresupuestales(){
            $sql = "SELECT id_seccion_presupuestal as codigo, nombre FROM ".\Modules\Presupuesto\Dependencias\CatalogoDependencias::UNA_POR_CODIGO." dep WHERE estado='S'";
            $request = $this->select_all($sql);
            return $request;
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
        public function selectLiquidaciones(){
            $sql = "SELECT *,id_recaudo as codigo, valortotal as valor FROM tesosinrecaudos WHERE estado = 'S' ORDER BY id_recaudo DESC";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectIngresos(){
            $sql = "SELECT * FROM tesoingresos WHERE estado='S'";
            $request = $this->select_all($sql);
            if(!empty($request)){
                $total = count(is_countable($request) ? $request : (array) $request);
                for ($i=0; $i < $total ; $i++) {
                    $isStatus = false;
                    $codigo = $request[$i]['codigo'];
                    $arrFuentes = [];
                    if($request[$i]['is_cuenta']==2 && $request[$i]['is_tercero'] == 2 || ($request[$i]['is_cuenta']==2 && $request[$i]['is_tercero'] == 1 && $request[$i]['tipo']=="C")){
                        if($request[$i]['tipo']=="S"){
                            $sqlTotalCuenta = "SELECT COALESCE(COUNT(cuentapres),0) as total FROM tesoingresos_det WHERE codigo = '$codigo'";
                            $sqlTotalFuente = "SELECT COALESCE(COUNT(*),0) as total FROM tesoingresos_fuentes WHERE codigo = '$codigo' AND estado = 'S'";
                            $sqlFuentes = "SELECT f.codigo_fuente as codigo, f.nombre
                            FROM tesoingresos_fuentes tf
                            INNER JOIN ccpet_fuentes_cuipo f ON tf.fuente = f.codigo_fuente
                            WHERE codigo = '$codigo' AND estado = 'S' ";
                        }else{
                            $sqlTotalCuenta = "SELECT COALESCE(COUNT(cuentapres),0) as total FROM tesoingresos_det WHERE codigo = '$codigo'";
                            $sqlTotalFuente = "SELECT COALESCE(COUNT(*),0) as total FROM tesoingresos_det WHERE codigo = '$codigo' AND estado = 'S'";
                            $sqlFuentes = "SELECT f.codigo_fuente as codigo, f.nombre,tf.porcentaje,
                            tf.seccion,
                            tf.concepto,
                            tf.cuentapres,
                            cuenta_clasificadora
                            FROM tesoingresos_det tf
                            LEFT JOIN ccpet_fuentes_cuipo f ON tf.fuente = f.codigo_fuente
                            WHERE codigo = '$codigo' AND estado = 'S' ";
                        }
                        $totalCuentas = $this->select($sqlTotalCuenta)['total'];
                        $totalFuentes = $this->select($sqlTotalFuente)['total'];

                        $arrFuentes = $this->select_all($sqlFuentes);
                        if($request[$i]['tipo']=="S"){
                            $sqlCuenta = "SELECT cuentapres,cuenta_clasificadora,porcentaje,seccion,concepto FROM tesoingresos_det WHERE codigo = '$codigo'";
                            $cuenta = $this->select($sqlCuenta);
                            $arrFuentes[0]['cuentapres'] = $cuenta['cuentapres'];
                            $arrFuentes[0]['porcentaje'] = $cuenta['porcentaje'];
                            $arrFuentes[0]['seccion'] = $cuenta['seccion'];
                            $arrFuentes[0]['concepto'] = $cuenta['concepto'];
                            $arrFuentes[0]['cuenta_clasificadora'] = $cuenta['cuenta_clasificadora'];
                        }
                        if($totalCuentas > 0 && $totalFuentes > 0){
                            $isStatus = true;

                        }
                    }else if($request[$i]['is_cuenta']==1 || $request[$i]['is_tercero'] == 1){
                        $isStatus = true;
                        $request[$i]['concepto'] = $this->select("SELECT concepto FROM tesoingresos_det WHERE codigo = '$codigo'")['concepto'];
                    }
                    $request[$i]['is_status'] = $isStatus;
                    $request[$i]['fuentes'] = $arrFuentes;
                }
            }
            return $request;
        }
        /**
         * Opens the liquidation's voucher (type 26, the liquidation's number),
         * whose lines insertLiquidacionDet() adds and saveComprobante() writes.
         */
        public function openComprobante(int $intConsecutivo,string $strFecha,string $strConcepto){
            \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open(
                new \Modules\Contabilidad\Comprobante\ComprobanteKey(26, $intConsecutivo),
                $strFecha,
                $strConcepto
            );
        }
        /**
         * Writes the liquidation's voucher through the voucher store for the
         * user and links the liquidation to its header. A liquidation without
         * lines (one that does not require accounting causation) gets no
         * voucher, as the store refuses an empty one.
         *
         * @return array{status: bool, msg: string}
         */
        public function saveComprobante(int $intConsecutivo, string $strCedula){
            $key = new \Modules\Contabilidad\Comprobante\ComprobanteKey(26, $intConsecutivo);
            if(\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get($key)->lines() === []){
                \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($key);
                return ["status"=>true,"msg"=>""];
            }
            $con = \App\Database::mysqli();
            try {
                $stored = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::save(
                    $key,
                    $con,
                    \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strCedula)
                );
            } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
                return ["status"=>false,"msg"=>$e->getMessage()];
            }
            $this->update("UPDATE tesosinrecaudos SET id_comp=? WHERE id_recaudo=?",[$stored->headerId,$intConsecutivo]);
            return ["status"=>true,"msg"=>""];
        }
        public function insertLiquidacionCab(int $intConsecutivo,string $strFecha,float $floatTotal,string $strConcepto,string $strTercero, string $strMedioPago){
            
            $this->intConsecutivo = $intConsecutivo;
            $this->strFecha = $strFecha;
            $this->strConcepto = $strConcepto;
            $this->floatTotal = $floatTotal;
            $this->strTercero = $strTercero;
            $strYear = explode("-",$strFecha)[0];
            $sql="INSERT INTO tesosinrecaudos (id_comp,fecha,vigencia,tercero,valortotal,concepto,estado,medio_pago)
            VALUES(?,?,?,?,?,?,?,?)";
            $arrData = [$this->intConsecutivo,$this->strFecha,$strYear,$this->strTercero,$this->floatTotal,$this->strConcepto,"S",$strMedioPago];
            $request = $this->insert($sql,$arrData);
            insertAuditoria("teso_auditoria","teso_funciones_id",5,"Crear",$request);
            return $request;
        }
        public function insertLiquidacionDet(int $intConsecutivo,array $arrData,int $intCausacion,int $intConsecLiquid,string $strTercero){
            $this->intConsecutivo = $intConsecutivo;
            $this->intCausacion = $intCausacion;
            $this->strTercero = $strTercero;
            $vigencia = date("Y");
            $request = 0;
            foreach ($arrData as $data) {
                $centroCosto = getCentroCosto($data['centro']['codigo'])['id_cc'];
                $ingreso = $data['ingreso'];
                $fuente = $data['fuente'];
                $fuentes = $ingreso['fuentes'];
                if($intCausacion == 1){
                    $indexConcepto = explode("-",$fuente['concepto'])[0];
                    $idConcepto = $indexConcepto!="" ? $indexConcepto : $ingreso['concepto'];
                    $arrConcepto = getConceptoDet($idConcepto,4,"C",$centroCosto);
                    \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get(new \Modules\Contabilidad\Comprobante\ComprobanteKey(26, $intConsecLiquid))->addByConcept(
                        is_array($arrConcepto) ? $arrConcepto : [],
                        (string) $centroCosto,
                        (float) $data['valor'],
                        (string) $this->strTercero,
                        'Causacion '.strtoupper($ingreso['codigo'])." ".$ingreso['nombre']
                    );
                }
                $sql="INSERT INTO tesosinrecaudos_det (id_recaudo,ingreso,valor,estado,cc,fuente,seccion,cuentapres,cuenta_clasificadora)
                VALUES(?,?,?,?,?,?,?,?,?)";
                $arrValues = [
                    $this->intConsecutivo,
                    $data['ingreso']['codigo'],
                    $data['valor'],'S',
                    $centroCosto,
                    $fuente['codigo'] != "" ? $fuente['codigo'] : "",
                    $data['centro']['codigo'],
                    $fuente['codigo'] != "" ? $fuente['cuentapres'] : "",
                    $fuente['codigo'] != "" ? $fuente['cuenta_clasificadora'] : ""
                ];
                $request = $this->insert($sql,$arrValues);
                
            }
            return $request;
        }
        /**
         * Reverses the liquidation: it is marked reversed, a reversal row is
         * added and the reversal voucher (type 26 plus 2000, the original's
         * number, the reversal's date and concept, the original's lines
         * swapped) is written through the voucher store for the user. The
         * caller runs it in a transaction it commits only when the reversal
         * row is returned; "voucher" means the store refused the voucher,
         * with its message in $strMsgComprobante.
         */
        public function insertReversar(int $intConsecutivo,string $strFecha,string $strConcepto,array $data,string $strCedula){
            $this->intConsecutivo = $intConsecutivo;
            $this->strFecha = $strFecha;
            $this->strConcepto = $strConcepto;
            $this->strMsgComprobante = "";
            $strYear = explode("-",$strFecha)[0];
            $sqlValid  = "SELECT * FROM tesosinrecaudos WHERE tipo_mov = 101 AND estado = 'R' AND id_recaudo='{$this->intConsecutivo}'";
            $requestValid = $this->select($sqlValid);
            if(empty($requestValid)){
                $request = $this->update("UPDATE tesosinrecaudos SET estado=? WHERE id_recaudo='{$this->intConsecutivo}'",['R']);
                if($request == 0){
                    $return = "recaudo";
                    return $return;
                }
                $sql="INSERT INTO tesosinrecaudos (id_recaudo,id_comp,fecha,vigencia,tercero,valortotal,concepto,estado,tipo_mov)
                VALUES(?,?,?,?,?,?,?,?,?)";
                $arrData = [$this->intConsecutivo,0,$this->strFecha,$strYear,$data['tercero'],$data['valortotal'],$this->strConcepto,"R",301];
                $request = $this->insert($sql,$arrData);
                if($request == 0){
                    $return = "recaudo_cab";
                    return $return;
                }else{
                    $arrDetComp = $data['comprobante']['det'];
                    $intNumeroComp = $this->intConsecutivo;
                    $arrLineas = [];
                    foreach ((is_array($arrDetComp) ? $arrDetComp : []) as $det) {
                        $intNumeroComp = (int) $det['numerotipo'];
                        $arrLineas[] = \Modules\Contabilidad\Comprobante\ComprobanteLine::of(
                            (string) $det['cuenta'],
                            (string) $det['tercero'],
                            (string) $det['centrocosto'],
                            "Reversion ".$det['detalle'],
                            (float) $det['valcredito'],
                            (float) $det['valdebito']
                        );
                    }
                    // A liquidation whose voucher had no lines (no accounting causation) gets no reversal voucher: the store refuses an empty one.
                    if($arrLineas !== []){
                        $con = \App\Database::mysqli();
                        try {
                            $stored = (new \Modules\Contabilidad\Comprobante\ComprobanteStore($con))->create(
                                26 + \Modules\Contabilidad\Comprobante\ComprobanteKey::REVERSAL_TYPE_OFFSET,
                                $intNumeroComp,
                                $this->strFecha,
                                $this->strConcepto,
                                $arrLineas,
                                \Modules\Contabilidad\Comprobante\CabeceraTotals::DebitCredit,
                                \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strCedula)
                            );
                        } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
                            $this->strMsgComprobante = $e->getMessage();
                            return "voucher";
                        }
                        $this->update("UPDATE tesosinrecaudos SET id_comp=? WHERE id_recaudo=? AND tipo_mov=?",[$stored->headerId,$this->intConsecutivo,301]);
                    }
                    insertAuditoria("teso_auditoria","teso_funciones_id",5,"Reversar",$this->intConsecutivo);
                    $return = $request;
                }
            }else{
                $return = "existe";
            }
            return $return;
        }
        public function selectRecaudo(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM tesosinrecaudos WHERE id_recaudo = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sqlCompCab = "SELECT * FROM comprobante_cab WHERE id_comp = {$request['id_comp']}";
                $arrComp = $this->select($sqlCompCab);
                // A liquidation without accounting causation has no voucher.
                $arrCompDet = [];
                if(!empty($arrComp)){
                    $sqlCompDet = "SELECT * FROM comprobante_det WHERE numerotipo = {$arrComp['numerotipo']} AND tipo_comp = {$arrComp['tipo_comp']}";
                    $arrCompDet = $this->select_all($sqlCompDet);
                }
                $request['comprobante']['cab'] = $arrComp;
                $request['comprobante']['det'] = $arrCompDet;
            }
            return $request;
        }
        public function updateStatusBuscar(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "UPDATE tesosinrecaudos  SET estado = ? WHERE id_recaudo = $this->intConsecutivo";
            $request = $this->update($sql,["N"]);
            return $request;
        }

        /**
         * Annuls the liquidation's voucher, header and lines, for the user,
         * through the voucher store.
         *
         * @return array{status: bool, msg: string}
         */
        public function anularComprobanteCab(int $intConsecutivo, int $tipoComp, string $strCedula){
            $this->intConsecutivo = $intConsecutivo;
            return \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(
                new \Modules\Contabilidad\Comprobante\ComprobanteKey($tipoComp, $this->intConsecutivo),
                \App\Database::mysqli(),
                $strCedula
            );
        }

        public function selectEditBuscar(int $intConsecutivo){
            $this -> intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM tesosinrecaudos WHERE id_recaudo = $this->intConsecutivo";
            $request = $this->select($sql);
            return $request;
        }
        public function selectSearch($limite_pagina, $pagina_actual,string $strFecha, string $strFechaFinal,string $search, $strSearchIngresos, $estado_actual){
            $limit = $txt_fecha = $txt_search = $inicio = $txt_valorIngreso =$txtestado_actual= "";

            $inicio = ($pagina_actual - 1) * $limite_pagina;

            if ($limite_pagina != "") {
                $limit = "LIMIT $inicio, $limite_pagina";
            }

            if ($strFecha != "" && $strFechaFinal != "") {
                $this->strFechaBusqueda = "AND ts.fecha BETWEEN '$strFecha' AND '$strFechaFinal'";
            }

            if ($search != "") {
                $txt_search = "AND ts.valortotal like '%$search%' OR ts.concepto LIKE '%$search%' OR ts.tercero LIKE '%$search%' ";
                $this->strFechaBusqueda = "";
            }

            if ($strSearchIngresos != ""){
                $txt_valorIngreso = "AND ts.id_recaudo LIKE '%$strSearchIngresos%' ";
                $this->strFechaBusqueda = "";
            }
            if ($estado_actual != ""){
                $txtestado_actual = "AND ts.estado = '$estado_actual'";
                $this->strFechaBusqueda = "";
            }

            $sql = "SELECT *,DATE_FORMAT(ts.fecha,'%d/%m/%Y') as fecha,
            ts.concepto,
            ts.valortotal,
            ts.tercero,
            ts.estado
            FROM tesosinrecaudos ts
            WHERE ts.tipo_mov = '101' $this->strFechaBusqueda $txt_search $txt_valorIngreso $txtestado_actual
            ORDER BY ts.id_recaudo DESC $limit";
            $request = $this->select_all($sql);

            $sqlFullData = "SELECT *,DATE_FORMAT(ts.fecha,'%d/%m/%Y') as fecha,
            ts.concepto,
            ts.valortotal,
            ts.tercero,
            ts.estado
            FROM tesosinrecaudos ts
            WHERE tipo_mov = '101' $this->strFechaBusqueda $txt_search $txt_valorIngreso $txtestado_actual
            ORDER BY ts.id_recaudo";
            $requestFullData = $this->select_all($sqlFullData);

            if(!empty($request)){
                $total = count(is_countable($request) ? $request : (array) $request);
                for ($i=0; $i < $total; $i++) {
                    $request[$i]['nombre'] = getNombreTercero($request[$i]['tercero']);
                    $request[$i]['total_format'] = formatNum($request[$i]['valortotal']);
                }
            }

            $total_registros = count(is_countable($requestFullData) ? $requestFullData : (array) $requestFullData);

            $totalPages = intval($total_registros > 0 && (float) $limite_pagina != 0 ? ceil($total_registros/$limite_pagina) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            return ["data"=>$request,"total"=>$totalPages, "full_data" => $requestFullData];
        }
        public function selectEdit(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM tesosinrecaudos WHERE id_recaudo = $this->intConsecutivo";
            $request = $this->select_all($sql);
            if(!empty($request)){
                $total = count(is_countable($request) ? $request : (array) $request);
                for ($i=0; $i < $total; $i++) {
                    $sqlDet = "SELECT
                    det.ingreso as codigo_ingreso,
                    det.valor,
                    det.estado,
                    det.seccion as codigo_cc,
                    COALESCE(cc.nombre,'') as nombre_centro,
                    det.fuente as codigo_fuente,
                    COALESCE(f.nombre,'') as nombre_fuente,
                    COALESCE(i.nombre,'') as nombre_ingreso
                    FROM tesosinrecaudos_det det
                    LEFT JOIN ".\Modules\Presupuesto\Dependencias\CatalogoDependencias::UNA_POR_CODIGO." cc ON det.seccion = cc.id_seccion_presupuestal
                    LEFT JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
                    LEFT JOIN tesoingresos i ON det.ingreso = i.codigo
                    WHERE id_recaudo = $this->intConsecutivo";

                    if($request[$i]['estado'] == "P"){
                        $sql = "SELECT id_recibos FROM tesosinreciboscaja WHERE estado = 'S' AND id_recaudo = $this->intConsecutivo";
                        $request[$i]['ingreso_interno'] = $this->select($sql)['id_recibos'];
                    }
                    $request[$i]['det'] = $this->select_all($sqlDet);
                    $request[$i]['nombre_tercero'] = getNombreTercero($request[$i]['tercero']);

                }
            }
            return $request;
        }
    }
?>
