<?php
    class ConsignacionesModel extends Mysql{
        public function __construct(){
            parent::__construct();
        }

        /**
         * Saves the consignment and its type 8 voucher, written through
         * VoucherStore for $usuario inside the caller's transaction.
         *
         * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite when the voucher is refused
         */
        public function insertDatos(array $data, string $usuario = ""){
            $vigencia = getVigenciaActual();
            $fecha = $data['fecha'];
            $concepto = $data['concepto'];
            $detalles = $data['detalles'];
            $total_debito = 0;
            $total_credito = 0;

            foreach ($detalles as $item){
                $valor = $item['valor'];
                $total_debito = $valor;
                $total_credito = $valor;
            }
            
            
            $sql = "INSERT INTO tesoconsignaciones_cab(fecha,vigencia,estado,concepto) VALUES(?,?,?,?)";
            $idconsignacion = $this->insert($sql,[$fecha,$vigencia,"S",$concepto]);

            $lineas = [];

            //agregar detalle en la tabla: tesoconsignaciones
            foreach ($detalles as $item){
                $cc = $item['cc'];
                $ntransaccion = $item['consignacion'];
                $ncuentaban = $item['cuentabancaria'];
                $tercero= $item['tercero'];
                $tpago=2;
                $cheque=3;
                $valor = $item['valor'];
                

                $sql = "INSERT INTO tesoconsignaciones(id_consignacioncab, fecha, ntransaccion, cc ,ncuentaban, tercero, tpago, cheque, valor, estado) VALUES (?,?,?,?,?,?,?,?,?,?)";
                $request = $this ->insert($sql,[$idconsignacion, $fecha, $ntransaccion, $cc, $ncuentaban, $tercero, $tpago, $cheque, $valor, "S"]); 
            }
            
            $sqltercero="SELECT nit FROM configbasica";
            $request=$this->select($sqltercero);
            $tercerocaja=$request['nit'];
    

            $sqlcuenta="SELECT cuentacaja FROM tesoparametros";
            $requestcaja=$this->select($sqlcuenta);
            $cuentacaja=$requestcaja['cuentacaja'];

            foreach ($detalles as $item){
                $cuentabanco = $item['cuentacontable'];
                $tercero= $item['tercero'];
                $cc = $item['cc'];
                $valor = $item['valor'];
                $detalle=$concepto;
                                
                
                //Cuenta banco(debito)
                $lineas[] = \Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentabanco, (string) $tercero, (string) $cc, (string) $detalle, (float) $valor, 0.0, ['warehouse_location' => '']);
                //Cuenta caja(credito)
                $lineas[] = \Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentacaja, (string) $tercero, (string) $cc, (string) $detalle, 0.0, (float) $valor, ['warehouse_location' => '']);
            }

            $conexion = \App\Database::mysqli();
            (new \Modules\Contabilidad\Comprobante\ComprobanteStore($conexion))->create(
                8,
                (int) $idconsignacion,
                $fecha,
                $concepto,
                $lineas,
                \Modules\Contabilidad\Comprobante\CabeceraTotals::DebitCredit,
                \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($conexion), $usuario)
            );
            return $idconsignacion;
            

        }

        /**
         * Annuls the consignment and its type 8 voucher (header and lines)
         * through VoucherStore for $usuario, inside the caller's transaction.
         *
         * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite when the annulment is refused
         */
        public function deleteDatos($id, string $usuario = ""){


            $sqlid_comp= "SELECT id_comp, id_consignacion
            FROM tesoconsignaciones_cab 
            WHERE id_consignacion = $id";
            $request = $this->select($sqlid_comp);
            $id_comp= $request['id_comp'];
            $id_consignacioncab= $request['id_consignacion'];

            $sql = "UPDATE tesoconsignaciones_cab
            SET estado = 'N'
            WHERE id_consignacion = $id";
            $this -> update($sql, []);

            $sqltesodet = "UPDATE tesoconsignaciones
            SET estado = 'N'
            WHERE id_consignacioncab = $id_consignacioncab";
            $this -> update($sqltesodet, []);

            $anulado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(
                new \Modules\Contabilidad\Comprobante\ComprobanteKey(8, (int) $id_consignacioncab),
                \App\Database::mysqli(),
                $usuario
            );
            if(!$anulado['status']){
                throw new \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite($anulado['msg']);
            }
        
        }

        
        public function selectDatos($intPaginas,$intPaginaNow,$strBuscar, array $Filtros){
            $strFechaInicial = $Filtros['fecha_inicial'];
            $strFechaFinal = $Filtros['fecha_final'];
            $filtroConsignacion = $Filtros['No_consignacion'];
            $filtroConcepto = $Filtros['concepto_consignacion'];
            $strEstado =$Filtros['estado'];

            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
           

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }            

            $sql = "SELECT 
            id_comp,
            DATE_FORMAT(fecha,'%d/%m/%Y') as fecha,
            concepto,
            estado,
            id_consignacion 
            FROM tesoconsignaciones_cab
            WHERE id_consignacion LIKE '%$filtroConsignacion%'
            AND concepto LIKE '%$filtroConcepto%'
            AND estado LIKE '%$strEstado%'
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
            ORDER BY id_consignacion DESC
            $limit";
            
            $sqlTotal = "SELECT  count(*) as total
            FROM tesoconsignaciones_cab
            WHERE id_consignacion LIKE '%$filtroConsignacion%'
            AND concepto LIKE '%$filtroConcepto%'
            AND estado LIKE '%$strEstado%'
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'";

            $request = $this->select_all($sql);

            $totalRecords = $this->select($sqlTotal)['total'];
            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);

            //calcular las paginas
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            
            
            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = [
                "data"=>$request,
                "start_page"=>$startPage,
                "limit_page"=>$limitPages,
                "total_pages"=>$totalPages
            ];

            return $arrResponse;
            
        }

        public function selectDato(int $id){
            $sql = "SELECT * FROM tesoconsignaciones_cab
            WHERE id_consignacion = $id";
            $cabecera = $this -> select($sql);
            
            $sqlDetalle = "SELECT tesoconsignaciones.*, centrocosto.nombre, terceros.razonsocial
            FROM tesoconsignaciones
            INNER JOIN centrocosto
            ON tesoconsignaciones.cc=centrocosto.id_cc

            INNER JOIN tesobancosctas
            ON tesoconsignaciones.ncuentaban=tesobancosctas.ncuentaban

            INNER JOIN terceros
            ON tesobancosctas.tercero=terceros.cedulanit

            WHERE id_consignacioncab = $id";

            $cabecera['detalle'] = $this -> select_all($sqlDetalle);
            return $cabecera;
        }

        public function selectConsecutivos(){
            $sql = "SELECT id_consignacion as id FROM tesoconsignaciones_cab
            ORDER BY id_consignacion ASC";

            return $this->select_all($sql);
        }

        /**
         * Changes the consignment's date and concept and its active type 8
         * voucher's (header date and concept, every line's detail) through
         * VoucherStore for $usuario, inside the caller's transaction.
         *
         * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite when the voucher change is refused
         */
        public function updateCabecera(array $arrData, string $usuario = ""){
            $id=$arrData['id'];
            $fecha=$arrData['fecha'];
            $concepto=$arrData['concepto'];
            $id_comp=$arrData['id_comp'];
            $id_consignacioncab=$arrData['id_consignacioncab'];


            $sqlteso = "UPDATE tesoconsignaciones_cab
            SET fecha = ?, concepto = ?
            WHERE id_consignacion =?";
            $this->update($sqlteso,[$fecha,$concepto,$id]);

            $sqltesodet = "UPDATE tesoconsignaciones
            SET fecha = ?
            WHERE id_consignacioncab =?";
            $this->update($sqltesodet,[$fecha,$id_consignacioncab]);

            $conexion = \App\Database::mysqli();
            $store = new \Modules\Contabilidad\Comprobante\ComprobanteStore($conexion);
            $voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(8, (int) $id_consignacioncab);
            if(!$store->reader()->activeHeaderExists($voucherKey)){
                return 0;
            }
            $lineas = array_map(
                fn (\Modules\Contabilidad\Comprobante\ComprobanteLine $linea): \Modules\Contabilidad\Comprobante\ComprobanteLine => new \Modules\Contabilidad\Comprobante\ComprobanteLine(
                    $linea->account,
                    $linea->thirdParty,
                    $linea->costCenter,
                    (string) $concepto,
                    $linea->debit,
                    $linea->credit,
                    cheque: $linea->cheque,
                    assetNumber: $linea->assetNumber,
                    quantity: $linea->quantity,
                    warehouseLocation: $linea->warehouseLocation,
                    cadastralCode: $linea->cadastralCode,
                ),
                $store->reader()->lines($voucherKey)
            );
            $store->update(
                $voucherKey,
                $fecha,
                $concepto,
                $lineas,
                \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($conexion), $usuario)
            );
            return count($lineas);
        }
    }
?>