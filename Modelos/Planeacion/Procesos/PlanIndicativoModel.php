<?php
    class PlanIndicativoModel extends Mysql{
        private $intConsecutivo;
        private $strCodigo;
        private $strNombre;
        private $intSeccion;
        private $intVigencia;
        private $strEntidad;
        private $strEstado;

        function __construct(){
            parent::__construct();
        }

        public function insertDatos($strCodigo,$strNombre,$intSeccion,$intVigencia,$strEntidad,$strEstado){
            $this->strCodigo = $strCodigo;
            $this->strNombre = $strNombre;
            $this->intSeccion = $intSeccion;
            $this->intVigencia = $intVigencia;
            $this->strEntidad = $strEntidad;
            $this->strEstado = $strEstado;

            $sql = "SELECT * FROM pptoseccion_presupuestal 
            WHERE id_seccion_presupuestal = '$this->strCodigo' AND vigencia = '$this->intVigencia'";
            $request = $this->select_all($sql);
            $return = "";

            if(empty($request)){
                $sql="INSERT INTO pptoseccion_presupuestal(id_seccion_presupuestal,nombre,id_unidad_ejecutora,vigencia,aesgpriet,estado) 
                VALUES(?,?,?,?,?,?)";
                $return = $this->insert($sql,[
                        $this->strCodigo,
                        $this->strNombre,
                        $this->intSeccion,
                        $this->intVigencia,
                        $this->strEntidad,
                        $this->strEstado,
                    ]
                );
            }else{
                $return = "existe";
            }
            return $return;
        }

        public function updateDatos($intConsecutivo,$strNombre,$intSeccion,$intVigencia,$strEntidad,$strEstado){
            $this->strNombre = $strNombre;
            $this->intSeccion = $intSeccion;
            $this->intVigencia = $intVigencia;
            $this->strEntidad = $strEntidad;
            $this->strEstado = $strEstado;

            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM pptoseccion_presupuestal WHERE id_seccion_presupuestal = '$this->strCodigo' 
            AND vigencia = '$this->intVigencia' AND id != $this->intConsecutivo";
            $request = $this->select_all($sql);
            $return = "";

            if(empty($request)){
                $sql="UPDATE pptoseccion_presupuestal SET nombre=?,id_unidad_ejecutora=?,vigencia=?,aesgpriet=?,estado=?
                WHERE id = $this->intConsecutivo";
                $return = $this->update($sql,[
                    $this->strNombre,
                    $this->intSeccion,
                    $this->intVigencia,
                    $this->strEntidad,
                    $this->strEstado,
                ]);
            }else{
                $return = "existe";
            }
            return $return;
        }

        public function selectDatos($intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM pptoseccion_presupuestal WHERE id = $this->intConsecutivo";
            $request = $this->select($sql);
            return $request;
        }

        public function selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strSeccion,$intVigencia,$strNombre){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $sql = "SELECT id,
            de.id_seccion_presupuestal as codigo,
            de.id_unidad_ejecutora as  codigo_seccion,
            de.aesgpriet,
            de.vigencia,
            de.nombre,
            sec.nombre as seccion,
            de.estado
            FROM pptoseccion_presupuestal de
            INNER JOIN pptouniejecu sec ON sec.id_cc = de.id_unidad_ejecutora
            WHERE de.id_unidad_ejecutora LIKE '$strSeccion%' AND de.nombre LIKE '$strNombre%' 
            AND de.id_seccion_presupuestal LIKE '$intCodigo%' AND de.vigencia LIKE '$intVigencia%'
            ORDER BY de.id DESC $limit";

            $sqlTotal = "SELECT count(*) as total 
            FROM pptoseccion_presupuestal de
            INNER JOIN pptouniejecu sec ON sec.id_cc = de.id_unidad_ejecutora
            WHERE de.id_unidad_ejecutora LIKE '$strSeccion%' AND de.nombre LIKE '$strNombre%' 
            AND de.id_seccion_presupuestal LIKE '$intCodigo%' AND de.vigencia LIKE '$intVigencia%'";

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

        public function selectSecciones(){
            $sql = "SELECT id_cc as id,nombre FROM pptouniejecu WHERE estado = 'S' ORDER BY nombre";
            $request = $this->select_all($sql);
            return $request;
        }
        
        public function selectAesgpriet(){
            $sql = "SELECT entidad as codigo, nombre FROM aesgpriet ORDER BY nombre";
            $request = $this->select_all($sql);
            return $request;
        }

        public function selectSectores(){
            $sql = "SELECT codigo, nombre FROM ccpetsectores WHERE version = (SELECT MAX(version) FROM ccpetsectores)";
            $request = $this->select_all($sql);
            return $request;
        }

        public function selectProgramas(){
            $sql = "SELECT codigo, nombre,codigo_subprograma,nombre_subprograma FROM ccpetprogramas WHERE version = (SELECT MAX(version) FROM ccpetprogramas)";
            $request = $this->select_all($sql);
            return $request;
        }

        public function selectPlanes() {
            $sql = "SELECT P.id, 
            P.nombre_pdt as nombre,
            CONCAT(PG.vigencia_inicial, ' - ', PG.vigencia_final) AS periodo, P.id 
            FROM plan_pdt AS P 
            INNER JOIN para_periodos_gobierno AS PG ON P.periodo_gobierno_id = PG.id 
            WHERE P.estado = 'S' ORDER BY P.id";
            $request = $this->select_all($sql);
            return $request;
        }
    }
?>
