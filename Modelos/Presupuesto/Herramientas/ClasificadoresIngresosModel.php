<?php
    class ClasificadoresIngresosModel extends Mysql{
        function __construct(){
            parent::__construct();
        }

        public function insertDatos(array $data){
            $vigencia = getVigenciaActual();
            $user = $_SESSION['nickusu'];
            $fecha = $data['fecha'];
            $nombreClasificador = $data['nombre'];
            $detalles = $data['detalles'];
                        
            $sql = "INSERT INTO ccpet_clasificadoringresos_cab(nombre, estado, user, fecha_creacion) VALUES (?,?,?,?)";
            $id_clasificador = $this->insert($sql,[$nombreClasificador, "S" , $user, $fecha]);

            

            foreach ($detalles as $item){
                $nombre= $item['nombre'];
                $rubros = $item['codigo'];
                $tipo = $item['tipo'];
                

                $sql = "INSERT INTO ccpet_clasificadoringresos_det(rubros, nombre, tipo, id_clasificador)  VALUES (?,?,?,?)";
                $request = $this ->insert($sql,[$rubros, $nombre, $tipo, $id_clasificador]); 
            }
            

            return $id_clasificador;

        }

        
        public function selectDatos($intPaginas, $intPaginaNow, $strBuscar, array $Filtros){
            $strFechaInicial = $Filtros['fecha_inicial'];
            $strFechaFinal = $Filtros['fecha_final'];
            $filtroNombre = $Filtros['nombre'];
            $strEstado = $Filtros['estado'];

            $limit = "";
            $intInicio = ($intPaginaNow - 1) * $intPaginas;

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio, $intPaginas";
            }

            $sql = "SELECT
            id,
            nombre,
            DATE_FORMAT(fecha_creacion, '%d/%m/%Y') AS fecha,
            estado
            FROM ccpet_clasificadoringresos_cab
            WHERE nombre LIKE '%$filtroNombre%'
            AND estado LIKE '%$strEstado%'";

            if($strFechaInicial != "" && $strFechaFinal != ""){
                $sql .= " AND fecha_creacion BETWEEN '$strFechaInicial' AND '$strFechaFinal'";
            } else if($strFechaInicial != ""){
                $sql .= " AND fecha_creacion >= '$strFechaInicial'";
            } else if($strFechaFinal != ""){
                $sql .= " AND fecha_creacion <= '$strFechaFinal'";
            }

            $sql .= " ORDER BY id DESC $limit";

            $sqlTotal = "SELECT COUNT(*) AS total
            FROM ccpet_clasificadoringresos_cab
            WHERE nombre LIKE '%$filtroNombre%'
            AND estado LIKE '%$strEstado%'";

            if($strFechaInicial != "" && $strFechaFinal != ""){
                $sqlTotal .= " AND fecha_creacion BETWEEN '$strFechaInicial' AND '$strFechaFinal'";
            } else if($strFechaInicial != ""){
                $sqlTotal .= " AND fecha_creacion >= '$strFechaInicial'";
            } else if($strFechaFinal != ""){
                $sqlTotal .= " AND fecha_creacion <= '$strFechaFinal'";
            }

            $request = $this->select_all($sql);
            $totalRecords = $this->select($sqlTotal)['total'];
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);

            $totalPages = $totalPages == 0 ? 1 : $totalPages;


            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if($startPage + CANT_BTNS - 1 > $totalPages){
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages + 1);
            $arrResponse = [
                "data" => $request,
                "start_page" => $startPage,
                "limit_page" => $limitPages,
                "total_pages" => $totalPages,
                "total_records" => $totalRecords
            ];

            return $arrResponse;
        }

        public function selectDato(int $id){

            $sql = "SELECT *
            FROM ccpet_clasificadoringresos_cab
            WHERE id = $id";

            $cabecera = $this->select($sql);

            if(empty($cabecera)){return []; }

            $sqlDetalle = "SELECT
            rubros,
            nombre,
            tipo,
            id_clasificador
            FROM ccpet_clasificadoringresos_det
            WHERE id_clasificador = $id";

            $cabecera['detalle'] = $this->select_all($sqlDetalle);

            return $cabecera;
        }

        public function deleteDatos($id){

            $sql = "UPDATE ccpet_clasificadoringresos_cab
            SET estado = 'N'
            WHERE id= ?";
            $this -> update($sql, [$id]);

        
        }

        public function selectConsecutivos(){
            $sql = "SELECT id FROM ccpet_clasificadoringresos_cab
            ORDER BY id ASC";

            return $this->select_all($sql);
        }

        public function updateCabecera(array $arrData){
            $id=$arrData['id'];
            $nombre=$arrData['nombre'];
            $detalles=$arrData['detalles'];


            $sqlClasificadores = "UPDATE ccpet_clasificadoringresos_cab
            SET nombre = ?
            WHERE id =?";
            $this->update($sqlClasificadores,[$nombre,$id]);

            $sqleliminar = "DELETE FROM ccpet_clasificadoringresos_det
            WHERE id_clasificador =?";
            $this->update($sqleliminar,[$id]);


            foreach ($detalles as $item){
                $codigo = $item['codigo'];
                $nombreRubro = $item['nombre'];
                $tipo= $item['tipo'];
                
                
                $sqlDetalle = "INSERT INTO ccpet_clasificadoringresos_det(rubros, nombre, tipo, id_clasificador)  VALUES (?,?,?,?)";
                $request = $this ->insert($sqlDetalle,[$codigo, $nombreRubro, $tipo, $id]); 
            }

        }



    }
?>