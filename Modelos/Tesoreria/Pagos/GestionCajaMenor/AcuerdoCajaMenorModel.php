<?php
    class AcuerdoCajaMenorModel extends Mysql{
        function __construct(){
            parent::__construct();
        }

        public function insertDatos(array $data){
            $vigencia = getVigenciaActual();
            $fecha = $data['fecha'];
            $numeroAcuerdo = $data ['numero'];
            $detalleAcuerdo = $data['detalle'];
            $valor = $data['valor'];
                        
            $sql = "INSERT INTO tesoacuerdo(consecutivo,detalle_acuerdo,fecha,vigencia,valor,estado) VALUES(?,?,?,?,?,?)";
            $idAcuerdo = $this->insert($sql,[$numeroAcuerdo, $detalleAcuerdo, $fecha, $vigencia, $valor, "S"]);
            

            return $idAcuerdo;

        }

        public function deleteDatos($id){
            $sql = "UPDATE tesoacuerdo
            SET estado = 'N'
            WHERE id_acuerdo = $id";
            $this -> update($sql, []);
        } 
        
        
        public function selectDatos($intPaginas, $intPaginaNow, array $Filtros){

            $strFechaInicial = $Filtros['fecha_inicial'];
            $strFechaFinal = $Filtros['fecha_final'];
            $filtroNumero = $Filtros['numero'];
            $filtroDetalle = $Filtros['detalle'];
            $strEstado = $Filtros['estado'];

            $intPaginas = intval($intPaginas);
            $intPaginaNow = max(1, intval($intPaginaNow));

            $limit = "";
            $intInicio = ($intPaginaNow - 1) * $intPaginas;

            if($intPaginas > 0){
                $limit = " LIMIT $intInicio, $intPaginas";
            }

            $sql = "SELECT
            id_acuerdo,
            consecutivo,
            detalle_acuerdo,
            DATE_FORMAT(fecha,'%d/%m/%Y') AS fecha,
            vigencia,
            valor,
            estado
            FROM tesoacuerdo
            WHERE consecutivo LIKE '%$filtroNumero%'
            AND detalle_acuerdo LIKE '%$filtroDetalle%'
            AND estado LIKE '%$strEstado%'
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            ORDER BY id_acuerdo DESC
            $limit";

            $sqlTotal = "SELECT COUNT(*) AS total
            FROM tesoacuerdo
            WHERE consecutivo LIKE '%$filtroNumero%'
            AND detalle_acuerdo LIKE '%$filtroDetalle%'
            AND estado LIKE '%$strEstado%'
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'";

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
            $sql = "SELECT * FROM tesoacuerdo
            WHERE id_acuerdo = $id";

            return $this->select($sql);
        }

        public function updateCabecera(array $arrData){
            $id = $arrData['id'];
            $fecha = $arrData['fecha'];
            $numeroAcuerdo = $arrData['numero'];
            $valor = $arrData['valor'];
            $detalleAcuerdo = $arrData['detalle'];

            $sql = "UPDATE tesoacuerdo
            SET fecha = ?, consecutivo = ?, valor = ?, detalle_acuerdo = ?
            WHERE id_acuerdo = ?";

            return $this->update($sql, [$fecha, $numeroAcuerdo, $valor, $detalleAcuerdo, $id]);
        }

        public function validarEgresoApertura(int $idAcuerdo){
            $sql = "SELECT COUNT(*) AS total
            FROM tesoegresocajamenor
            WHERE actoadministrativo = ?
            AND tipo_egreso = 'apertura'
            AND estado = 'S'";

            $request = $this->select($sql, [$idAcuerdo]);

            return $request['total'] > 0;
        }

    }   
?>
