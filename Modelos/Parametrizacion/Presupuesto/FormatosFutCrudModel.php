<?php
    class FormatosFutCrudModel extends Mysql{
        private $id;
        private $data;

        public function __construct(){
            parent::__construct();
        }

        public function insertDatos(array $data,$crud){
            $this->data = $data;

            if($crud == "codigos"){
                $request = $this->select("SELECT * FROM ptto_codigos_fut WHERE codigo = '{$data['codigo']}'");
                if(empty($request)){
                    $sql = "INSERT INTO ptto_codigos_fut(codigo,nombre) VALUES(?,?)";
                    $request = $this->insert($sql,[$data['codigo'],$data['nombre']]);
                }else{
                    $request = "existe";
                }

            }else if($crud=="fuentes"){
                
                $request = $this->select("SELECT * FROM ptto_fuentes_fut WHERE codigo = '{$data['codigo']}'");
                if(empty($request)){
                     $sql = "INSERT INTO ptto_fuentes_fut(codigo,nombre,aplica) VALUES(?,?,?)";
                    $this->id = $this->insert($sql,[$data['codigo'],$data['nombre'],$data['is_fuente']]);
                    $request = $this->id;
                    $this->insertDatosDetalle($crud);
                }else{
                    $request = "existe";
                }
            }else if($crud=="formatos"){
                $request = $this->select("SELECT * FROM ptto_formatos_fut WHERE codigo = '{$data['codigo']}'");
                if(empty($request)){
                    $sql = "INSERT INTO ptto_formatos_fut(codigo,nombre,fuentes) VALUES(?,?,?)";
                    $this->id = $this->insert($sql,[$data['codigo'],$data['nombre'],json_encode($data['fuentes'],JSON_UNESCAPED_UNICODE)]);
                    $request = $this->id;
                    $this->insertDatosDetalle($crud);
                }else{
                    $request = "existe";
                }
            }

            return $request;
        }

        public function insertDatosDetalle($crud){
            if($crud=="fuentes"){
                $detalle = $this->data['detalle'];
                $this->delete("DELETE FROM ptto_fuentes_fut_det WHERE fuente_id = ?",[$this->id]);
                
                foreach ($detalle as $det) {
                    $sql = "INSERT INTO ptto_fuentes_fut_det(cuipo,fuente_id) VALUES(?,?)";
                    $this->insert($sql,[$det['id'],$this->id]);
                }
            }else if($crud=="formatos"){
                $detalle = $this->data['detalle'];
                $this->delete("DELETE FROM ptto_formatos_fut_det WHERE formato_id = ?",[$this->id]);
                
                foreach ($detalle as $det) {
                    $sql = "INSERT INTO ptto_formatos_fut_det(bpin,indicador,meta,cuenta,codigo_fut,formato_id) VALUES(?,?,?,?,?,?)";
                    $this->insert($sql,[
                        $det['bpin'] != "" ? $det['bpin'] : "",
                        $det['bpin'] != "" ? $det['indicador'] :"",
                        $det['bpin'] != "" ? $det['meta'] :"",
                        $det['bpin'] == "" ? $det['codigo'] : "",
                        $det['codigo_fut_id'],
                        $this->id]);
                }
            }
        }

        public function updateDatos(array $data,$crud){
            $this->data = $data;
            $this->id = $data['consecutivo'];
            if($crud=="codigos"){
                $request = $this->select("SELECT * FROM ptto_codigos_fut WHERE id != $this->id AND codigo = ?",[$data['codigo']]);
                if(empty($request)){
                    $sql = "UPDATE ptto_codigos_fut SET codigo=?,nombre=? WHERE id = ?";
                    $request = $this->update($sql,[$data['codigo'],$data['nombre'],$this->id]);
                }else{
                    $request = "existe";
                }
            }else if($crud == "fuentes"){
                $sql = "SELECT * FROM ptto_fuentes_fut WHERE id != $this->id AND codigo = ?";
                $request = $this->select($sql,[$data['codigo']]);

                if(empty($request)){
                    $sql = "UPDATE ptto_fuentes_fut SET codigo=?,nombre=?, aplica=? WHERE id = ?";
                    $request = $this->update($sql,[$data['codigo'],$data['nombre'],$data['is_fuente'],$this->id]);
                    $this->insertDatosDetalle($crud);
                }else{
                    $request = "existe";
                }
            }else if ($crud == "formatos"){
                $sql = "SELECT * FROM ptto_formatos_fut WHERE id != $this->id AND codigo = ?";
                $request = $this->select($sql,[$data['codigo']]);

                if(empty($request)){
                    $sql = "UPDATE ptto_formatos_fut SET codigo=?,nombre=?,fuentes=? WHERE id = ?";
                    $request = $this->update($sql,[$data['codigo'],$data['nombre'],json_encode($data['fuentes'],JSON_UNESCAPED_UNICODE),$this->id]);
                    $this->insertDatosDetalle($crud);
                }else{
                    $request = "existe";
                }
            }

            return $request;
        }

        public function selectDato($id,$crud){
            if($crud=="codigos"){
                $sql = "SELECT * FROM ptto_codigos_fut WHERE id = ?";
                $request = $this->select($sql,[$id]);
            }else if($crud=="fuentes"){
                $sql = "SELECT * FROM ptto_fuentes_fut WHERE id = ?";
                $request = $this->select($sql,[$id]);

                if(!empty($request)){
                    $sql = "SELECT f.id,f.codigo_fuente as codigo,f.nombre 
                    FROM ptto_fuentes_fut_det det
                    INNER JOIN ccpet_fuentes_cuipo f ON f.id = det.cuipo 
                    WHERE det.fuente_id =?";
                    $request['detalle'] = $this->select_all($sql,[$id]);
                }
            }else if($crud=="formatos"){
                $sql = "SELECT * FROM ptto_formatos_fut WHERE id = ?";
                $request = $this->select($sql,[$id]);
                if(!empty($request)){
                    $request['fuentes'] = json_decode($request['fuentes'],true);
                    $sql = "SELECT det.indicador,
                    det.bpin,
                    det.meta,
                    det.cuenta,
                    co.codigo as codigo_fut,
                    co.nombre as nombre_fut,
                    co.id as codigo_fut_id
                    FROM ptto_formatos_fut_det det
                    INNER JOIN ptto_codigos_fut co ON co.id = det.codigo_fut
                    WHERE det.formato_id =?";
                    $detalle = $this->select_all($sql,[$id]);

                    foreach ($detalle as &$det) {
                        $cuenta = "";
                        if($det['bpin'] != ""){
                            $cuenta = HelperPaginacion::cuentasInversionCCPET(1,1,
                                $det['indicador']."-".$det['bpin']."-".$det['meta']
                            )['data'];    
                        }else{
                            $cuenta = HelperPaginacion::cuentasGastosCCPET(1,1,$det['cuenta'])['data'];
                            if(empty($cuenta)){
                                $cuenta = HelperPaginacion::cuentasIngresosCCPET(1,1,$det['cuenta'])['data'];
                            }
                        }
                        $cuenta = $cuenta[0];
                        $cuenta['codigo_fut'] = $det['codigo_fut'];
                        $cuenta['nombre_fut'] = $det['nombre_fut'];
                        $cuenta['codigo_fut_id'] = $det['codigo_fut_id'];

                        $det = $cuenta;
                    }

                    $request['detalle'] = $detalle;
                }
            }

            return $request;
        }

        public function selectDatos($data,$crud){
            $strBuscar = $data['buscar'];
            $intPagina = $data['pagina'];
            $intPaginas = $data['paginas'];

            $limit ="";
            $intInicio = ($intPagina-1)*$intPaginas;

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            if($crud=="codigos"){
                $sql = "SELECT * FROM ptto_codigos_fut 
                WHERE codigo LIKE '$strBuscar%'  OR nombre LIKE '$strBuscar%' 
                ORDER BY codigo DESC $limit";

                $sqlTotal = "SELECT count(*) as total 
                FROM ptto_codigos_fut 
                WHERE codigo LIKE '$strBuscar%'  OR nombre LIKE '$strBuscar%' ";
            }else if($crud=="fuentes"){
                $sql = "SELECT * FROM ptto_fuentes_fut 
                WHERE codigo LIKE '$strBuscar%'  OR nombre LIKE '$strBuscar%' 
                ORDER BY id DESC $limit";

                $sqlTotal = "SELECT count(*) as total 
                FROM ptto_fuentes_fut 
                WHERE codigo LIKE '$strBuscar%'  OR nombre LIKE '$strBuscar%' ";
            }else if($crud=="formatos"){
                $sql = "SELECT * FROM ptto_formatos_fut 
                WHERE codigo LIKE '$strBuscar%'  OR nombre LIKE '$strBuscar%' 
                ORDER BY id DESC $limit";

                $sqlTotal = "SELECT count(*) as total 
                FROM ptto_formatos_fut 
                WHERE codigo LIKE '$strBuscar%'  OR nombre LIKE '$strBuscar%' ";
            }

            $request = $this->select_all($sql);
            $totalRecords = $this->select($sqlTotal)['total'];

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            
            $startPage = max(1, $intPagina - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }

            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }

        public function selectFuentes(){
            $sql = "SELECT * FROM ptto_fuentes_fut";
            return $this->select_all($sql);
        }

        public function selectProyectos($data){
            $strBuscar = $data['buscar'];
            $intPagina = $data['pagina'];
            $intPaginas = $data['paginas'];

            $limit ="";
            $intInicio = ($intPagina-1)*$intPaginas;
            $intBpin = $intBpin != "" ? " AND cab.id = $intBpin" : "";

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $con = new Mysql();
            $sql = "SELECT 
            cab.id,
            cab.bpin,
            cab.sector,
            cab.objeto,
            cab.programa,
            cab.subprograma,  
            sec.nombre as nombre_seccion,
            dep.nombre as nombre_dependencia,
            pdt.nombre_pdt as nombre_plan,
            pro.nombre as nombre_programa,
            pro.nombre_subprograma,
            se.nombre as nombre_sector,
            cab.estado,
            cab.pdt_id as plan,
            cab.estado_proyecto,
            cab.dependencia,
            cab.inscrito,
            DATE_FORMAT(cab.fecha_registro,'%d/%m/%Y') as fecha_registro,
            DATE_FORMAT(cab.fecha_registro,'%Y') as vigencia,
            DATE_FORMAT(cab.fecha_actualizacion,'%d/%m/%Y') as fecha_actualizacion,
            CONCAT(pg.vigencia_inicial, ' - ', pg.vigencia_final) AS periodo,
            pg.vigencia_inicial,
            ar.nombrearea as responsable
            FROM plan_banco_proyectos cab 
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id 
            WHERE cab.sector LIKE '$strBuscar%' OR cab.programa LIKE '$strBuscar%' OR cab.bpin LIKE '$strBuscar%' AND cab.inscrito = 1
            GROUP BY cab.bpin,cab.seccion,cab.dependencia,cab.sector,cab.programa
            ORDER BY cab.id DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM plan_banco_proyectos cab 
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id 
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            LEFT JOIN pptouniejecu sec ON sec.id_cc = cab.seccion
            LEFT JOIN pptoseccion_presupuestal dep ON dep.id_seccion_presupuestal = cab.dependencia AND YEAR(cab.fecha_registro) = dep.vigencia
            WHERE cab.sector LIKE '$strSector%' AND cab.programa LIKE '$strPrograma%' 
            AND cab.bpin LIKE '$strBpin%' AND cab.inscrito = 1 $intBpin
            GROUP BY cab.bpin,cab.seccion,cab.dependencia,cab.sector,cab.programa";

            $request = $con->select_all($sql);

            foreach ($request as &$det) {
                $sql="SELECT sum(valor) as valor FROM plan_banco_proyectos_det WHERE banco_proyecto_id = $det[id]";
                $totalProgramado = $con->select($sql)['valor']; 
                $det['total_programado'] = $totalProgramado;
            }

            $totalRecords = $con->select($sqlTotal)['total'];
            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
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
            ];
            return $arrResponse;
        }
    }
?>
