<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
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
        private $intInicio;
        private $intPaginas;
        private $intPaginaNow;
        public function __construct(){
            parent::__construct();
        }

        /**
         * Annuls the voucher whose header id is $id (header and lines) through
         * Modules\Contabilidad\Comprobante\ComprobanteStore, for the user $strUsuario.
         *
         * @return array{status: bool, msg: string}
         */
        public function anularComprobanteCab($id, string $strUsuario){
            $arrComp = $this->select("SELECT tipo_comp, numerotipo FROM comprobante_cab WHERE id_comp = ".intval($id));
            if(empty($arrComp)){
                return ["status"=>false,"msg"=>\Modules\Contabilidad\Comprobante\ComprobanteStore::NOT_FOUND];
            }
            return \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(
                new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $arrComp['tipo_comp'], (int) $arrComp['numerotipo']),
                \App\Database::mysqli(),
                $strUsuario
            );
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
            $sql = "SELECT *,id_recaudo as codigo, valortotal as valor FROM trans_sin_recaudos_cab WHERE estado = 'S' ORDER BY id_recaudo DESC";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectIngresos(){
            $sql = "SELECT * FROM trans_tramites_runt WHERE estado='S'";
            $request = $this->select_all($sql);
            /* if(!empty($request)){
                $total = count($request);
                for ($i=0; $i < $total ; $i++) {
                    $isStatus = false;
                    $codigo = $request[$i]['codigo'];
                    $arrFuentes = [];



                    $sqlTotalCuenta = "SELECT COALESCE(COUNT(cuentapres),0) as total FROM trans_servicios_transito_det WHERE codigo = '$codigo'";

                    $sqlTotalFuente = "SELECT COALESCE(COUNT(*),0) as total FROM trans_servicios_transito_det WHERE codigo = '$codigo' AND estado = 'S'";

                    $sqlFuentes = "SELECT f.codigo_fuente as codigo, f.nombre,tf.porcentaje,
                    tf.seccion,
                    tf.concepto,
                    tf.cuentapres,
                    cuenta_clasificadora
                    FROM trans_servicios_transito_det tf
                    INNER JOIN ccpet_fuentes_cuipo f ON tf.fuente = f.codigo_fuente
                    WHERE codigo = '$codigo' AND estado = 'S' ";


                    $totalCuentas = $this->select($sqlTotalCuenta)['total'];
                    $totalFuentes = $this->select($sqlTotalFuente)['total'];

                    $arrFuentes = $this->select_all($sqlFuentes);
                    if($request[$i]['tipo']=="S"){
                        $sqlCuenta = "SELECT cuentapres,cuenta_clasificadora,porcentaje,seccion,concepto FROM trans_servicios_transito_det WHERE codigo = '$codigo'";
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

                    $request[$i]['is_status'] = $isStatus;
                    $request[$i]['fuentes'] = $arrFuentes;
                }
            } */
            return $request;
        }

        public function searchIngreso($codigo){
            $sql = "SELECT cab.*, det.concepto, det.fuente, det.seccion, det.cuentapres, det.cuenta_clasificadora FROM trans_tramites_runt_cab as cab, trans_tramites_runt_det as det  WHERE cab.codigo = '$codigo' AND cab.estado = 'S' AND cab.codigo = det.codigo group by cab.numeral";
            $request = $this->select_all($sql);
            /* if(!empty($request)){

                $total = count($request);
                $arrFuentes = [];
                for ($i=0; $i < $total ; $i++) {

                    $codigoNum = $request[$i]['numeral'];
                    $sqlConcepto = "SELECT concepto FROM trans_tramites_runt_det WHERE numeral = '$codigoNum' limit 1";
                    $request['concepto'] = $this->select($sqlConcepto)['concepto'];

                    $isStatus = false;


                    $sqlFuentes = "SELECT f.codigo_fuente as codigo, f.nombre,tf.porcentaje,
                    tf.seccion,
                    tf.concepto,
                    tf.cuentapres,
                    tf.cuenta_clasificadora,
                    tf.numeral
                    FROM trans_tramites_runt_det tf
                    INNER JOIN ccpet_fuentes_cuipo f ON tf.fuente = f.codigo_fuente
                    WHERE numeral = '$codigo' AND estado = 'S' ";
                    $arrFuentes[$i] = $this->select_all($sqlFuentes);

                }
                $request['fuentes'] = $arrFuentes;
            } */

            return $request;
        }
        public function insertComprobanteCab(int $intConsecutivo,string $strFecha,string $strConcepto,float $floatTotal,$comp =86,$estado = 1){
            $this->intConsecutivo = $intConsecutivo;
            $this->strFecha = $strFecha;
            $this->strConcepto = $strConcepto;
            $this->floatTotal = $floatTotal;
            $this->intIdComp = $comp;
            // Opens the causation voucher; insertLiquidacionDet() adds its lines and saveComprobanteLiquidacion() writes it.
            \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open(
                new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $this->intIdComp, $this->intConsecutivo),
                $this->strFecha,
                $this->strConcepto
            );
            return 1;
        }
        /**
         * Writes the causation voucher opened by insertComprobanteCab() through
         * Modules\Contabilidad\Comprobante\ComprobanteStore and links it to the liquidation
         * (id_comp). A liquidation that does not require causation has no lines
         * and gets no voucher (id_comp 0). Called inside the liquidation's
         * transaction, which the caller rolls back on a refusal.
         *
         * @return array{status: bool, msg: string}
         */
        public function saveComprobanteLiquidacion(int $intConsecutivo,int $intIdRecaudo,string $strUsuario,int $comp = 86){
            $key = new \Modules\Contabilidad\Comprobante\ComprobanteKey($comp, $intConsecutivo);
            $intIdComp = 0;
            if(\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get($key)->lines() === []){
                \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($key);
            }else{
                try{
                    $con = \App\Database::mysqli();
                    $intIdComp = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::save(
                        $key,
                        $con,
                        \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario)
                    )->headerId;
                }catch(\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e){
                    return ["status"=>false,"msg"=>$e->getMessage()];
                }
            }
            $this->update("UPDATE trans_sin_recaudos_cab SET id_comp=? WHERE id_recaudo = $intIdRecaudo",[$intIdComp]);
            return ["status"=>true,"msg"=>""];
        }
        public function insertLiquidacionCab(int $intConsecutivo,string $strFecha,float $floatTotal,string $strConcepto,string $strTercero, string $strMedioPago){
            insertAuditoria("trans_auditoria","trans_funciones_id",40,"Crear",$intConsecutivo,"Liquidacion ingresos internos","trans_funciones");
            $this->intConsecutivo = $intConsecutivo;
            $this->strFecha = $strFecha;
            $this->strConcepto = $strConcepto;
            $this->floatTotal = $floatTotal;
            $this->strTercero = $strTercero;
            $strYear = explode("-",$strFecha)[0];
            $sql="INSERT INTO trans_sin_recaudos_cab (id_comp,fecha,vigencia,tercero,valortotal,concepto,estado,medio_pago)
            VALUES(?,?,?,?,?,?,?,?)";
            $arrData = [$this->intConsecutivo,$this->strFecha,$strYear,$this->strTercero,$this->floatTotal,$this->strConcepto,"S",$strMedioPago];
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
                //$centroCosto = getCentroCosto($data['centro']['codigo'])['id_cc'];
                $centroCosto = '01';
                $ingreso = $data['codigo'];
                if($intCausacion == 1){

                    $idConcepto = $data['concepto'];
                    $arrConcepto = getConceptoDet($idConcepto,14,"TT",$centroCosto);
                    //dep($arrConcepto);exit();
                    foreach($arrConcepto as $concepto){
                        $debito = $concepto['debito'] == "S" ?$data['valor'] : 0 ;
                        $credito = $concepto['debito'] != "S" ?$data['valor'] : 0 ;
                        \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get(new \Modules\Contabilidad\Comprobante\ComprobanteKey(86, $intConsecLiquid))
                            ->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of(
                                (string) $concepto['cuenta'],
                                $this->strTercero,
                                $centroCosto,
                                'Causacion '.$data['nombre'],
                                (float) $debito,
                                (float) $credito
                            ));
                    }
                }
                $data['cuenta_clasificadora'] = $data['cuenta_clasificadora'] == "" ? '' : $data['cuenta_clasificadora'];
                $sql="INSERT INTO trans_sin_recaudos_det (id_recaudo,ingreso,valor,estado,cc,fuente,seccion,cuentapres,cuenta_clasificadora,numeral)
                VALUES(?,?,?,?,?,?,?,?,?,?)";
                $arrValues = [
                    $this->intConsecutivo,
                    $ingreso,
                    $data['valor'],
                    'S',
                    $centroCosto,
                    $data['fuente'],
                    $data['seccion'],
                    $data['cuentapres'],
                    $data['cuenta_clasificadora'],
                    $data['numeral']
                ];
                $request = $this->insert($sql,$arrValues);
            }
            return $request;
        }
        public function insertLiquidacionDetReflect(int $intConsecutivo,array $arrData,int $intCausacion,string $strTercero,string $strUsuario){
            $this->intConsecutivo = $intConsecutivo;
            $this->intCausacion = $intCausacion;
            $this->strTercero = $strTercero;
            $vigencia = date("Y");
            $request = 0;

            // The voucher's lines are rebuilt and replaced through the store, its header staying.
            $arrLineas = [];

            foreach ($arrData as $data) {
                //$centroCosto = getCentroCosto($data['centro']['codigo'])['id_cc'];
                $centroCosto = $data['centro_costo'];
                $ingreso = $data['ingreso']['codigo'];
                if($intCausacion == 1){
                    //Buscar el concepto contable en la tabla trans_tramites_runt_det filtros codigo y numeral
                    //en este casi solo se busca el primer registro que encuentre, no se hace la division compuesta que esta parametrizada, se asume que son todos iguales para contabilidad.
                    $sqlConcepto = "SELECT concepto FROM trans_tramites_runt_det WHERE numeral = '{$data['numeral']}' AND estado = 'S' AND codigo = '{$ingreso}' limit 1";
                    $idConcepto = $this->select($sqlConcepto)['concepto'];

                    //buscar las cuentas contables.
                    $arrConcepto = getConceptoDet($idConcepto,14,"TT",$centroCosto);
                    //eliminar detlles guardados

                    foreach($arrConcepto as $concepto){
                        $debito = $concepto['debito'] == "S" ?$data['valor'] : 0 ;
                        $credito = $concepto['debito'] != "S" ?$data['valor'] : 0 ;
                        $arrLineas[] = \Modules\Contabilidad\Comprobante\ComprobanteLine::of(
                            (string) $concepto['cuenta'],
                            $this->strTercero,
                            (string) $centroCosto,
                            'Causacion '.$data['nombre'],
                            (float) $debito,
                            (float) $credito
                        );
                    }
                }
                /* $sql="INSERT INTO trans_sin_recaudos_det (id_recaudo,ingreso,valor,estado,cc,fuente,seccion,cuentapres,cuenta_clasificadora)
                VALUES(?,?,?,?,?,?,?,?,?)";
                $arrValues = [
                    $this->intConsecutivo,
                    $ingreso,
                    $data['valor'],'S',
                    $centroCosto,'',
                    '',
                    '',
                    ''
                ];
                $request = $this->insert($sql,$arrValues); */
            }
            $key = new \Modules\Contabilidad\Comprobante\ComprobanteKey(86, $this->intConsecutivo);
            try{
                $con = \App\Database::mysqli();
                $store = new \Modules\Contabilidad\Comprobante\ComprobanteStore($con);
                $guard = \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario);
                if($arrLineas !== []){
                    $store->replaceLines($key, $arrLineas, $guard);
                    $request = 1;
                }else if($intCausacion != 1 && $store->reader()->headerDates($key) !== []){
                    // A liquidation that no longer requires causation has no voucher.
                    $store->delete($key, $guard);
                    $this->update("UPDATE trans_sin_recaudos_cab SET id_comp=? WHERE id_recaudo = $this->intConsecutivo AND tipo_mov <> 301",[0]);
                    $request = 1;
                }
            }catch(\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e){
                return ["status"=>false,"msg"=>$e->getMessage()];
            }
            return $request;
        }
        public function insertReversar(int $intConsecutivo,string $strFecha,string $strConcepto,array $data,string $strUsuario){
            $this->intConsecutivo = $intConsecutivo;
            $this->strFecha = $strFecha;
            $this->strConcepto = $strConcepto;
            $strYear = explode("-",$strFecha)[0];
            $sqlValid  = "SELECT * FROM trans_sin_recaudos_cab WHERE tipo_mov = 101 AND estado = 'R' AND id_recaudo='{$this->intConsecutivo}'";
            $requestValid = $this->select($sqlValid);
            if(empty($requestValid)){
                // The reversal is kept only when its voucher is written.
                $this->beginTransaction();
                $this->intIdComp = 0;
                $request = $this->update("UPDATE trans_sin_recaudos_cab SET estado=? WHERE id_recaudo='{$this->intConsecutivo}'",['R']);
                if($request == 0){
                    $this->rollBack();
                    $return = "recaudo";
                    return $return;
                }
                $sql="INSERT INTO trans_sin_recaudos_cab (id_recaudo,id_comp,fecha,vigencia,tercero,valortotal,concepto,estado,tipo_mov)
                VALUES(?,?,?,?,?,?,?,?,?)";
                $arrData = [$this->intConsecutivo,$this->intIdComp,$this->strFecha,$strYear,$data['tercero'],$data['valortotal'],$this->strConcepto,"R",301];
                $request = $this->insert($sql,$arrData);
                if($request == 0){
                    $this->rollBack();
                    $return = "recaudo_cab";
                    return $return;
                }else{
                    insertAuditoria("trans_auditoria","trans_funciones_id",40,"Reversar",$this->intConsecutivo,"Liquidacion ingresos internos","trans_funciones");
                    $arrDetComp = $data['comprobante']['det'];
                    if(count(is_countable($arrDetComp) ? $arrDetComp : (array) $arrDetComp) > 0){
                        // The reversal voucher (type 86 + 2000, the liquidation's number): the causation lines swapped.
                        $arrLineas = [];
                        foreach ($arrDetComp as $det) {
                            $arrLineas[] = new \Modules\Contabilidad\Comprobante\ComprobanteLine(
                                (string) $det['cuenta'],
                                (string) $det['tercero'],
                                (string) $det['centrocosto'],
                                "Reversion ".$det['detalle'],
                                (string) $det['valcredito'],
                                (string) $det['valdebito']
                            );
                        }
                        try{
                            $con = \App\Database::mysqli();
                            $this->intIdComp = (new \Modules\Contabilidad\Comprobante\ComprobanteStore($con))->create(
                                \Modules\Contabilidad\Comprobante\ComprobanteKey::REVERSAL_TYPE_OFFSET + (int) $data['comprobante']['cab']['tipo_comp'],
                                $this->intConsecutivo,
                                $this->strFecha,
                                $this->strConcepto,
                                $arrLineas,
                                \Modules\Contabilidad\Comprobante\CabeceraTotals::DebitCredit,
                                \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario)
                            )->headerId;
                        }catch(\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e){
                            $this->rollBack();
                            return ["status"=>false,"msg"=>$e->getMessage()];
                        }
                        $this->update("UPDATE trans_sin_recaudos_cab SET id_comp=? WHERE id_recaudo='{$this->intConsecutivo}' AND tipo_mov=301",[$this->intIdComp]);
                    }
                    $this->commit();
                    $return = $request;
                }
            }else{
                $return = "existe";
            }
            return $return;
        }
        public function selectRecaudo(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM trans_sin_recaudos_cab WHERE id_recaudo = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sqlCompCab = "SELECT * FROM comprobante_cab WHERE id_comp = {$request['id_comp']}";
                $arrComp = $this->select($sqlCompCab);
                // A liquidation that does not require causation has no voucher.
                $sqlCompDet = !empty($arrComp) ? "SELECT * FROM comprobante_det WHERE numerotipo = {$arrComp['numerotipo']} AND tipo_comp = {$arrComp['tipo_comp']}" : "";
                $arrCompDet = $sqlCompDet != "" ? $this->select_all($sqlCompDet) : [];
                $request['comprobante']['cab'] = $arrComp;
                $request['comprobante']['det'] = $arrCompDet;
            }
            return $request;
        }
        public function selectSearch(string $intPaginas,string $intPaginaNow,string $strFechaInicial,string $strFechaFinal,string $search){
            $this->strFecha = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->intPaginas = $intPaginas;
            $this->intPaginaNow = $intPaginaNow;
            $limit ="";
            $this->intInicio = ($this->intPaginaNow-1)*$this->intPaginas;
            if($this->intPaginas != 0){
                $limit = " LIMIT $this->intInicio,$this->intPaginas";
            }
            $sql = "SELECT *,DATE_FORMAT(fecha,'%d/%m/%Y') as fecha
            FROM trans_sin_recaudos_cab
            WHERE fecha BETWEEN '$this->strFecha' AND '$this->strFechaFinal' AND tipo_mov = '101'
            AND (tercero LIKE '$search%' OR concepto LIKE '$search%' OR id_recaudo LIKE '$search%')
            ORDER BY id_recaudo DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM trans_sin_recaudos_cab
            WHERE fecha BETWEEN '$this->strFecha' AND '$this->strFechaFinal' AND tipo_mov = '101'
            AND (tercero LIKE '$search%' OR concepto LIKE '$search%' OR id_recaudo LIKE '$search%')";
            $totalRecords = $this->select($sqlTotal)['total'];
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$this->intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            $request = $this->select_all($sql);

            if(!empty($request)){
                $total = count(is_countable($request) ? $request : (array) $request);
                for ($i=0; $i < $total; $i++) {
                    $request[$i]['nombre'] = getNombreTercero($request[$i]['tercero']);
                    $request[$i]['total_format'] = formatNum($request[$i]['valortotal']);
                }
            }
            return ["data"=>$request,"total"=>$totalPages];
        }
        public function selectEdit(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM trans_sin_recaudos_cab WHERE id_recaudo = $this->intConsecutivo";
            $request = $this->select_all($sql);
            if(!empty($request)){
                $total = count(is_countable($request) ? $request : (array) $request);
                for ($i=0; $i < $total; $i++) {
                    $sqlDet = "SELECT
                    det.ingreso as codigo_ingreso,
                    det.valor,
                    det.estado,
                    det.cc as codigo_cc,
                    TT.nombre,
                    det.numeral,
                    det.fuente,
                    det.seccion,
                    det.cuentapres
                    FROM trans_sin_recaudos_det det
                    LEFT JOIN trans_tramites_runt_cab TT ON TT.codigo = det.ingreso AND TT.numeral = det.numeral
                    WHERE id_recaudo = $this->intConsecutivo";

                    if($request[$i]['estado'] == "P"){
                        $sql = "SELECT id_recibos FROM trans_sin_recibos_cab WHERE estado = 'S' AND id_recaudo = $this->intConsecutivo";
                        $request[$i]['ingreso_interno'] = $this->select($sql)['id_recibos'];
                    }
                    $request[$i]['det'] = $this->select_all($sqlDet);
                    $request[$i]['nombre_tercero'] = getNombreTercero($request[$i]['tercero']);

                }
            }
            return $request;
        }
        public function updateStatus(int $intConsecutivo,int $intComprobante,string $strUsuario){
            $this->intConsecutivo = $intConsecutivo;
            $this->intIdComp = $intComprobante;
            // The liquidation is annulled only when its voucher is (header and lines, through the store).
            $this->beginTransaction();
            $request = $this->update("UPDATE trans_sin_recaudos_cab SET estado=? WHERE id_recaudo='{$this->intConsecutivo}'",['N']);
            $arrAnulado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(
                new \Modules\Contabilidad\Comprobante\ComprobanteKey(86, $this->intConsecutivo),
                \App\Database::mysqli(),
                $strUsuario
            );
            if(!$arrAnulado['status']){
                $this->rollBack();
                return $arrAnulado;
            }
            $this->commit();
            return $request;
        }
    }
?>
