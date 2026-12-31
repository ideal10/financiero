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
    class LiquidacionTramiteModel extends Mysql{
        private $intConsecutivo;
        private $intIngreso;
        private $intIdComp;
        private $strFecha;
        private $strFechaFinal;
        private $strTercero;
        private $strPropietario;
        private $strPlaca;
        private $strConcepto;
        private $floatTotal;
        private $intCausacion;
        private $intInicio;
        private $intPaginas;
        private $intPaginaNow;
        private $strBuscar;
        public function __construct(){
            parent::__construct();
        }

        public function selectSearch(string $intPaginas,string $intPaginaNow,string $strFechaInicial,string $strFechaFinal,string $strBuscar,string $strPlaca,string $strTercero,string $intConsecutivo,$strEstado=""){
            $this->strFecha = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->intPaginas = $intPaginas;
            $this->intPaginaNow = $intPaginaNow;
            $this->strBuscar = $strBuscar;
            $this->strPlaca = $strPlaca;
            $this->strTercero = $strTercero;
            $this->intConsecutivo = $intConsecutivo;
            $strEstado = $strEstado != "" ? " AND cab.estado = 'S'" : "";
            $limit ="";
            $this->intInicio = ($this->intPaginaNow-1)*$this->intPaginas;
            if($this->intPaginas != 0){
                $limit = " LIMIT $this->intInicio,$this->intPaginas";
            }
            $sql = "SELECT cab.*,DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha
            FROM trans_sin_recaudos_cab cab
            LEFT JOIN terceros t ON t.cedulanit = cab.tercero
            WHERE cab.fecha BETWEEN '$this->strFecha' AND '$this->strFechaFinal' AND tipo_mov = '101'
            AND CONCAT(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2, t.razonsocial,t.cedulanit) LIKE '%$this->strTercero%' AND
            (cab.concepto LIKE '$strBuscar%' OR cab.id_recaudo LIKE '$strBuscar%') AND cab.id_recaudo LIKE '$this->intConsecutivo%'
            AND cab.placa LIKE '$this->strPlaca%' $strEstado ORDER BY id_recaudo DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM trans_sin_recaudos_cab cab
            LEFT JOIN terceros t ON t.cedulanit = cab.tercero
            WHERE cab.fecha BETWEEN '$this->strFecha' AND '$this->strFechaFinal' AND tipo_mov = '101'
            AND CONCAT(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2, t.razonsocial,t.cedulanit) LIKE '%$this->strTercero%' AND
            (cab.concepto LIKE '$strBuscar%' OR cab.id_recaudo LIKE '$strBuscar%') AND cab.id_recaudo LIKE '$this->intConsecutivo%' AND cab.placa LIKE '$this->strPlaca%' $strEstado";

            $totalRecords = $this->select($sqlTotal)['total'];
            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            $request = $this->select_all($sql);

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);


            if(!empty($request)){
                $total = count(is_countable($request) ? $request : (array) $request);
                for ($i=0; $i < $total; $i++) {
                    $request[$i]['nombre'] = getNombreTercero($request[$i]['tercero']);
                    $request[$i]['total_format'] = formatNum($request[$i]['valortotal']);
                }
            }
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }
        public function selectIngresosTramites(){
            $sql = "SELECT * FROM trans_tramites_runt WHERE estado='S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectIngreso($codigo){
            $sql = "SELECT *,cab.precio as valor
            FROM trans_tramites_runt_cab as cab, trans_tramites_runt_det as det
            WHERE cab.codigo = '$codigo' AND cab.estado = 'S' AND cab.numeral = det.numeral GROUP BY cab.numeral";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectRecaudo(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM trans_sin_recaudos_cab WHERE id_recaudo = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sqlAuto = "SELECT * FROM trans_automotores au WHERE au.placa = '$request[placa]'";
                $sqlCompCab = "SELECT * FROM comprobante_cab WHERE id_comp = {$request['id_comp']}";
                $arrComp = $this->select($sqlCompCab);
                // A liquidation that does not require causation has no voucher.
                $sqlCompDet = !empty($arrComp) ? "SELECT * FROM comprobante_det WHERE numerotipo = {$arrComp['numerotipo']} AND tipo_comp = {$arrComp['tipo_comp']}" : "";
                $arrCompDet = $sqlCompDet != "" ? $this->select_all($sqlCompDet) : [];
                $request['comprobante']['cab'] = $arrComp;
                $request['comprobante']['det'] = $arrCompDet;
                $arrAuto=$this->select($sqlAuto);
                $arrAuto['propietario'] = $request['propietario'];
                $arrAuto['tipo_tramite_id'] = $request['tramite_id'];
                $arrAuto['fecha'] = $arrAuto['fecha_tramite'];
                $request['auto'] = $arrAuto;
            }
            return $request;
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
                    WHERE det.id_recaudo = $this->intConsecutivo";

                    if($request[$i]['estado'] == "P"){
                        $sql = "SELECT id_recibos FROM trans_sin_recibos_cab WHERE estado = 'S' AND id_recaudo = $this->intConsecutivo";
                        $request[$i]['ingreso_interno'] = $this->select($sql)['id_recibos'];
                    }
                    $request[$i]['det'] = $this->select_all($sqlDet);
                    $request[$i]['nombre_tercero'] = getNombreTercero($request[$i]['tercero']);
                    $sqlAuto = "SELECT * FROM trans_automotores au WHERE au.placa = '{$request[$i]['placa']}'";
                    $arrAuto=$this->select($sqlAuto);
                    $arrAuto['propietario'] = $request[$i]['propietario'];
                    $arrAuto['tipo_tramite_id'] = $request[$i]['tramite_id'];
                    $arrAuto['fecha'] = $arrAuto['fecha_tramite'];
                    $request[$i]['auto'] = $arrAuto;
                }
            }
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
        public function insertLiquidacionCab(int $intConsecutivo,string $strFecha,float $floatTotal,string $strConcepto,string $strTercero, string $strMedioPago,string $strPropietario,string $strPlaca,string $intIngreso){
            insertAuditoria("trans_auditoria","trans_funciones_id",40,"Crear",$intConsecutivo,"Liquidacion ingresos internos","trans_funciones");
            $this->intConsecutivo = $intConsecutivo;
            $this->strFecha = $strFecha;
            $this->strConcepto = $strConcepto;
            $this->floatTotal = $floatTotal;
            $this->strTercero = $strTercero;
            $this->strPropietario = $strPropietario;
            $this->strPlaca = $strPlaca;
            $this->intIngreso = $intIngreso;
            $strYear = explode("-",$strFecha)[0];
            $sql="INSERT INTO trans_sin_recaudos_cab (id_comp,fecha,vigencia,tercero,valortotal,concepto,estado,medio_pago,propietario,placa,tramite_id)
            VALUES(?,?,?,?,?,?,?,?,?,?,?)";
            $arrData = [
                $this->intConsecutivo,
                $this->strFecha,$strYear,
                $this->strTercero,
                $this->floatTotal,
                $this->strConcepto,
                "S",
                $strMedioPago,
                $this->strPropietario,
                $this->strPlaca,
                $this->intIngreso
            ];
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
                $data['valor'] = $data['precio'];
                $centroCosto = '01';
                $ingreso = $data['codigo'];
                if($intCausacion == 1){
                    $idConcepto = $data['concepto'];
                    $arrConcepto = getConceptoDet($idConcepto,14,"TT",$centroCosto);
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
                $sql="INSERT INTO trans_sin_recaudos_cab (id_recaudo,id_comp,fecha,vigencia,tercero,valortotal,concepto,estado,tipo_mov,placa,propietario)
                VALUES(?,?,?,?,?,?,?,?,?,?,?)";
                $arrData = [
                    $this->intConsecutivo,
                    $this->intIdComp,
                    $this->strFecha,
                    $strYear,
                    $data['tercero'],
                    $data['valortotal'],
                    $this->strConcepto,
                    "R",
                    301,
                    $data['placa'],
                    $data['propietario']
                ];
                $request = $this->insert($sql,$arrData);
                if($request == 0){
                    $this->rollBack();
                    $return = "recaudo_cab";
                    return $return;
                }else{
                    insertAuditoria("trans_auditoria","trans_funciones_id",40,"Reversar",$this->intConsecutivo,"Liquidacion ingresos internos","trans_funciones");
                    if($data['auto']['placa'] !=""){$this->InsertEditRegistroAutomotor($data['auto']);}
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
        public function updateStatus(int $intConsecutivo,int $intComprobante,array $data,string $strUsuario){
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
            if($data['placa'] !=""){$this->InsertEditRegistroAutomotor($data);}
            return $request;
        }
        public function InsertEditRegistroAutomotor($data) {
            $name = "";
            $sql_automotor = "SELECT * FROM trans_automotores WHERE id = $data[id]";
            $row_automotor = $this->select($sql_automotor);

            $sql_insert_historial = "INSERT INTO trans_automotores_historial (placa, tipo_tramite_id, dpto, mnpio, fecha_tramite, propietario, tipo_id, clase_id, marca_id, linea_id, combustible_id, color, modelo, cilindraje_id, capacidad_carga, cantidad_pasajeros, potencia_hp, publico_id, carroceria_id, vehiculo_antiguo, blindaje, fecha_blindaje, desmonte_blindaje, fecha_desmonte, numero_motor, numero_chasis, numero_serie, numero_vin, tipo_servicio_id, empresa_vinculadora, fecha_actualizacion, estado, avaluo) VALUES (?,?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            // Datos insert historial
            $data_historial = [
                "$row_automotor[placa]",
                $row_automotor['tipo_tramite_id'],
                "$row_automotor[dpto]",
                "$row_automotor[mnpio]",
                "$row_automotor[fecha_tramite]",
                "$row_automotor[propietario]",
                $row_automotor["tipo_id"],
                $row_automotor["clase_id"],
                $row_automotor["marca_id"],
                $row_automotor["linea_id"],
                $row_automotor["combustible_id"],
                $row_automotor["color"],
                $row_automotor["modelo"],
                $row_automotor["cilindraje_id"],
                $row_automotor["capacidad_carga"],
                $row_automotor["cantidad_pasajeros"],
                $row_automotor["potencia_hp"],
                $row_automotor["publico_id"],
                $row_automotor["carroceria_id"],
                "$row_automotor[vehiculo_antiguo]",
                "$row_automotor[blindaje]",
                "$row_automotor[fecha_blindaje]",
                "$row_automotor[desmonte_blindaje]",
                "$row_automotor[fecha_desmonte]",
                "$row_automotor[numero_motor]",
                "$row_automotor[numero_chasis]",
                "$row_automotor[numero_serie]",
                "$row_automotor[numero_vin]",
                $row_automotor["tipo_servicio_id"],
                "$row_automotor[empresa_vinculadora]",
                "$row_automotor[fecha_actualizacion]",
                "$row_automotor[estado]",
                "$row_automotor[avaluo]"
            ];
            $request_historial = $this->insert($sql_insert_historial, $data_historial);

            if ($request_historial == 0) {
                return false;
            }

            if (!empty($data["factura_compra"])) {
                if (!empty($row_automotor["factura_compra"])) {
                    App\Storage::attempt(fn () => App\Storage::uploads()->delete('informacion/proyectos/temp/' . basename($row_automotor["factura_compra"])));
                }

                $factura_compra = $data["factura_compra"];
                $arr_type = explode("/", $factura_compra["type"]);
                $type = $arr_type[1];
                $name = "factura_compra_placa_".$data["placa"].".".$type;
                App\Storage::attempt(fn () => App\Storage::uploads()->storeUpload($data["factura_compra"], 'informacion/proyectos/temp', $name, overwrite: true));
            }

            $sql_delete = "DELETE FROM trans_automotores WHERE id = $data[id]";
            $this->delete($sql_delete);

            $sql_insert = "INSERT INTO trans_automotores (id, placa, dpto, mnpio, fecha_tramite, propietario, tipo_id, clase_id, marca_id, linea_id, combustible_id, color, modelo, cilindraje_id, capacidad_carga, cantidad_pasajeros, potencia_hp, publico_id, carroceria_id, vehiculo_antiguo, blindaje, fecha_blindaje, desmonte_blindaje, fecha_desmonte, numero_motor, numero_chasis, numero_serie, numero_vin, tipo_servicio_id, empresa_vinculadora, estado, avaluo, factura_compra,tipo_tramite_id) VALUES (?,?,?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $data_insert = [
                $data["id"],
                "$data[placa]",
                "$data[dpto]",
                "$data[mnpio]",
                "$data[fecha]",
                "$data[propietario]",
                $data["tipo_id"],
                $data["clase_id"],
                $data["marca_id"],
                $data["linea_id"],
                $data["combustible_id"],
                "$data[color]",
                "$data[modelo]",
                $data["cilindraje_id"],
                $data["capacidad_carga"],
                $data["cantidad_pasajeros"],
                $data["potencia_hp"],
                $data["publico_id"],
                $data["carroceria_id"],
                "$data[vehiculo_antiguo]",
                "$data[blindaje]",
                "$data[fecha_blindaje]",
                "$data[desmonte_blindaje]",
                "$data[fecha_desmonte]",
                "$data[numero_motor]",
                "$data[numero_chasis]",
                "$data[numero_serie]",
                "$data[numero_vin]",
                $data["tipo_servicio_id"],
                "$data[empresa_vinculadora]",
                "S",
                "$data[avaluo]",
                "$name",
                $data['tipo_tramite_id']
            ];
            $request = $this->insert($sql_insert, $data_insert);

            $sql_funcion = "SELECT id FROM trans_funciones WHERE nombre = 'Registro automotor'";
            $funcion = $this->select($sql_funcion);

            insertAuditoria("trans_auditoria","trans_funciones_id",$funcion["id"],"Editar",$request);

            return $request;
        }

    }
?>
