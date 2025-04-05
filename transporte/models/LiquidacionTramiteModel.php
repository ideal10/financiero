<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
    session_start();
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class LiquidacionTramiteModel extends Mysql{
        private $intConsecutivo;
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
        function __construct(){
            parent::__construct();
        }

        public function selectSearch(string $intPaginas,string $intPaginaNow,string $strBuscar,string $strFechaInicial,string $strFechaFinal,string $strCodigo,string $strTercero){
            $this->intPaginas = $intPaginas;
            $this->intPaginaNow = $intPaginaNow;
            $this->strBuscar = $strBuscar;
            $limit ="";

            $this->intInicio = ($this->intPaginaNow-1)*$this->intPaginas;
            if($this->intPaginas != 0){
                $limit = " LIMIT $this->intInicio,$this->intPaginas";
            }
            $sql = "SELECT
            te.cedula,
            te.id,
            te.concepto,
            te.ruta,
            te.estado,
            DATE_FORMAT(te.fecha,'%d/%m/%Y') as fecha,
            CASE
                WHEN tr.razonsocial IS NULL OR tr.razonsocial = ''
                    THEN CONCAT(tr.nombre1,' ',tr.nombre2,' ',tr.apellido1,' ',tr.apellido2)
                    ELSE tr.razonsocial
                END AS nombre
            FROM teso_notificacion_embargo te
            INNER JOIN terceros tr ON tr.cedulanit = te.cedula
            WHERE CONCAT(tr.nombre1,tr.nombre2,tr.apellido1,tr.apellido2,te.cedula) LIKE '%$strTercero%'
            AND te.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND te.id LIKE '$strCodigo%'
            AND te.concepto LIKE '$strBuscar%'
            ORDER BY id DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM teso_notificacion_embargo te
            INNER JOIN terceros tr ON tr.cedulanit = te.cedula
            WHERE CONCAT(tr.nombre1,tr.nombre2,tr.apellido1,tr.apellido2,te.cedula) LIKE '%$strTercero%'
            AND te.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND te.id LIKE '$strCodigo%'
            AND te.concepto LIKE '$strBuscar%'";

            $totalRecords = $this->select($sqlTotal)['total'];
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            $request = $this->select_all($sql);
            $total =count($request);

            for ($i=0; $i < $total; $i++) { $request[$i]['is_status'] = $request[$i]['estado'] =="S"? 1 : 0;}
            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {$startPage = max(1, $totalPages - CANT_BTNS + 1);}
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = array("data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages);
            return $arrResponse;
        }
        public function selectIngresosTramites(){
            $sql = "SELECT * FROM trans_tramites_runt WHERE estado='S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectIngreso($codigo){
            $sql = "SELECT cab.*, det.concepto FROM trans_tramites_runt_cab as cab, trans_tramites_runt_det as det  WHERE cab.codigo = '$codigo' AND cab.estado = 'S' AND cab.numeral = det.numeral group by cab.numeral";
            $request = $this->select_all($sql);
            return $request;
        }
        public function insertComprobanteCab(int $intConsecutivo,string $strFecha,string $strConcepto,float $floatTotal,$comp =86,$estado = 1){
            $this->intConsecutivo = $intConsecutivo;
            $this->strFecha = $strFecha;
            $this->strConcepto = $strConcepto;
            $this->floatTotal = $floatTotal;
            $this->intIdComp = $comp;
            $sql = "INSERT INTO comprobante_cab(numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado)
            VALUES(?,?,?,?,?,?,?,?,?)";
            $arrData = [$this->intConsecutivo,$this->intIdComp,$this->strFecha,$this->strConcepto,0,$this->floatTotal,$this->floatTotal,0,$estado];
            $request = $this->insert($sql,$arrData);
            return $request;
        }
        public function insertLiquidacionCab(int $intConsecutivo,string $strFecha,float $floatTotal,string $strConcepto,string $strTercero, string $strMedioPago,string $strPropietario,string $strPlaca){
            insertAuditoria("trans_auditoria","trans_funciones_id",40,"Crear",$intConsecutivo,"Liquidacion ingresos internos","trans_funciones");
            $this->intConsecutivo = $intConsecutivo;
            $this->strFecha = $strFecha;
            $this->strConcepto = $strConcepto;
            $this->floatTotal = $floatTotal;
            $this->strTercero = $strTercero;
            $this->strPropietario = $strPropietario;
            $this->strPlaca = $strPlaca;
            $strYear = explode("-",$strFecha)[0];
            $sql="INSERT INTO trans_sin_recaudos_cab (id_comp,fecha,vigencia,tercero,valortotal,concepto,estado,medio_pago,propietario,placa)
            VALUES(?,?,?,?,?,?,?,?,?,?)";
            $arrData = [$this->intConsecutivo,$this->strFecha,$strYear,$this->strTercero,$this->floatTotal,$this->strConcepto,"S",$strMedioPago,$this->strPropietario,$this->strPlaca];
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
                $ingreso = $data['numeral'];
                if($intCausacion == 1){

                    $idConcepto = $data['concepto'];
                    $arrConcepto = getConceptoDet($idConcepto,14,"TI",$centroCosto);
                    foreach($arrConcepto as $concepto){
                        $debito = $concepto['debito'] == "S" ?$data['valor'] : 0 ;
                        $credito = $concepto['debito'] != "S" ?$data['valor'] : 0 ;
                        $sql="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,vigencia)
                        VALUES (?,?,?,?,?,?,?,?,?)";
                        $arrValuesDet = [
                            '86 '.$intConsecLiquid,
                            $concepto['cuenta'],
                            $this->strTercero,
                            $centroCosto,
                            'Causacion '.$data['nombre'],
                            $debito,
                            $credito,
                            1,
                            $vigencia
                        ];
                        $this->insert($sql,$arrValuesDet);
                    }
                }
                $sql="INSERT INTO trans_sin_recaudos_det (id_recaudo,ingreso,valor,estado,cc,fuente,seccion,cuentapres,cuenta_clasificadora)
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
                $request = $this->insert($sql,$arrValues);
            }
            return $request;
        }
        public function updateStatus(int $intConsecutivo,string $estado){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "UPDATE teso_notificacion_embargo SET estado = ? WHERE id = $this->intConsecutivo";
            $request = $this->update($sql,[$estado]);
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
                    $archivo = '../../informacion/proyectos/temp/' . $row_automotor["factura_compra"];
                    if (file_exists($archivo)) {
                        unlink($archivo);
                    }
                }

                $factura_compra = $data["factura_compra"];
                $arr_type = explode("/", $factura_compra["type"]);
                $type = $arr_type[1];
                $tmp_name = $data["factura_compra"]["tmp_name"];
                $name = "factura_compra_placa_".$data["placa"].".".$type;
                $destino = '../../informacion/proyectos/temp/'.$name;
                move_uploaded_file($tmp_name, $destino);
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
