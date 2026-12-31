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
    class IngresoInternoModel extends Mysql{
        private $intConsecutivo;
        private $intIdComp;
        private $intIdRecaudo;
        private $strTipo;
        private $strCuentaBanco;
        private $strCuentaCaja;
        private $strTercero;
        private $strConcepto;
        private $floatTotal;
        private $strFecha;
        private $strFechaFinal;
        private $isSsf;
        private $intInicio;
        private $intPaginas;
        private $intPaginaNow;

        public function __construct(){
            parent::__construct();
        }

        public function selectCentroCostos(){
            $sql = "SELECT id_cc as codigo, nombre FROM centrocosto WHERE estado='S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectRecaudo(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM tesosinrecaudos WHERE id_recaudo = $this->intConsecutivo";
            $request = $this->select($sql);
            return $request;
        }
        public function selectIngresoRecaudo(int $intRecaudo,string $strEstado, string $strMov,$intConsecutivo = ""){
            $condicion = "";
            $this->intConsecutivo = $intConsecutivo;
            if($this->intConsecutivo !=""){
                $condicion =" AND id_recibos = $this->intConsecutivo";
            }
            $sql = "SELECT * FROM trans_sin_recibos_cab
            WHERE id_recaudo = $intRecaudo AND tipo_mov = '$strMov' AND estado = '$strEstado' AND tipo=3 $condicion";
            $request = $this->select($sql);
            return $request;
        }
        public function selectLiquidaciones(){
            $sql = "SELECT *,DATE_FORMAT(fecha,'%d/%m/%Y') as fecha,id_recaudo as codigo
            FROM trans_sin_recaudos_cab
            WHERE estado = 'S'
            ORDER BY id_recaudo DESC";
            $request = $this->select_all($sql);
            if(!empty($request)){
                $total = count(is_countable($request) ? $request : (array) $request);
                for ($i=0; $i < $total; $i++) {
                    $id = $request[$i]['codigo'];
                    $request[$i]['nombre'] = getNombreTercero($request[$i]['tercero']);
                    $request[$i]['total_format'] = formatNum($request[$i]['valortotal']);
                    $sqlDet = "SELECT
                    det.ingreso as codigo_ingreso,
                    det.valor,
                    det.estado,
                    det.cc as codigo_cc,
                    TT.nombre,
                    det.numeral
                    FROM trans_sin_recaudos_det det
                    LEFT JOIN trans_tramites_runt_cab TT ON TT.codigo = det.ingreso AND TT.numeral = det.numeral
                    WHERE id_recaudo = $id
                    ";
                    $requestDet = $this->select_all($sqlDet);
                    $request[$i]['det'] = $requestDet;
                }
            }
            return $request;
        }
        public function selectIngresosReversar(){
            $sql = "SELECT * FROM trans_sin_recibos_cab WHERE estado = 'S' AND tipo = '3' ORDER BY id_recibos DESC";
            $request = $this->select_all($sql);
            return $request;
        }
        public function insertComprobanteCab(string $strFecha,string $strConcepto,float $floatTotal,int $intConsecutivo,$comp =85,$estado = 1){
            $this->strFecha = $strFecha;
            $this->strConcepto = $strConcepto;
            $this->floatTotal = $floatTotal;
            $this->intConsecutivo = $intConsecutivo;
            // Opens the income's voucher; insertReciboDet() adds its lines and saveComprobanteIngreso() writes it.
            \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open(
                new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $comp, $this->intConsecutivo),
                $this->strFecha,
                $this->strConcepto
            );
            return 1;
        }
        /**
         * Writes the income's voucher opened by insertComprobanteCab() through
         * Modules\Contabilidad\Comprobante\ComprobanteStore and links it to the income
         * (id_comp). Called inside the income's transaction, which the caller
         * rolls back on a refusal.
         *
         * @return array{status: bool, msg: string}
         */
        public function saveComprobanteIngreso(int $intConsecutivo,string $strUsuario){
            try{
                $con = \App\Database::mysqli();
                $intIdComp = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::save(
                    new \Modules\Contabilidad\Comprobante\ComprobanteKey(85, $intConsecutivo),
                    $con,
                    \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario)
                )->headerId;
            }catch(\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e){
                return ["status"=>false,"msg"=>$e->getMessage()];
            }
            $this->update("UPDATE trans_sin_recibos_cab SET id_comp=? WHERE id_recibos = $intConsecutivo",[$intIdComp]);
            return ["status"=>true,"msg"=>""];
        }
        public function insertReciboCab(int $intIdComp,string $strFecha,float $floatTotal, string $strTipo,int $intConsecutivo,array $arrBanco, int $id, int $isSsf){
            insertAuditoria("trans_auditoria","trans_funciones_id",45,"Crear",$id,"Ingresos internos","trans_funciones");
            $medio_pago = 1;
            if($isSsf == 1){
                $this->strCuentaBanco = "";
                $this->strCuentaCaja = "";
                $medio_pago = $arrBanco['medio_pago'];

            }else{
                $this->strCuentaBanco = $strTipo == "banco" ? $arrBanco['cuenta'] : "";
                $this->strCuentaCaja = $strTipo == "caja" ? getTesoParametros()['cuentacaja'] : "";
            }

            $arrFecha = explode("-",$strFecha);
            $this->strFecha = $strFecha;
            $this->floatTotal = $floatTotal;
            $this->intIdComp = $intIdComp;
            $this->intConsecutivo = $intConsecutivo;
            $this->strTipo = $strTipo;
            $sql="INSERT INTO trans_sin_recibos_cab (id_comp,fecha,vigencia,id_recaudo,recaudado,cuentacaja,cuentabanco,valor,estado,tipo,mediopago)
            VALUES(?,?,?,?,?,?,?,?,?,?,?)";
            $arrValues = [$this->intIdComp,$this->strFecha,$arrFecha[0],$this->intConsecutivo,$this->strTipo,$this->strCuentaCaja,$this->strCuentaBanco,$this->floatTotal,"S","3", $medio_pago];
            $request = $this->insert($sql,$arrValues);
            return $request;
        }
        public function insertReciboDet(int $intConsecutivo,string $strTercero,string $strFecha, array $arrData,array $arrBanco,string $strTipo, int $isSsf){
            $arrFecha = explode("-",$strFecha);
            $this->isSsf = $isSsf == 1 ? 'SSF' : 'CSF';
            $this->strCuentaBanco = $strTipo == "banco" ? $arrBanco['cuenta'] : "";
            $this->strCuentaCaja = $strTipo == "caja" ? getTesoParametros()['cuentacaja'] : "";
            $this->strTercero = $strTercero;
            $this->strFecha = $strFecha;
            $this->intConsecutivo = $intConsecutivo;
            $return ="";

            foreach ($arrData as $data) {
                $flagPtto = true;
                $flagComp = true;

                //Buscar el porcentaje, cuentapres, fuente y seccion en la tabla trans_tramites_runt_det filtros codigo y numeral
                //en este se busca el los registros que encuentre, tener en cuenta la division compuesta para presupuesto.
                $sqlPresupuesto = "SELECT porcentaje, cuentapres, fuente, seccion, cuenta_clasificadora FROM trans_tramites_runt_det WHERE numeral = '{$data['numeral']}' AND estado = 'S' AND codigo = '{$data['codigo_ingreso']}'";
                $arrPresupuesto = $this->select_all($sqlPresupuesto);

                foreach ($arrPresupuesto as $presupuesto) {
                    
                    
                    $valorPtto = round($data['valor']*$presupuesto['porcentaje']/100 ,2);
                    
                    if($presupuesto['cuentapres'] !="" && $valorPtto > 0){
                        //$intIdSeccion = getSeccionPresupuestoCentro($data['codigo_cc'])['id_sp'];
                        $sqlPtto = "INSERT INTO ppto_trans_sin_recibocajappto (cuenta, idrecibo, valor, vigencia, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto)
                        VALUES(?,?,?,?,?,?,?,?,?)";
                        $arrValuesPtto = [
                            $presupuesto['cuentapres'],
                            $this->intConsecutivo,
                            $valorPtto,
                            $arrFecha[0],
                            $presupuesto['fuente'],
                            $presupuesto['cuenta_clasificadora'],
                            $presupuesto['seccion'],
                            $this->isSsf,
                            1
                        ];
                        $resp = $this->insert($sqlPtto,$arrValuesPtto);
                        if($resp> 0){
                            $flagPtto = true;
                        }else{
                            $flagPtto = false;
                            break;
                        }
                    }
                }

                //$centroCosto = getCentroCosto($data['codigo_cc'])['id_cc'];
                $centroCosto = '01';
                //$idConcepto = explode("-",$data['concepto'])[0];
                //Buscar el concepto contable en la tabla trans_tramites_runt_det filtros codigo y numeral
                //en este solo se busca el primer registro que encuentre, no se hace la division compuesta que esta parametrizada, se asume que son todos iguales para contabilidad.
                $sqlConcepto = "SELECT concepto FROM trans_tramites_runt_det WHERE numeral = '{$data['numeral']}' AND estado = 'S' AND codigo = '{$data['codigo_ingreso']}' limit 1";
                $idConcepto = $this->select($sqlConcepto)['concepto'];

                $arrConcepto = getConceptoDet($idConcepto,14,"TT",$centroCosto);

                foreach($arrConcepto as $concepto){
                    if($concepto['debito'] == "S" && $concepto['tipocuenta'] == "N"){
                        $debito = 0;
                        $credito=$data['valor'];
                        \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get(new \Modules\Contabilidad\Comprobante\ComprobanteKey(85, $this->intConsecutivo))->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of(
                            (string) $concepto['cuenta'],
                            $this->strTercero,
                            $centroCosto,
                            'Ingreso '.strtoupper($data['nombre_ingreso']),
                            (float) $debito,
                            (float) $credito
                        ));
                        $debito = $credito;
                        $credito = 0;
                        \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get(new \Modules\Contabilidad\Comprobante\ComprobanteKey(85, $this->intConsecutivo))->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of(
                            (string) ($strTipo == "banco" ? $this->strCuentaBanco : $this->strCuentaCaja),
                            $this->strTercero,
                            $centroCosto,
                            'Ingreso '.strtoupper($data['nombre_ingreso']),
                            (float) $debito,
                            (float) $credito
                        ));
                    }
                }

                if(!$flagComp){
                    $return = "comp";
                    break;
                }
                if(!$flagPtto){
                    $return = "ptto";
                    break;
                }
                $sql="INSERT into trans_sin_recibos_det (id_recibos,ingreso,valor,estado,numeral) VALUES(?,?,?,?,?)";
                $arrValues = [$this->intConsecutivo,$data['codigo_ingreso'],$data['valor'],"S",$data['numeral']];
                $respDet = $this->insert($sql,$arrValues);
                if($respDet == 0){
                    $return = "det";
                    break;
                }else{
                    $return = $respDet;
                }
            }
            return $return;
        }

        public function insertReflect(int $intConsecutivo,string $strTercero,string $strFecha, array $arrData,array $arrBanco,string $strTipo, int $isSsf,string $strUsuario){
            $arrFecha = explode("-",$strFecha);
            $this->isSsf = $isSsf == 1 ? 'SSF' : 'CSF';
            $this->strCuentaBanco = $strTipo == "banco" ? $arrBanco['cuenta'] : "";
            $this->strCuentaCaja = $strTipo == "caja" ? getTesoParametros()['cuentacaja'] : "";
            $this->strTercero = $strTercero;
            $this->strFecha = $strFecha;
            $this->intConsecutivo = $intConsecutivo;
            $return ="";

            // The voucher's lines are rebuilt and replaced through the store, its header staying.
            $arrLineas = [];

            $sqlDelete = "DELETE FROM ppto_trans_sin_recibocajappto WHERE idrecibo = '{$this->intConsecutivo}'";
            $this->delete($sqlDelete);

            foreach ($arrData as $data) {
                $flagPtto = true;
                $flagComp = true;

                //Buscar el porcentaje, cuentapres, fuente y seccion en la tabla trans_tramites_runt_det filtros codigo y numeral
                //en este se busca el los registros que encuentre, tener en cuenta la division compuesta para presupuesto.
                $sqlPresupuesto = "SELECT porcentaje, cuentapres, fuente, seccion, cuenta_clasificadora FROM trans_tramites_runt_det WHERE numeral = '{$data['numeral']}' AND estado = 'S' AND codigo = '{$data['codigo_ingreso']}'";
                $arrPresupuesto = $this->select_all($sqlPresupuesto);

                foreach ($arrPresupuesto as $presupuesto) {
                    
                    
                    $valorPtto = round($data['valor']*$presupuesto['porcentaje']/100 ,2);
                    
                    if($presupuesto['cuentapres'] !="" && $valorPtto > 0){
                        //$intIdSeccion = getSeccionPresupuestoCentro($data['codigo_cc'])['id_sp'];
                        $sqlPtto = "INSERT INTO ppto_trans_sin_recibocajappto (cuenta, idrecibo, valor, vigencia, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto)
                        VALUES(?,?,?,?,?,?,?,?,?)";
                        $arrValuesPtto = [
                            $presupuesto['cuentapres'],
                            $this->intConsecutivo,
                            $valorPtto,
                            $arrFecha[0],
                            $presupuesto['fuente'],
                            $presupuesto['cuenta_clasificadora'],
                            $presupuesto['seccion'],
                            $this->isSsf,
                            1
                        ];
                        $resp = $this->insert($sqlPtto,$arrValuesPtto);
                        if($resp> 0){
                            $flagPtto = true;
                        }else{
                            $flagPtto = false;
                            break;
                        }
                    }
                }

                //$centroCosto = getCentroCosto($data['codigo_cc'])['id_cc'];
                $centroCosto = '01';
                //$idConcepto = explode("-",$data['concepto'])[0];
                //Buscar el concepto contable en la tabla trans_tramites_runt_det filtros codigo y numeral
                //en este solo se busca el primer registro que encuentre, no se hace la division compuesta que esta parametrizada, se asume que son todos iguales para contabilidad.
                $sqlConcepto = "SELECT concepto FROM trans_tramites_runt_det WHERE numeral = '{$data['numeral']}' AND estado = 'S' AND codigo = '{$data['codigo_ingreso']}' limit 1";
                $idConcepto = $this->select($sqlConcepto)['concepto'];

                $arrConcepto = getConceptoDet($idConcepto,14,"TT",$centroCosto);

                foreach($arrConcepto as $concepto){
                    if($concepto['debito'] == "S" && $concepto['tipocuenta'] == "N"){
                        $debito = 0;
                        $credito=$data['valor'];
                        $arrLineas[] = \Modules\Contabilidad\Comprobante\ComprobanteLine::of(
                            (string) $concepto['cuenta'],
                            $this->strTercero,
                            $centroCosto,
                            'Ingreso '.strtoupper($data['nombre_ingreso']),
                            (float) $debito,
                            (float) $credito
                        );
                        $debito = $credito;
                        $credito = 0;
                        $arrLineas[] = \Modules\Contabilidad\Comprobante\ComprobanteLine::of(
                            (string) ($strTipo == "banco" ? $this->strCuentaBanco : $this->strCuentaCaja),
                            $this->strTercero,
                            $centroCosto,
                            'Ingreso '.strtoupper($data['nombre_ingreso']),
                            (float) $debito,
                            (float) $credito
                        );
                    }
                }

                if(!$flagComp){
                    $return = "comp";
                    break;
                }
                if(!$flagPtto){
                    $return = "ptto";
                    break;
                }
                
            }
            if($return == ""){
                $key = new \Modules\Contabilidad\Comprobante\ComprobanteKey(85, $this->intConsecutivo);
                try{
                    $con = \App\Database::mysqli();
                    $store = new \Modules\Contabilidad\Comprobante\ComprobanteStore($con);
                    $guard = \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario);
                    if($arrLineas !== []){
                        $store->replaceLines($key, $arrLineas, $guard);
                    }else if($store->reader()->headerDates($key) !== []){
                        // An income without accounting lines has no voucher.
                        $store->delete($key, $guard);
                        $this->update("UPDATE trans_sin_recibos_cab SET id_comp=? WHERE id_recibos = $this->intConsecutivo AND tipo_mov <> 301",[0]);
                    }
                }catch(\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e){
                    return ["status"=>false,"msg"=>$e->getMessage()];
                }
            }
            return $return == "" ? $this->intConsecutivo : $return;
        }
        public function insertReversar(int $intConsecutivo, string $strFecha, string $strConcepto,array $data,string $strUsuario){
            $return ="";
            $this->intConsecutivo = $intConsecutivo;
            $this->strFecha = $strFecha;
            $this->strConcepto = $strConcepto;
            // The reversal is kept only when its voucher is written.
            $this->beginTransaction();
            $this->intIdComp = 0;
            $request = $this->update("UPDATE trans_sin_recibos_cab SET estado=? WHERE id_recibos='{$data['recibo']['cab']['id_recibos']}'",['R']);
            if($request == 0){
                $this->rollBack();
                $return = "recibo_cab";
                return $return;
            }
            $request = $this->update("UPDATE trans_sin_recaudos_cab SET estado=? WHERE id_recaudo='{$data['recibo']['cab']['id_recaudo']}'",['S']);
            if($request == 0){
                $this->rollBack();
                $return = "recaudo";
                return $return;
            }
            $request = $this->delete("DELETE FROM ppto_trans_sin_recibocajappto WHERE idrecibo = '{$data['recibo']['cab']['id_recibos']}'");
            if($request == 0){
                $this->rollBack();
                $return = "ptto";
                return $return;
            }

            $sqlInsert = "INSERT INTO trans_sin_recibos_cab(id_recibos,id_comp,fecha,vigencia,id_recaudo,recaudado,cuentacaja,cuentabanco,valor,estado,tipo,tipo_mov)
            VALUES(?,?,?,?,?,?,?,?,?,?,?,?)";
            $arrFecha = explode("-",$this->strFecha);
            $arrValues = [
                $data['recibo']['cab']['id_recibos'],
                $this->intIdComp,
                $this->strFecha,
                $arrFecha[0],
                $data['recibo']['cab']['id_recaudo'],
                $data['recibo']['cab']['recaudado'],
                $data['recibo']['cab']['cuentacaja'],
                $data['recibo']['cab']['cuentabanco'],
                $data['recibo']['cab']['valor'],
                "R",
                $data['recibo']['cab']['tipo'],
                301
            ];
            $requestInsert = $this->insert($sqlInsert,$arrValues);
            if($requestInsert == 0){
                $this->rollBack();
                $return = "recibo";
                return $return;
            }else{
                insertAuditoria("trans_auditoria","trans_funciones_id",45,"Reversar",$requestInsert,"Ingresos internos","trans_funciones");
                $arrDetComp = $data['comprobante']['det'];
                // The reversal voucher (type 85 + 2000, the income's number): the income's lines swapped.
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
                if($arrLineas !== []){
                    try{
                        $con = \App\Database::mysqli();
                        $this->intIdComp = (new \Modules\Contabilidad\Comprobante\ComprobanteStore($con))->create(
                            \Modules\Contabilidad\Comprobante\ComprobanteKey::REVERSAL_TYPE_OFFSET + 85,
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
                    $this->update("UPDATE trans_sin_recibos_cab SET id_comp=? WHERE id_recibos='{$data['recibo']['cab']['id_recibos']}' AND tipo_mov=301",[$this->intIdComp]);
                }
                $this->commit();
                $return = $requestInsert;
            }
            return $return;
        }
        public function updateRecaudo(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql="UPDATE trans_sin_recaudos_cab SET estado=? WHERE id_recaudo=$this->intConsecutivo";
            $request = $this->update($sql,["P"]);
            return $request;
        }
        public function selectIngreso(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM trans_sin_recibos_cab WHERE id_recibos = $this->intConsecutivo";
            $request = $this->select($sql);
            $arrRecibo = [];
            if(!empty($request)){
                $sqlCompCab = "SELECT * FROM comprobante_cab WHERE id_comp ='$request[id_comp]'";
                $arrCompCab = $this->select($sqlCompCab);
                $sqlCompDet = "SELECT * FROM comprobante_det WHERE vigencia ='$request[vigencia]' AND tipo_comp = 85 AND numerotipo = '$arrCompCab[numerotipo]'";
                $arrCompDet = $this->select_all($sqlCompDet);
                $sqlDet = "SELECT * FROM trans_sin_recibos_det WHERE id_recibos = $this->intConsecutivo";
                $arrRecibo['comprobante']['cab'] = $arrCompCab;
                $arrRecibo['comprobante']['det'] = $arrCompDet;
                $arrRecibo['recibo']['cab'] = $request;
                $arrRecibo['recibo']['det'] = $this->select_all($sqlDet);
            }
            return $arrRecibo;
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
            $sql = "SELECT tr.id_recibos,
            tr.id_recaudo,
            DATE_FORMAT(tr.fecha,'%d/%m/%Y') as fecha,
            tsr.concepto,
            tr.valor,
            tsr.tercero,
            tr.estado
            FROM trans_sin_recibos_cab tr
            INNER JOIN trans_sin_recaudos_cab tsr ON tsr.id_recaudo = tr.id_recaudo
            WHERE tr.fecha BETWEEN '$this->strFecha' AND '$this->strFechaFinal'
            AND tr.tipo_mov='101' AND (tsr.tercero like '$search%' OR tsr.concepto like '$search%' OR tr.id_recibos like '$search%')
            ORDER BY tr.id_recibos DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM trans_sin_recibos_cab tr
            INNER JOIN trans_sin_recaudos_cab tsr ON tsr.id_recaudo = tr.id_recaudo
            WHERE tr.fecha BETWEEN '$this->strFecha' AND '$this->strFechaFinal'
            AND tr.tipo_mov='101' AND (tsr.tercero like '$search%' OR tsr.concepto like '$search%' OR tr.id_recibos like '$search%')";

            $totalRecords = $this->select($sqlTotal)['total'];
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$this->intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            $request = $this->select_all($sql);
            if(!empty($request)){
                $total = count(is_countable($request) ? $request : (array) $request);
                for ($i=0; $i < $total; $i++) {
                    $request[$i]['nombre'] = getNombreTercero($request[$i]['tercero']);
                    $request[$i]['total_format'] = formatNum($request[$i]['valor']);
                }
            }
            return ["data"=>$request,"total"=>$totalPages];
        }
        public function getCuentasBancoTransito(){
            $con = new Mysql();
            $sql = "SELECT TB2.razonsocial as nombre,TB1.cuenta,TB1.ncuentaban as cuenta_banco,TB1.tipo, TB1.tercero
            FROM tesobancosctas TB1
            INNER JOIN terceros TB2
            ON TB1.tercero = TB2.cedulanit
            INNER JOIN cuentasnicsp TB3
            ON TB1.cuenta=TB3.cuenta
            WHERE TB1.estado='S' AND TB1.ncuentaban = '085030000195'";
            $request = $con->select_all($sql);
            return $request;
        }
        public function selectEdit(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT tr.id_recibos,
            tr.id_comp,
            tr.id_recaudo,
            tr.fecha,
            cab.concepto,
            tr.valor,
            tsr.tercero,
            tr.estado,
            tr.tipo_mov,
            tr.recaudado,
            tr.cuentabanco,
            tr.mediopago
            FROM trans_sin_recibos_cab tr
            LEFT JOIN comprobante_cab cab ON tr.id_comp = cab.id_comp
            INNER JOIN trans_sin_recaudos_cab tsr ON tsr.id_recaudo = tr.id_recaudo
            WHERE tr.id_recibos = $this->intConsecutivo";
            $request = $this->select_all($sql);
            if(!empty($request)){
                $total = count(is_countable($request) ? $request : (array) $request);
                for ($i=0; $i < $total; $i++) {
                    $id = $request[$i]['id_recaudo'];
                    $idRecibo = $request[$i]['id_recibos'];
                    $request[$i]['nombre'] = getNombreTercero($request[$i]['tercero']);
                    $request[$i]['total_format'] = formatNum($request[$i]['valor']);
                    /* $sqlDet = "SELECT
                        det.ingreso as codigo_ingreso,
                        det.valor,
                        det.estado,
                        det.seccion as codigo_cc,
                        COALESCE(cc.nombre,'') as nombre_centro,
                        det.fuente as codigo_fuente,
                        COALESCE(f.nombre,'') as nombre_fuente,
                        COALESCE(i.nombre,'') as nombre_ingreso
                        FROM trans_sin_recaudos_det det
                        LEFT JOIN pptoseccion_presupuestal cc ON det.seccion = cc.id_seccion_presupuestal
                        LEFT JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
                        INNER JOIN trans_servicios i ON det.ingreso = i.codigo
                        WHERE id_recaudo = $id"; */
                    $sqlDet = "SELECT
                    det.ingreso as codigo_ingreso,
                    det.valor,
                    det.estado,
                    det.cc as codigo_cc,
                    TT.nombre,
                    det.numeral
                    FROM trans_sin_recaudos_det det
                    LEFT JOIN trans_tramites_runt_cab TT ON TT.codigo = det.ingreso AND TT.numeral = det.numeral
                    WHERE id_recaudo = $id";

                    $sqlPres = "SELECT ptto.cuenta,ccpet.nombre,ptto.valor
                    FROM ppto_trans_sin_recibocajappto ptto
                    INNER JOIN cuentasingresosccpetseleccionadas ccpet ON ccpet.codigo = ptto.cuenta
                    WHERE ptto.idrecibo = $idRecibo";
                    $request[$i]['det'] = $this->select_all($sqlDet);
                    $request[$i]['pres'] = $this->select_all($sqlPres);
                }
            }
            return $request;
        }
        public function updateStatus(int $intConsecutivo,int $intComprobante,int $intIdRecaudo,string $strUsuario){
            $this->intConsecutivo = $intConsecutivo;
            $this->intIdComp = $intComprobante;
            $this->intIdRecaudo = $intIdRecaudo;
            // The income is annulled only when its voucher is (header and lines, through the store).
            $this->beginTransaction();
            $request = $this->update("UPDATE trans_sin_recibos_cab SET estado=? WHERE id_recibos='{$this->intConsecutivo}'",['N']);
            $arrAnulado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(
                new \Modules\Contabilidad\Comprobante\ComprobanteKey(85, $this->intConsecutivo),
                \App\Database::mysqli(),
                $strUsuario
            );
            if(!$arrAnulado['status']){
                $this->rollBack();
                return $arrAnulado;
            }
            $request = $this->delete("DELETE FROM ppto_trans_sin_recibocajappto WHERE idrecibo = $this->intConsecutivo");
            $request = $this->update("UPDATE trans_sin_recaudos_cab SET estado=? WHERE id_recaudo='{$this->intIdRecaudo}'",['S']);
            $this->commit();
            return $request;
        }
    }
?>
