<?php
    class ComprobanteCajaMenorModel extends Mysql{
        function __construct(){
            parent::__construct();
        }


        public function insertDatos(array $data){

            $vigencia = getVigenciaActual();
            $fecha = $data['fecha'];
            $detalles = $data['detalles'];

            $total = array_sum(array_column($detalles, 'valor'));

       
            $sql = "SELECT IFNULL(MAX(id_cajamenor), 0) + 1 AS consecutivo
                    FROM tesocontabilizacajamenor";

            $consecutivo = $this->select($sql)['consecutivo'];

            
            $sql = "INSERT INTO tesocontabilizacajamenor (id_cajamenor, objeto, fecha, valor, estado, finaliza) VALUES (?, ?, ?, ?, 1, 0)";
            $this->insert($sql, [ $consecutivo, $data['objeto'], $fecha, $total]);

            
            $sql = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, 38, ?, ?, 0, ?, ?, 0, 1)";
            $this->insert($sql, [ $consecutivo, $fecha, $data['objeto'], $total,  $total]);

            
            foreach($detalles as $item){

                $tercero = $item['tercero'];
                $detalle = $item['detalle'];
                $cc = $item['cc'];
                $valor = $item['valor'];
                $cuenta = $item['conceptocontable'];
                $cuentaCaja = $item['cuenta_cja'];

                $sql = "INSERT INTO tesocontabilizacajamenor_det
                        (id_cajamenor, tercero, detalle, cc, valor,
                        conceptocontable, estado, cuenta_cja)
                        VALUES (?, ?, ?, ?, ?, ?, 1, ?)";

                $this->insert($sql, [ $consecutivo, $tercero, $detalle, $cc, $valor, $cuenta, $cuentaCaja]);

              
                $sql = "INSERT INTO comprobante_det
                        (id_comp, cuenta, tercero, centrocosto, detalle,
                        cheque, valdebito, valcredito, estado, vigencia)
                        VALUES (?, ?, ?, ?, ?, '', ?, 0, 1, ?)";

                $this->insert($sql, [ "38 ".$consecutivo, $cuenta, $tercero, $cc, $detalle, $valor, $vigencia]);

                
                $sql = "INSERT INTO comprobante_det
                        (id_comp, cuenta, tercero, centrocosto, detalle,
                        cheque, valdebito, valcredito, estado, vigencia)
                        VALUES (?, ?, ?, ?, ?, '', 0, ?, 1, ?)";

                $this->insert($sql, [ "38 ".$consecutivo, $cuentaCaja,  $tercero, $cc,  $detalle,   $valor,  $vigencia]);
            }

            return $consecutivo;
        }

        public function selectDatos($intPaginas, $intPaginaNow, array $Filtros){

            $strFechaInicial = $Filtros['fecha_inicial'];
            $strFechaFinal = $Filtros['fecha_final'];
            $filtroComprobante = $Filtros['comprobante'];
            $filtroTercero = $Filtros['tercero'];
            $filtroDetalle = $Filtros['detalle'];
            $strEstado = $Filtros['estado'];

            $intPaginas = intval($intPaginas);
            $intPaginaNow = max(1, intval($intPaginaNow));

            $intInicio = ($intPaginaNow - 1) * $intPaginas;
            $limit = "";

            if($intPaginas > 0){
                $limit = " LIMIT $intInicio, $intPaginas";
            }

            $where = " WHERE 1=1 ";
            $params = [];

            if($strFechaInicial != ''){
                $where .= " AND cab.fecha >= ?";
                $params[] = $strFechaInicial;
            }

            if($strFechaFinal != ''){
                $where .= " AND cab.fecha <= ?";
                $params[] = $strFechaFinal;
            }

            if($filtroComprobante != ''){
                $where .= " AND cab.id_cajamenor LIKE ?";
                $params[] = "%$filtroComprobante%";
            }

            if($filtroTercero != ''){
                $where .= " AND EXISTS (
                SELECT 1
                FROM tesocontabilizacajamenor_det det
                WHERE det.id_cajamenor = cab.id_cajamenor
                AND det.tercero LIKE ?
                )";
                $params[] = "%$filtroTercero%";
            }

            if($filtroDetalle != ''){
                $where .= " AND cab.objeto LIKE ?";
                $params[] = "%$filtroDetalle%";
            }

            if($strEstado !== '' && in_array((string)$strEstado, ['0', '1'], true)){
                $where .= " AND cab.estado = ?";
                $params[] = (string)$strEstado;
            }

            $sql = "SELECT
            cab.id_cajamenor AS id,
            cab.fecha,
            cab.objeto,
            cab.valor,
            cab.estado
            FROM tesocontabilizacajamenor cab
            $where
            ORDER BY cab.id_cajamenor DESC
            $limit";

            $sqlTotal = "SELECT COUNT(*) AS total
            FROM tesocontabilizacajamenor cab
            $where";

            $request = $this->select_all($sql, $params);

            $totalRecords = $this->select($sqlTotal, $params)['total'];

            $totalPages = $intPaginas > 0
                ? intval(ceil($totalRecords / $intPaginas))
                : 1;

            $totalPages = max(1, $totalPages);

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));

            if($startPage + CANT_BTNS - 1 > $totalPages){
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }

            $limitPages = min($startPage + CANT_BTNS, $totalPages + 1);

            return [
                "data" => $request,
                "start_page" => $startPage,
                "limit_page" => $limitPages,
                "total_pages" => $totalPages,
                "total_records" => $totalRecords
            ];
        }

        public function selectDato(int $id){

            $sql = "SELECT
            cab.id_cajamenor,
            cab.objeto,
            cab.fecha,
            cab.valor,
            cab.estado,
            cab.finaliza,
            EXISTS(
            SELECT 1
            FROM tesoegresocajamenor eg
            WHERE eg.reintegro = cab.id_cajamenor
            AND eg.tipo_egreso = 'reintegro'
            AND eg.estado = 'S'
            ) AS tiene_egreso
            FROM tesocontabilizacajamenor cab
            WHERE cab.id_cajamenor = $id";

            $cabecera = $this->select($sql);

            if(empty($cabecera)){
                return [];
            }

            $sqlDetalle = "SELECT
            det.id,
            det.id_cajamenor,
            det.tercero,
            det.detalle,
            det.cc,
            det.valor,
            det.conceptocontable,
            det.estado,
            det.cuenta_cja,
            cc.nombre AS nombre_centro_costo,
            CONCAT_WS(' ',
                NULLIF(ter.nombre1, ''),
                NULLIF(ter.nombre2, ''),
                NULLIF(ter.apellido1, ''),
                NULLIF(ter.apellido2, '')
            ) AS nombre_tercero,
            cuenta.nombre AS nombre_cuenta
            FROM tesocontabilizacajamenor_det det
            LEFT JOIN centrocosto cc
            ON det.cc = cc.id_cc
            LEFT JOIN terceros ter
            ON det.tercero = ter.cedulanit
            LEFT JOIN cuentasnicsp cuenta
            ON det.conceptocontable = cuenta.cuenta
            WHERE det.id_cajamenor = $id
            ORDER BY det.id";

            $cabecera['detalle'] = $this->select_all($sqlDetalle);

            return $cabecera;
        }

        public function selectConsecutivos(){
            $sql = "SELECT id_cajamenor AS id
            FROM tesocontabilizacajamenor
            ORDER BY id_cajamenor ASC";

            return $this->select_all($sql);
        }

        public function updateCabecera(array $data){

            $id = $data['id'];
            $fecha = $data['fecha'];
            $objeto = $data['objeto'];
            $finaliza = $data['finaliza'];
            $detalles = $data['detalles'];

            $vigencia = getVigenciaActual();

            $total = array_sum(array_column($detalles, 'valor'));

            $sql = "UPDATE tesocontabilizacajamenor
            SET objeto = ?, fecha = ?, valor = ?, finaliza = ?
            WHERE id_cajamenor = ?";

            $this->update($sql, [$objeto, $fecha, $total, $finaliza, $id]);

            $sql = "UPDATE comprobante_cab
            SET fecha = ?, concepto = ?, total = 0,
            total_debito = ?, total_credito = ?, diferencia = 0
            WHERE numerotipo = ? AND tipo_comp = 38";

            $this->update($sql, [$fecha, $objeto, $total, $total, $id]);
            $idComp = "38 " . $id;

            $sql = "DELETE FROM tesocontabilizacajamenor_det
            WHERE id_cajamenor = ?";

            $this->delete($sql, [$id]);

            $sql = "DELETE FROM comprobante_det
            WHERE id_comp = ?";

            $this->delete($sql, [$idComp]);

            foreach($detalles as $item){

                $tercero = $item['tercero'];
                $detalle = $item['detalle'];
                $cc = $item['cc'];
                $valor = $item['valor'];
                $cuenta = $item['conceptocontable'];
                $cuentaCaja = $item['cuenta_cja'];

                $sql = "INSERT INTO tesocontabilizacajamenor_det
                (id_cajamenor, tercero, detalle, cc, valor,
                conceptocontable, estado, cuenta_cja)
                VALUES (?, ?, ?, ?, ?, ?, 1, ?)";

                $this->insert($sql, [ $id, $tercero, $detalle, $cc, $valor, $cuenta, $cuentaCaja]);

                $sql = "INSERT INTO comprobante_det
                (id_comp, cuenta, tercero, centrocosto, detalle,
                cheque, valdebito, valcredito, estado, vigencia)
                VALUES (?, ?, ?, ?, ?, '', ?, 0, 1, ?)";

                $this->insert($sql, [ $idComp, $cuenta, $tercero, $cc, $detalle, $valor, $vigencia]);

                $sql = "INSERT INTO comprobante_det
                (id_comp, cuenta, tercero, centrocosto, detalle,
                cheque, valdebito, valcredito, estado, vigencia)
                VALUES (?, ?, ?, ?, ?, '', 0, ?, 1, ?)";

                $this->insert($sql, [ $idComp, $cuentaCaja, $tercero, $cc, $detalle, $valor, $vigencia]);
                    
            }

            return true;
        }

        public function deleteDatos($id){

            $sqlId = "SELECT id_cajamenor
            FROM tesocontabilizacajamenor
            WHERE id_cajamenor = ?";

            $request = $this->select($sqlId, [$id]);

            if(empty($request)){
                return false;
            }

            $id_cajamenor = $request['id_cajamenor'];
            $id_comp = "38 " . $id_cajamenor;

            $sql = "UPDATE tesocontabilizacajamenor
            SET estado = '0'
            WHERE id_cajamenor = ?";
            $this->update($sql, [$id_cajamenor]);

            $sqltesodet = "UPDATE tesocontabilizacajamenor_det
            SET estado = '0'
            WHERE id_cajamenor = ?";
            $this->update($sqltesodet, [$id_cajamenor]);

            $sqlcomp = "UPDATE comprobante_cab
            SET estado = '0'
            WHERE numerotipo = ? AND tipo_comp = ?";
            $this->update($sqlcomp, [$id_cajamenor, 38]);

            $sqldet = "UPDATE comprobante_det
            SET estado = '0'
            WHERE id_comp = ?";
            $this->update($sqldet, [$id_comp]);

            return true;
        }

        public function validarEgresoReintegro(int $id){

            $sql = "SELECT EXISTS(
            SELECT 1
            FROM tesoegresocajamenor eg
            WHERE eg.reintegro = ?
            AND eg.tipo_egreso = 'reintegro'
            AND eg.estado = 'S'
            ) AS tiene_egreso";

            $request = $this->select($sql, [$id]);

            return (int)$request['tiene_egreso'];
        }

    

    }   
?>
