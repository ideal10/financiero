<?php
    class EgresoCajaMenorModel extends Mysql{
        function __construct(){
            parent::__construct();
        }

        public function insertDatos(array $data){

            $vigencia = getVigenciaActual();
            $fecha = $data['fecha'];
            $detalles = $data['detalles'];
            $total = 0;

            foreach($detalles as $item){
                $total += $item['valor'];
            }

            $sql = "SELECT COALESCE(MAX(id), 0) + 1 AS consecutivo FROM tesoegresocajamenor";
            $consecutivo = $this->select($sql)['consecutivo'];

            $sqlcuenta = "SELECT cuentacajamenor FROM tesoparametros";
            $request = $this->select($sqlcuenta);
            $cuentacaja = $request['cuentacajamenor'];

            $sqlcab = "INSERT INTO comprobante_cab(numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) VALUES(?,?,?,?,?,?,?,?,?)";
            $this->insert($sqlcab,[$consecutivo,37,$fecha,$data['detalle'],0,$total,$total,0,1]);

            foreach($detalles as $item){

                $cc = $item['cc'];
                $valor = $item['valor'];
                $tercero = $data['tercero'];
                $detalle = "Egreso caja menor ".$item['nombre_centro_costo'];

                $sqldet = "INSERT INTO comprobante_det(id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo,numacti,cantarticulo,bodega_ubicacion,cedula_catastral) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

                $this->insert($sqldet,["37 ".$consecutivo,$data['cuentabanco'],$tercero,$cc,$detalle,'',0,$valor,1,$vigencia,37,$consecutivo,0,0,'','']);
                $this->insert($sqldet,["37 ".$consecutivo,$cuentacaja,$tercero,$cc,$detalle,'',$valor,0,1,$vigencia,37,$consecutivo,0,0,'','']);
            }

            $sql = "INSERT INTO tesoegresocajamenor(id,fecha,vigencia,id_rp,tipo_egreso,actoadministrativo,valoracto,reintegro,valor_reintegro,cuentabanco,cc,tercero,detalle,valorrp,valorpagar,cuentapagar,estado,formapago,numformapago) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
            $this->insert($sql,[$consecutivo,$fecha,$vigencia,$data['id_rp'],$data['tipo_egreso'],$data['actoadministrativo'],$data['valoracto'],$data['reintegro'],$data['valor_reintegro'],$data['cuentabanco'],'',$data['tercero'],$data['detalle'],0,$total,0,'S',$data['formapago'],$data['numformapago']]);

            foreach($detalles as $item){
                $sql = "INSERT INTO tesoegresocajamenor_det(id_egreso,cuentap,cc,valor,estado) VALUES(?,?,?,?,?)";
                $this->insert($sql,[$consecutivo,'',$item['cc'],$item['valor'],'S']);
            }

            return $consecutivo;
        }
        
        public function selectDatos($intPaginas, $intPaginaNow, array $Filtros){

            $strFechaInicial = $Filtros['fecha_inicial'];
            $strFechaFinal = $Filtros['fecha_final'];
            $filtroNumero = $Filtros['numero'];
            $filtroTipo = $Filtros['tipo_egreso'];
            $strEstado = $Filtros['estado'];

            $intPaginas = intval($intPaginas);
            $intPaginaNow = max(1, intval($intPaginaNow));

            $intInicio = ($intPaginaNow - 1) * $intPaginas;
            $limit = "";

            if($intPaginas > 0){
                $limit = " LIMIT $intInicio, $intPaginas";
            }

            $where = " WHERE 1=1 ";

            if($strFechaInicial != ''){
                $where .= " AND fecha >= '$strFechaInicial'";
            }

            if($strFechaFinal != ''){
                $where .= " AND fecha <= '$strFechaFinal'";
            }

            if($filtroNumero != ''){
                $where .= " AND id LIKE '%$filtroNumero%'";
            }

            if($filtroTipo != ''){
                $where .= " AND tipo_egreso = '$filtroTipo'";
            }

            if($strEstado != ''){
                $where .= " AND estado = '$strEstado'";
            }

            $sql = "SELECT
            id,
            fecha,
            id_rp,
            tipo_egreso,
            tercero,
            detalle,
            valorpagar,
            estado
            FROM tesoegresocajamenor
            $where
            ORDER BY id DESC
            $limit";

            $sqlTotal = "SELECT COUNT(*) AS total
            FROM tesoegresocajamenor
            $where";

            $request = $this->select_all($sql);

            $totalRecords = $this->select($sqlTotal)['total'];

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
            eg.*,
            CONCAT_WS(' ',
            NULLIF(ter.nombre1, ''),
            NULLIF(ter.nombre2, ''),
            NULLIF(ter.apellido1, ''),
            NULLIF(ter.apellido2, '')
            ) AS nombre_tercero,
            acuerdo.detalle_acuerdo AS nombre_acto,
            reintegro.objeto AS nombre_reintegro,
            cnicsp.nombre AS nombre_cuenta,
            eg.detalle AS detalleordenp

            FROM tesoegresocajamenor eg

            LEFT JOIN terceros ter
            ON eg.tercero = ter.cedulanit

            LEFT JOIN tesobancosctas bc
            ON eg.cuentabanco = bc.ncuentaban

            LEFT JOIN cuentasnicsp cnicsp
            ON eg.cuentabanco = cnicsp.cuenta

            LEFT JOIN tesoacuerdo acuerdo
            ON eg.actoadministrativo = acuerdo.id_acuerdo

            LEFT JOIN tesocontabilizacajamenor reintegro
            ON eg.reintegro = reintegro.id_cajamenor

            WHERE eg.id = $id";

            $cabecera = $this->select($sql);

            if(empty($cabecera)){
                return [];
            }

            $sqlDetalle = "SELECT
            det.id,
            det.id_egreso,
            det.cc,
            cc.nombre AS nombre_centro_costo,
            reintegro_det.detalle AS detalle_odp,
            det.valor,
            det.estado
            FROM tesoegresocajamenor_det det
            LEFT JOIN centrocosto cc ON det.cc = cc.id_cc
            LEFT JOIN tesoegresocajamenor eg ON det.id_egreso = eg.id
            LEFT JOIN tesocontabilizacajamenor_det reintegro_det
            ON reintegro_det.id_cajamenor = eg.reintegro
            AND reintegro_det.cc = det.cc
            AND reintegro_det.valor = det.valor
            WHERE det.id_egreso = $id
            ORDER BY det.id";

            $cabecera['detalle'] = $this->select_all($sqlDetalle);

            return $cabecera;
        }

        public function selectConsecutivos(){

            $sql = "SELECT id
            FROM tesoegresocajamenor
            ORDER BY id ASC";

            return $this->select_all($sql);
        }

        public function selectActosAdmin(){
            $sql = "SELECT *
            FROM tesoacuerdo ac
            WHERE ac.estado = 'S'
            AND NOT EXISTS (
                SELECT 1
                FROM tesoegresocajamenor eg
                WHERE eg.actoadministrativo = ac.id_acuerdo
                AND eg.estado = 'S'
                AND eg.tipo_egreso = 'apertura'
            )";

            return $this->select_all($sql);
        }

        public function selectReintegros(){
            $sql = "SELECT *
            FROM tesocontabilizacajamenor rein
            WHERE rein.finaliza = '1'
            AND rein.estado = '1'
            AND NOT EXISTS (
            SELECT 1
            FROM tesoegresocajamenor eg
            WHERE eg.reintegro = rein.id_cajamenor
            AND eg.estado = 'S'
            AND eg.tipo_egreso = 'reintegro'
            )";

            return $this->select_all($sql);
        }


        public function selectDatoReintegro(int $id){
            $sql = "SELECT *
            FROM tesocontabilizacajamenor
            WHERE id_cajamenor = $id";

            $reintegro = $this->select($sql);

            if(empty($reintegro)){
                return [];
            }

            $sqlDetalle = "SELECT
            det.*,
            cc.nombre AS nombre_centro_costo
            FROM tesocontabilizacajamenor_det det
            LEFT JOIN centrocosto cc
            ON det.cc = cc.id_cc
            WHERE det.id_cajamenor = $id
            ORDER BY det.id";

            $reintegro['detalle'] = $this->select_all($sqlDetalle);

            return $reintegro;
        }

        
        public function updateCabecera(array $arrData){

            $id = $arrData['id'];
            $fecha = $arrData['fecha'];
            $detalle = $arrData['detalle'];
            $tercero = $arrData['tercero'];
            $cuentabanco = $arrData['cuentabanco'];
            $formapago = $arrData['formapago'];
            $numformapago = $arrData['numformapago'];
            $tipo_egreso = $arrData['tipo_egreso'];
            $arrDetalles = $arrData['detalles'];

    
            $sql = "UPDATE tesoegresocajamenor
            SET fecha = ?, detalle = ?, tercero = ?,
            cuentabanco = ?, formapago = ?, numformapago = ?
            WHERE id = ?";

            $this->update($sql, [
                $fecha, $detalle, $tercero,
                $cuentabanco, $formapago, $numformapago, $id
            ]);

            $sql = "UPDATE comprobante_cab
            SET fecha = ?, concepto = ?
            WHERE numerotipo = ? AND tipo_comp = 37";

            $this->update($sql, [$fecha, $detalle, $id]);

            if($tipo_egreso === 'apertura'){
                $sql = "SELECT cuentacajamenor FROM tesoparametros";
                $request = $this->select($sql);
                $cuentacaja = $request['cuentacajamenor'];

                $sql = "SELECT id
                FROM tesoegresocajamenor_det
                WHERE id_egreso = ?";

                $arrActuales = $this->select_all($sql, [$id]);

                $idsActuales = array_column($arrActuales, 'id');
                $idsEnviados = [];
                $total = 0;

                foreach($arrDetalles as $item){

                    $cc = $item['cc'];
                    $valor = (float)$item['valor'];
                    $total += $valor;

                    if(!empty($item['id'])){

                        $idDetalle = (int)$item['id'];

                        $idsEnviados[] = $idDetalle;

                        $sql = "UPDATE tesoegresocajamenor_det
                        SET cc = ?, valor = ?, estado = 'S'
                        WHERE id = ? AND id_egreso = ?";

                        $this->update($sql, [
                            $cc, $valor, $idDetalle, $id
                        ]);

                    }else{

                        $sql = "INSERT INTO tesoegresocajamenor_det
                        (id_egreso, cuentap, cc, valor, estado)
                        VALUES (?, '', ?, ?, 'S')";

                        $this->insert($sql, [$id, $cc, $valor]);
                    }
                }
 
                foreach($idsActuales as $idDetalle){

                    if(!in_array($idDetalle, $idsEnviados)){

                        $sql = "DELETE FROM tesoegresocajamenor_det
                        WHERE id = ? AND id_egreso = ?";

                        $this->delete($sql, [$idDetalle, $id]);
                    }
                }

                $sql = "UPDATE tesoegresocajamenor
                SET valorpagar = ?
                WHERE id = ?";
                $this->update($sql, [$total, $id]);

                $sql = "UPDATE comprobante_cab
                SET total_debito = ?, total_credito = ?
                WHERE numerotipo = ? AND tipo_comp = 37";

                $this->update($sql, [$total, $total, $id]);

                $sql = "DELETE FROM comprobante_det
                WHERE numerotipo = ? AND tipo_comp = 37";
                $this->delete($sql, [$id]);

                
                foreach($arrDetalles as $item){

                    $cc = $item['cc'];
                    $valor = (float)$item['valor'];
                    $descripcion = "Egreso caja menor ".$item['nombre_centro_costo'];

                    $sql = "INSERT INTO comprobante_det
                    (id_comp, cuenta, tercero, centrocosto, detalle,
                    cheque, valdebito, valcredito, estado, vigencia,
                    tipo_comp, numerotipo, numacti, cantarticulo,
                    bodega_ubicacion, cedula_catastral)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

                  
                    $this->insert($sql, [
                        "37 ".$id, $cuentabanco, $tercero, $cc,
                        $descripcion, '', 0, $valor, 1,
                        getVigenciaActual(), 37, $id, 0, 0, '', ''
                    ]);

                    
                    $this->insert($sql, [
                        "37 ".$id, $cuentacaja, $tercero, $cc,
                        $descripcion, '', $valor, 0, 1,
                        getVigenciaActual(), 37, $id, 0, 0, '', ''
                    ]);
                }

            }else{

                $sql = "SELECT COALESCE(SUM(valor), 0) AS total
                FROM tesoegresocajamenor_det
                WHERE id_egreso = ? AND estado = 'S'";

                $request = $this->select($sql, [$id]);
                $total = $request['total'];

                $sql = "UPDATE tesoegresocajamenor
                SET valorpagar = ?
                WHERE id = ?";

                $this->update($sql, [$total, $id]);

                $sql = "UPDATE comprobante_cab
                SET total_debito = ?, total_credito = ?
                WHERE numerotipo = ? AND tipo_comp = 37";

                $this->update($sql, [$total, $total, $id]);

                $sql = "UPDATE comprobante_det
                SET tercero = ?, detalle = ?, cuenta = ?
                WHERE numerotipo = ?
                AND tipo_comp = 37
                AND estado = 1
                AND valcredito > 0";

                $this->update($sql, [ $tercero, $detalle, $cuentabanco, $id ]);
            }

            return true;
        }



        public function deleteDatos($id){

            $sql = "UPDATE tesoegresocajamenor
            SET estado = 'N'
            WHERE id = ?";
            $this->update($sql, [$id]);

            $sql = "UPDATE tesoegresocajamenor_det
            SET estado = 'N'
            WHERE id_egreso = ?";
            $this->update($sql, [$id]);

            $sql = "UPDATE comprobante_cab
            SET estado = '0'
            WHERE numerotipo = ? AND tipo_comp = 37";
            $this->update($sql, [$id]);

            $sql = "UPDATE comprobante_det
            SET estado = '0'
            WHERE numerotipo = ? AND tipo_comp = 37";
            $this->update($sql, [$id]);

            return true;
        }

    

    }   
?>
