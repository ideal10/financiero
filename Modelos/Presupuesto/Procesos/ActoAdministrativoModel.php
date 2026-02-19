<?php 
    class ActoAdministrativoModel extends Mysql {
        private $arrData;

        function __construct(){
            parent::__construct();
        }

        public function insertDatos(array $data){
            $consecutivo = getConsecutivoVigencia("ccpetacuerdos","consecutivo");
            $this->arrData = $data;
            $sql = "INSERT INTO ccpetacuerdos (consecutivo, numero_acuerdo, fecha, vigencia, valoradicion, 
            valorreduccion, valortraslado, valorinicial, estado, tipo, tipo_acto_adm,archivo) 
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?)";
            $this->insert($sql,[
                $consecutivo,
                $this->arrData['numero'],
                $this->arrData['fecha'],
                getVigenciaActual(),
                $this->arrData['tipo_acuerdo'] == "I" ? 0 : $this->arrData['adicion'],
                $this->arrData['tipo_acuerdo'] == "I" ? 0 : $this->arrData['reduccion'],
                $this->arrData['tipo_acuerdo'] == "I" ? 0 : $this->arrData['traslado'],
                $this->arrData['tipo_acuerdo'] == "M" ? 0 : $this->arrData['inicial'] ,
                "S",
                $this->arrData['tipo_acuerdo'],
                $this->arrData['tipo_acto'],
                $this->arrData['archivo'],
            ]);

            return $consecutivo;
        }

        public function updateDatos(array $data){
            $this->arrData = $data;
            $request ="";
            if($this->arrData['archivo'] != ""){
                $sql = "UPDATE ccpetacuerdos SET numero_acuerdo=?, fecha=?,valoradicion=?, 
                valorreduccion=?, valortraslado=?, valorinicial=?, tipo=?, tipo_acto_adm=?,archivo=? 
                WHERE consecutivo = ? AND vigencia = ?";
                $request = $this->update($sql,[
                    $this->arrData['numero'],
                    $this->arrData['fecha'],
                    $this->arrData['tipo_acuerdo'] == "I" ? 0 : $this->arrData['adicion'],
                    $this->arrData['tipo_acuerdo'] == "I" ? 0 : $this->arrData['reduccion'],
                    $this->arrData['tipo_acuerdo'] == "I" ? 0 : $this->arrData['traslado'],
                    $this->arrData['tipo_acuerdo'] == "M" ? 0 : $this->arrData['inicial'] ,
                    $this->arrData['tipo_acuerdo'],
                    $this->arrData['tipo_acto'],
                    $this->arrData['archivo'],
                    $this->arrData['id'],
                    $this->arrData['vigencia']
                ]);
            }else{
                $sql = "UPDATE ccpetacuerdos SET numero_acuerdo=?, fecha=?,valoradicion=?, 
                valorreduccion=?, valortraslado=?, valorinicial=?, tipo=?, tipo_acto_adm=?
                WHERE consecutivo = ? AND vigencia = ?";
                $request = $this->update($sql,[
                    $this->arrData['numero'],
                    $this->arrData['fecha'],
                    $this->arrData['tipo_acuerdo'] == "I" ? 0 : $this->arrData['adicion'],
                    $this->arrData['tipo_acuerdo'] == "I" ? 0 : $this->arrData['reduccion'],
                    $this->arrData['tipo_acuerdo'] == "I" ? 0 : $this->arrData['traslado'],
                    $this->arrData['tipo_acuerdo'] == "M" ? 0 : $this->arrData['inicial'] ,
                    $this->arrData['tipo_acuerdo'],
                    $this->arrData['tipo_acto'],
                    $this->arrData['id'],
                    $this->arrData['vigencia']
                ]);
            }

            return $request;
        }

        public function selectDato(int $id,int $vigencia){
            $sql = "SELECT consecutivo,
            numero_acuerdo as numero,
            fecha,
            vigencia,
            valoradicion as adicion,
            valorreduccion as reduccion, 
            valortraslado as traslado,
            valorinicial as inicial,
            tipo_acto_adm as tipo_acto,
            tipo as tipo_acuerdo,
            archivo,
            estado
            FROM ccpetacuerdos WHERE consecutivo = $id AND vigencia = $vigencia";
            $request = $this->select($sql);
            return $request;
        }

        public function selectDatos($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strBuscar){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $sql = "SELECT id_acuerdo as id,consecutivo,
            numero_acuerdo as numero,
            DATE_FORMAT(fecha,'%d/%m/%Y') as fecha,
            vigencia,
            valoradicion as adicion,
            valorreduccion as reduccion, 
            valortraslado as traslado,
            valorinicial as inicial,
            tipo_acto_adm as tipo_acto,
            tipo as tipo_acuerdo,
            archivo,
            estado
            FROM ccpetacuerdos 
            WHERE numero_acuerdo LIKE '$strBuscar%' 
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
            ORDER BY id_acuerdo DESC $limit";

            $sqlTotal = "SELECT COUNT(*) as total
            FROM ccpetacuerdos 
            WHERE numero_acuerdo LIKE '$strBuscar%' 
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
            ORDER BY id_acuerdo DESC $limit";

            $request = $this->select_all($sql);
            $totalRecords = $this->select($sqlTotal)['total'];

            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = array("data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages);
            return $arrResponse;
        }

        public function deleteDatos(int $id, int $vigencia){
            $sql = "UPDATE ccpetacuerdos SET estado = ? WHERE consecutivo = ? AND vigencia = ?";
            $request = $this->update($sql,["N",$id,$vigencia]);
            return $request;
        }

    }

?>