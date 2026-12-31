<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class IngresoInternoModel extends Mysql{
        private $intConsecutivo;
        private $intIdComp;
        private $strTipo;
        private $strCuentaBanco;
        private $strCuentaCaja;
        private $strTercero;
        private $strConcepto;
        private $floatTotal;
        private $strFecha;
        private $strFechaFinal;
        private $isSsf;
        /** The voucher store's message when it refused the voucher. */
        protected string $strMsgComprobante = "";

        public function __construct(){
            parent::__construct();
        }

        /**
         * Annuls the internal income voucher, header and lines, for the
         * user, through the voucher store.
         *
         * @return array{status: bool, msg: string}
         */
        public function anularComprobanteCab($id, string $strCedula, int $tipo_comp = 25){
            return \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(
                new \Modules\Contabilidad\Comprobante\ComprobanteKey($tipo_comp, (int) $id),
                \App\Database::mysqli(),
                $strCedula
            );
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
            $sql = "SELECT * FROM tesosinreciboscaja
            WHERE id_recaudo = $intRecaudo AND tipo_mov = '$strMov' AND estado = '$strEstado' AND tipo=3 $condicion";
            $request = $this->select($sql);
            return $request;
        }
        public function selectLiquidaciones(){
            $sql = "SELECT *,DATE_FORMAT(fecha,'%d/%m/%Y') as fecha,id_recaudo as codigo
            FROM tesosinrecaudos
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
                        det.seccion as codigo_cc,
                        COALESCE(cc.nombre,'') as nombre_centro,
                        det.cc,
                        det.fuente as codigo_fuente,
                        COALESCE(f.nombre,'') as nombre_fuente,
                        COALESCE(i.nombre,'') as nombre_ingreso,
                        det.cuentapres,
                        det.cuenta_clasificadora
                        FROM tesosinrecaudos_det det
                        LEFT JOIN ".\Modules\Presupuesto\Dependencias\CatalogoDependencias::UNA_POR_CODIGO." cc ON det.seccion = cc.id_seccion_presupuestal
                        LEFT JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
                        LEFT JOIN tesoingresos i ON det.ingreso = i.codigo
                        WHERE det.id_recaudo = $id";

                    $requestDet = $this->select_all($sqlDet);
                    foreach($requestDet as &$det){
                        $sql = "SELECT concepto 
                            FROM tesoingresos_det 
                            WHERE codigo = '$det[codigo_ingreso]'
                            AND cuenta_clasificadora = '$det[cuenta_clasificadora]'
                            AND cuentapres = '$det[cuentapres]'
                            AND fuente = '$det[codigo_fuente]'
                            AND seccion = '$det[codigo_cc]'
                        ";
                        $concepto = $this->select($sql)["concepto"];
                        $det["concepto"] = $concepto;
                    }

                    $request[$i]['det'] = $requestDet;
                }
            }
            return $request;
        }
        public function selectIngresosReversar(){
            $sql = "SELECT * FROM tesosinreciboscaja WHERE estado = 'S' AND tipo = '3' ORDER BY id_recibos DESC";
            $request = $this->select_all($sql);
            return $request;
        }
        /**
         * Opens the receipt's voucher (type 25, the receipt's number), whose
         * lines insertReciboDet() adds and saveComprobante() writes.
         */
        public function openComprobante(string $strFecha,string $strConcepto,int $intConsecutivo){
            \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open(
                new \Modules\Contabilidad\Comprobante\ComprobanteKey(25, $intConsecutivo),
                $strFecha,
                $strConcepto
            );
        }
        /**
         * Writes the receipt's voucher through the voucher store for the user
         * and links the receipt to its header. A receipt without lines gets no
         * voucher, as the store refuses an empty one.
         *
         * @return array{status: bool, msg: string}
         */
        public function saveComprobante(int $intConsecutivo, string $strCedula){
            $key = new \Modules\Contabilidad\Comprobante\ComprobanteKey(25, $intConsecutivo);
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
            $this->update("UPDATE tesosinreciboscaja SET id_comp=? WHERE id_recibos=?",[$stored->headerId,$intConsecutivo]);
            return ["status"=>true,"msg"=>""];
        }
        public function insertReciboCab(int $intIdComp,string $strFecha,float $floatTotal, string $strTipo,int $intConsecutivo,array $arrBanco, int $id, int $isSsf){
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
            $sql="INSERT INTO tesosinreciboscaja (id_comp,fecha,vigencia,id_recaudo,recaudado,cuentacaja,cuentabanco,valor,estado,tipo,mediopago)
            VALUES(?,?,?,?,?,?,?,?,?,?,?)";
            $arrValues = [$this->intIdComp,$this->strFecha,$arrFecha[0],$this->intConsecutivo,$this->strTipo,$this->strCuentaCaja,$this->strCuentaBanco,$this->floatTotal,"S","3", $medio_pago];
            $request = $this->insert($sql,$arrValues);
            insertAuditoria("teso_auditoria","teso_funciones_id",6,"Crear",$request);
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
                $centroCosto = $data['cc'];
                $idConcepto = explode("-",$data['concepto'])[0];
                $arrConcepto = getConceptoDet($idConcepto,4,"C",$centroCosto);
                $valorPtto = $data['valor'];

                if($data['cuentapres'] !="" && $valorPtto > 0){
                    //$intIdSeccion = getSeccionPresupuestoCentro($data['codigo_cc'])['id_sp'];
                    $sqlPtto = "INSERT INTO pptosinrecibocajappto (cuenta, idrecibo, valor, vigencia, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto)
                    VALUES(?,?,?,?,?,?,?,?,?)";
                    $arrValuesPtto = [
                        $data['cuentapres'],
                        $this->intConsecutivo,
                        $valorPtto,
                        $arrFecha[0],
                        $data['codigo_fuente'],
                        $data['cuenta_clasificadora'],
                        $data['codigo_cc'],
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

                $draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get(new \Modules\Contabilidad\Comprobante\ComprobanteKey(25, (int) $this->intConsecutivo));
                foreach($arrConcepto as $concepto){
                    if($concepto['debito'] == "S" && $concepto['tipocuenta'] == "N"){
                        $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of(
                            (string) $concepto['cuenta'],
                            (string) $this->strTercero,
                            (string) $centroCosto,
                            'Ingreso '.strtoupper($data['nombre_ingreso']),
                            0.0,
                            (float) $data['valor']
                        ));
                        $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of(
                            (string) ($strTipo == "banco" ? $this->strCuentaBanco : $this->strCuentaCaja),
                            (string) $this->strTercero,
                            (string) $centroCosto,
                            'Ingreso '.strtoupper($data['nombre_ingreso']),
                            (float) $data['valor'],
                            0.0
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
                $sql="INSERT into tesosinreciboscaja_det (id_recibos,ingreso,valor,estado) VALUES(?,?,?,?)";
                $arrValues = [$this->intConsecutivo,$data['codigo_ingreso'],$data['valor'],"S"];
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
        /**
         * Reverses the receipt: the receipt and its collection go back, and
         * the reversal voucher (type 25 plus 2000, the original's number,
         * the reversal's date and concept, the original's lines swapped) is
         * written through the voucher store for the user. The caller runs it
         * in a transaction it commits only when the new receipt row is
         * returned; "voucher" means the store refused the voucher, with its
         * message in $strMsgComprobante.
         */
        public function insertReversar(int $intConsecutivo, string $strFecha, string $strConcepto,array $data, string $strCedula){
            $return ="";
            $this->strMsgComprobante = "";
            $this->intConsecutivo = $intConsecutivo;
            $this->strFecha = $strFecha;
            $this->strConcepto = $strConcepto;
            $intNumeroComp = $this->intConsecutivo;
            $arrLineas = [];
            foreach ($data['comprobante']['det'] as $det) {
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
            $request = $this->update("UPDATE tesosinreciboscaja SET estado=? WHERE id_recibos='{$data['recibo']['cab']['id_recibos']}'",['R']);
            if($request == 0){
                $return = "recibo_cab";
                return $return;
            }
            $request = $this->update("UPDATE tesosinrecaudos SET estado=? WHERE id_recaudo='{$data['recibo']['cab']['id_recaudo']}'",['S']);
            if($request == 0){
                $return = "recaudo";
                return $return;
            }
            $request = $this->delete("DELETE FROM pptosinrecibocajappto WHERE idrecibo = '{$data['recibo']['cab']['id_recibos']}'");
            if($request == 0){
                $return = "ptto";
                return $return;
            }

            $sqlInsert = "INSERT INTO tesosinreciboscaja(id_recibos,id_comp,fecha,vigencia,id_recaudo,recaudado,cuentacaja,cuentabanco,valor,estado,tipo,tipo_mov)
            VALUES(?,?,?,?,?,?,?,?,?,?,?,?)";
            $arrFecha = explode("-",$this->strFecha);
            $arrValues = [
                $data['recibo']['cab']['id_recibos'],
                0,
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
                $return = "recibo";
                return $return;
            }
            // A receipt whose voucher had no lines gets no reversal voucher: the store refuses an empty one.
            if($arrLineas !== []){
                $con = \App\Database::mysqli();
                try {
                    $stored = (new \Modules\Contabilidad\Comprobante\ComprobanteStore($con))->create(
                        25 + \Modules\Contabilidad\Comprobante\ComprobanteKey::REVERSAL_TYPE_OFFSET,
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
                $this->update("UPDATE tesosinreciboscaja SET id_comp=? WHERE id_recibos=? AND tipo_mov=?",[$stored->headerId,$data['recibo']['cab']['id_recibos'],301]);
            }
            insertAuditoria("teso_auditoria","teso_funciones_id",6,"Reversar",$requestInsert);
            $return = $requestInsert;
            return $return;
        }
        public function updateRecaudo(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql="UPDATE tesosinrecaudos SET estado=? WHERE id_recaudo=$this->intConsecutivo";
            $request = $this->update($sql,["P"]);
            return $request;
        }

        public function selectIngreso(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM tesosinreciboscaja WHERE id_recibos = $this->intConsecutivo";
            $request = $this->select($sql);
            $arrRecibo = [];
            if(!empty($request)){
                $sqlCompCab = "SELECT * FROM comprobante_cab WHERE id_comp ='$request[id_comp]'";
                $arrCompCab = $this->select($sqlCompCab);
                $sqlCompDet = "SELECT * FROM comprobante_det WHERE vigencia ='$request[vigencia]' AND tipo_comp = 25 AND numerotipo = '$arrCompCab[numerotipo]'";
                $arrCompDet = $this->select_all($sqlCompDet);
                $sqlDet = "SELECT * FROM tesosinreciboscaja_det WHERE id_recibos = $this->intConsecutivo";
                $arrRecibo['comprobante']['cab'] = $arrCompCab;
                $arrRecibo['comprobante']['det'] = $arrCompDet;
                $arrRecibo['recibo']['cab'] = $request;
                $arrRecibo['recibo']['det'] = $this->select_all($sqlDet);
            }
            return $arrRecibo;
        }

        public function selectSearch($limite_pagina, $pagina_actual, string $strFecha, string $strFechaFinal,string $search,$strSearchIngresos,$estado_actual){
            $limit = $txt_fecha = $txt_search = $inicio = $txt_valorIngreso= $txtestado_actual ="";

            $inicio = ($pagina_actual - 1) * $limite_pagina;

            if ($limite_pagina != "") {
                $limit = "LIMIT $inicio, $limite_pagina";
            }

            if ($strFecha != "" && $strFechaFinal != "") {
                $txt_fecha = "AND tr.fecha BETWEEN '$strFecha' AND '$strFechaFinal' ";
            }

            if ($search != "") {
                $txt_search = "AND tr.valor LIKE '%$search%' OR tsr.concepto LIKE '%$search%' OR tsr.tercero like '%$search%' ";
                $txt_fecha = "";
            }

            if ($strSearchIngresos != ""){
                $txt_valorIngreso = "AND tr.id_recibos  LIKE '%$strSearchIngresos%' ";
                $txt_fecha = "";
            }
            if ($estado_actual != ""){
                $txtestado_actual = "AND tr.estado LIKE '%$estado_actual%'";
            }


            $sql = "SELECT tr.id_recibos,
            tr.id_recaudo,
            DATE_FORMAT(tr.fecha,'%d/%m/%Y') as fecha,
            tsr.concepto,
            tr.valor,
            tsr.tercero,
            tr.estado
            FROM tesosinreciboscaja tr
            INNER JOIN tesosinrecaudos tsr ON tsr.id_recaudo = tr.id_recaudo
            WHERE tr.tipo_mov='101' $txt_fecha $txt_search $txt_valorIngreso $txtestado_actual
            ORDER BY tr.id_recibos DESC $limit";

            $sqlFull = "SELECT tr.id_recibos,
            tr.id_recaudo,
            DATE_FORMAT(tr.fecha,'%d/%m/%Y') as fecha,
            tsr.concepto,
            tr.valor,
            tsr.tercero,
            tr.estado
            FROM tesosinreciboscaja tr
            INNER JOIN tesosinrecaudos tsr ON tsr.id_recaudo = tr.id_recaudo
            WHERE tr.tipo_mov='101' $txt_fecha $txt_search $txt_valorIngreso $txtestado_actual
            ORDER BY tr.id_recibos DESC";

            $requesFull = $this->select_all($sqlFull);
            $request = $this->select_all($sql);

            if(!empty($request)){
                $total = count(is_countable($request) ? $request : (array) $request);
                for ($i=0; $i < $total; $i++) {
                    $request[$i]['nombre'] = getNombreTercero($request[$i]['tercero']);
                    $request[$i]['total_format'] = formatNum($request[$i]['valor']);
                }
            }
            $total_registros = count(is_countable($requesFull) ? $requesFull : (array) $requesFull);

            $totalPages = intval($total_registros > 0 && (float) $limite_pagina != 0 ? ceil($total_registros/$limite_pagina) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            return ["data"=>$request,"full_data"=>$requesFull,"total"=>$totalPages];
        }
        public function selectEdit(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT tr.id_recibos,
            tr.id_recaudo,
            tr.fecha,
            tsr.concepto,
            tr.valor,
            tsr.tercero,
            tr.estado,
            tr.tipo_mov,
            tr.recaudado,
            tr.cuentabanco,
            tsr.medio_pago,
            tr.mediopago
            FROM tesosinreciboscaja tr
            INNER JOIN tesosinrecaudos tsr ON tsr.id_recaudo = tr.id_recaudo
            WHERE tr.id_recibos = $this->intConsecutivo";
            $request = $this->select_all($sql);
            if(!empty($request)){
                $total = count(is_countable($request) ? $request : (array) $request);
                for ($i=0; $i < $total; $i++) {
                    $id = $request[$i]['id_recaudo'];
                    $idRecibo = $request[$i]['id_recibos'];
                    $request[$i]['nombre'] = getNombreTercero($request[$i]['tercero']);
                    $request[$i]['total_format'] = formatNum($request[$i]['valor']);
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
                        INNER JOIN tesoingresos i ON det.ingreso = i.codigo
                        WHERE id_recaudo = $id";

                    $sqlPres = "SELECT ptto.cuenta,ccpet.nombre,ptto.valor
                    FROM pptosinrecibocajappto ptto
                    INNER JOIN cuentasingresosccpetseleccionadas ccpet ON ccpet.codigo = ptto.cuenta
                    WHERE ptto.idrecibo = $idRecibo GROUP BY ptto.id";

                    $request[$i]['det'] = $this->select_all($sqlDet);
                    $request[$i]['pres'] = $this->select_all($sqlPres);
                }
            }
            return $request;
        }
        public function updateStatusBuscar(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "UPDATE tesosinreciboscaja SET estado = ? WHERE id_recibos = $this->intConsecutivo";
            $request = $this->update($sql,["N"]);
            return $request;
        }

        public function changeLiquidacion(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "UPDATE tesosinrecaudos SET estado = ? WHERE id_recaudo = $this->intConsecutivo";
            $request = $this->update($sql,["S"]);
            return $request;
        }

        public function selectEditBuscar(int $intConsecutivo){
             $this -> intConsecutivo = $intConsecutivo;
             $sql = "SELECT * FROM tesosinreciboscaja WHERE id_recibos = $this->intConsecutivo";
             $request = $this->select($sql);
            return $request;
        }
    }
?>
