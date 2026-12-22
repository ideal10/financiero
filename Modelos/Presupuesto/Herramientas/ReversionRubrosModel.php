<?php
    class ReversionRubrosModel extends Mysql{
        public function __construct(){
            parent::__construct();
        }

        public function insertDatos(array $data){
            $vigencia = getVigenciaActual();
            $fecha = $data['fecha'];
            $concepto = $data['concepto'];
            $detalles = $data['detalles'];
            $total = 0;
            foreach ($detalles as $item) {
                $total += $item['valor'];
            }
                        
            $sql = "INSERT INTO ccpet_reversion_rubros(fecha,concepto, total, estado) VALUES(?,?,?,?)";
            $idrubro = $this->insert($sql,[$fecha, $concepto , $total, "S"]);

            
            //agregar detalle 
            foreach ($detalles as $item){
                $codigo = $item['codigo'];
                $fuente = $item['fuente'];
                $dependencia = $item['dependencia'];
                $vigencia_codigo = $item['vigencia_codigo'];
                $vigencia = $item['vigencia'];
                $medio_pago = $item['medio_pago'];
                $valor = $item['valor'];
                

                $sql = "INSERT INTO ccpet_reversion_rubros_det(id_rubro, codigo, fecha, fuente, dependencia, vigencia_codigo ,vigencia, medio_pago, valor, estado) VALUES (?,?,?,?,?,?,?,?,?,?)";
                $request = $this ->insert($sql,[$idrubro, $codigo, $fecha, $fuente, $dependencia, $vigencia_codigo, $vigencia, $medio_pago, $valor, "S"]); 
            }
            

            return $idrubro;

        }

        public function deleteDatos($id){

            $sql = "UPDATE ccpet_reversion_rubros
            SET estado = 'N'
            WHERE id_rubro = $id";
            $this -> update($sql, []);

            $sqlreversiondet = "UPDATE ccpet_reversion_rubros_det
            SET estado = 'N'
            WHERE id_rubro = $id";
            $this -> update($sqlreversiondet, []);

        
        }

        public function selectDatos($intPaginas,$intPaginaNow,$strBuscar, array $Filtros){
            $strFechaInicial = $Filtros['fecha_inicial'];
            $strFechaFinal = $Filtros['fecha_final'];
            $filtroRubro = $Filtros['No_rubro'];
            $filtroConcepto = $Filtros['concepto'];
            $strEstado =$Filtros['estado'];

            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
           

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }            

            $sql = "SELECT 
            id_rubro,
            DATE_FORMAT(fecha,'%d/%m/%Y') as fecha,
            concepto,
            total,
            estado
            FROM ccpet_reversion_rubros
            WHERE id_rubro LIKE '%$filtroRubro%'
            AND concepto LIKE '%$filtroConcepto%'
            AND estado LIKE '%$strEstado%'
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
            ORDER BY id_rubro DESC
            $limit";
            
            $sqlTotal = "SELECT  count(*) as total
            FROM ccpet_reversion_rubros
            WHERE id_rubro LIKE '%$filtroRubro%'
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
                "total_pages"=>$totalPages,
                "total_records" => $totalRecords
            ];

            return $arrResponse;
            
        }
        
        public function selectDato(int $id){

            $sql = "SELECT *
            FROM ccpet_reversion_rubros
            WHERE id_rubro = $id";

            $cabecera = $this->select($sql);

            if(empty($cabecera)){
                return [];
            }

            $sqlDetalle = "SELECT
                det.*,
                cab.nombre AS nombre,
                secp.nombre AS nombre_dependencia,
                vig.nombre AS nombre_vigencia
            FROM ccpet_reversion_rubros_det det

            LEFT JOIN (
                SELECT codigo, MAX(nombre) AS nombre
                FROM cuentasingresosccpet
                GROUP BY codigo
            ) cab ON cab.codigo = det.codigo

            LEFT JOIN ".\Modules\Presupuesto\Dependencias\CatalogoDependencias::UNA_POR_CODIGO." secp
                ON secp.id_seccion_presupuestal = det.dependencia

            LEFT JOIN ccpet_vigenciadelgasto vig
                ON vig.codigo = det.vigencia_codigo

            WHERE det.id_rubro = $id";

            $cabecera['detalle'] = $this->select_all($sqlDetalle);

            foreach($cabecera['detalle'] as &$item){
                $arrFuente = getPaginacionFuentes(1, 1, $item['fuente']);
                $item['nombre_fuente'] = $arrFuente['data'][0]['nombre'] ?? '';
            }

            unset($item);

            return $cabecera;
        }


       

        public function selectConsecutivos(){
            $sql = "SELECT id_rubro as id FROM ccpet_reversion_rubros
            ORDER BY id_rubro ASC";

            return $this->select_all($sql);
        }

        public function updateCabecera(array $arrData){
            $id=$arrData['id'];
            $fecha=$arrData['fecha'];
            $concepto=$arrData['concepto'];
            $detalles=$arrData['detalles'];

            $total = 0;

            foreach ($detalles as $item) {
                $total += $item['valor'];
            }


            $sqlreversion = "UPDATE ccpet_reversion_rubros
            SET fecha = ?, concepto = ?, total = ?
            WHERE id_rubro =?";
            $this->update($sqlreversion,[$fecha,$concepto,$total,$id]);

            $sqleliminar = "DELETE FROM ccpet_reversion_rubros_det 
            WHERE id_rubro =?";
            $this->update($sqleliminar,[$id]);


            foreach ($detalles as $item){
                $codigo = $item['codigo'];
                $fuente = $item['fuente'];
                $dependencia = $item['dependencia'];
                $vigencia_codigo = $item['vigencia_codigo'];
                $vigencia = $item['vigencia'];
                $medio_pago = $item['medio_pago'];
                $valor = $item['valor'];

                
                $sqlreversiondet = "INSERT INTO ccpet_reversion_rubros_det(id_rubro, codigo, fecha, fuente, dependencia, vigencia_codigo ,vigencia, medio_pago, valor, estado) VALUES (?,?,?,?,?,?,?,?,?,?)";
                $request = $this ->insert($sqlreversiondet,[$id, $codigo, $fecha, $fuente, $dependencia, $vigencia_codigo, $vigencia, $medio_pago, $valor, "S"]); 
            }


        }

    }
?>