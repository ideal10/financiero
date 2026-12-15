<?php
    class AuditoriaModel extends Mysql{
        public function __construct(){
            parent::__construct();
        }

        public function reporteAuditoria($intPaginas,$intPaginaNow,$strBuscar, array $Filtros){
            $strFechaInicial = $Filtros['fecha_inicial'];
            $strFechaFinal = $Filtros['fecha_final'];
            $modulo = $Filtros['modulo'];
            $usuario = $Filtros['usuario'];
            //$accion = $Filtros['accion'];
            $funcion = $Filtros['funcion'];
            $consecutivo = $Filtros['consecutivo'];

            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
        
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            } 
            
            $where = "WHERE DATE (auditoria.fecha)
            BETWEEN '$strFechaInicial' AND '$strFechaFinal'";

            if($modulo !=""){
                $where .= " AND auditoria.modulo_id='$modulo'";
            }


            if($usuario !=""){
                $where .= " AND(
                    usuarios.nom_usu LIKE '%$usuario%'
                    OR usuarios.cc_usu LIKE '%$usuario%'
                    OR roles.nom_rol LIKE '%$usuario%'
                )";
            }

            if($consecutivo !=""){
                $where .= " AND auditoria.consecutivo LIKE '$consecutivo'";
            }

            /*  if($accion !=""){
                $where .= " AND auditoria.accion='$accion'";
            } */

            if($funcion !=""){
                $where .= " AND auditoria.nombre_funcion='$funcion'";
            }
            
            $sql= " SELECT auditoria.id,
            modulos.nombre,
            opciones.nom_opcion,
            auditoria.accion,
            auditoria.nombre_funcion,
            usuarios.nom_usu,
            roles.nom_rol,
            auditoria.detalle,
            auditoria.consecutivo,
            DATE_FORMAT(auditoria.fecha,'%d/%m/%Y %h:%i%p') as fecha,
            auditoria.ip

            FROM auditoria

            INNER JOIN modulos
            ON auditoria.modulo_id = modulos.id_modulo

            INNER JOIN opciones
            ON auditoria.opcion_id = opciones.id_opcion

            INNER JOIN usuarios
            ON auditoria.usuario_id = usuarios.id_usu

            INNER JOIN roles
            ON usuarios.id_rol = roles.id_rol

            $where
            ORDER BY auditoria.fecha DESC
            $limit";

            $sqlTotal = " SELECT count(*) as total
            FROM auditoria

            INNER JOIN modulos
            ON auditoria.modulo_id = modulos.id_modulo

            INNER JOIN opciones
            ON auditoria.opcion_id = opciones.id_opcion

            INNER JOIN usuarios
            ON auditoria.usuario_id = usuarios.id_usu

            INNER JOIN roles
            ON usuarios.id_rol = roles.id_rol

            $where ";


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

        public function selectDetalle($id){
            $sql= " SELECT auditoria.id,
            modulos.nombre,
            opciones.nom_opcion,
            auditoria.accion,
            auditoria.nombre_funcion,
            usuarios.nom_usu,
            roles.nom_rol,
            auditoria.detalle,
            auditoria.consecutivo,
            DATE_FORMAT(auditoria.fecha,'%d/%m/%Y %h:%i%p') as fecha,
            auditoria.ip

            FROM auditoria

            INNER JOIN modulos
            ON auditoria.modulo_id = modulos.id_modulo

            INNER JOIN opciones
            ON auditoria.opcion_id = opciones.id_opcion

            INNER JOIN usuarios
            ON auditoria.usuario_id = usuarios.id_usu

            INNER JOIN roles
            ON usuarios.id_rol = roles.id_rol

            WHERE auditoria.id = ?";

            $request = $this->select($sql,[$id]);
            if(!empty($request)){
                $detalle = $request["detalle"] != "" ? json_decode($request["detalle"],true) : [];

                if(!empty($detalle) ){
                    if(!empty($detalle["detalle"]["contenido"])){
                        foreach($detalle["detalle"]["contenido"] as &$con){
                            $con = explode("|",$con);
                        }
                    }

                    if(!empty($detalle["cabecera"])){
                        foreach($detalle["cabecera"] as &$con){
                            $con = explode("|",$con);
                        }
                    }
                }

                $request["auditoria"] = $detalle;
            }

            return $request;
        }

        public function getModulos(){
            $sql= " SELECT id_modulo, nombre
            FROM modulos
            ORDER BY nombre ASC ";

            return $this->select_all($sql);
        }

        public function getAcciones(){
            $sql= " SHOW COLUMNS FROM auditoria
            LIKE 'accion' ";
            $request= $this->select($sql);

            $enum=$request['Type'];
            preg_match("/^enum\((.*)\)$/",$enum,$matches);

            $acciones=explode(",",str_replace("'","",$matches[1]));

            return $acciones;
        }

        public function getFunciones($idModulo = null): array{
            $consulta = '';
            if($idModulo != null){
                $consulta = "AND modulo_id = $idModulo";
            }
            $sql = "SELECT DISTINCT nombre_funcion
                    FROM auditoria
                    WHERE nombre_funcion IS NOT NULL
                    AND nombre_funcion <> '' $consulta
                    ORDER BY nombre_funcion";

            $rows = $this->select_all($sql);

            return array_column($rows, 'nombre_funcion');
        }

        public function get($intPaginas,$intPaginaNow,$strBuscar, array $Filtros){
            $strFechaInicial = $Filtros['fecha_inicial'];
            $strFechaFinal = $Filtros['fecha_final'];
            $modulo = $Filtros['modulo'];
            $usuario = $Filtros['usuario'];
            $accion = $Filtros['accion'];
          

            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
           
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            } 
            
            $where = "WHERE DATE (auditoria.fecha)
            BETWEEN '$strFechaInicial' AND '$strFechaFinal'";

            if($modulo !=""){
                $where .= " AND auditoria.modulo_id='$modulo'";
            }


            if($usuario !=""){
                $where .= " AND(
                 usuarios.nom_usu LIKE '%$usuario%'
                 OR usuarios.cc_usu LIKE '%$usuario%'
                 OR roles.nom_rol LIKE '%$usuario%'
                )";
            }

            if($accion !=""){
                $where .= " AND auditoria.accion='$accion'";
            }
            

            $sql= " SELECT auditoria.id,
            modulos.nombre,
            opciones.nom_opcion,
            auditoria.accion,
            auditoria.nombre_funcion,
            usuarios.nom_usu,
            roles.nom_rol,
            auditoria.detalle,
            auditoria.consecutivo,
            DATE_FORMAT(auditoria.fecha,'%d/%m/%Y %h:%i%p') as fecha,
            auditoria.ip

            FROM auditoria

            INNER JOIN modulos
            ON auditoria.modulo_id = modulos.id_modulo

            INNER JOIN opciones
            ON auditoria.opcion_id = opciones.id_opcion

            INNER JOIN usuarios
            ON auditoria.usuario_id = usuarios.id_usu

            INNER JOIN roles
            ON usuarios.id_rol = roles.id_rol

            $where
            ORDER BY auditoria.fecha DESC
            $limit";

            $sqlTotal = " SELECT count(*) as total
            FROM auditoria

            INNER JOIN modulos
            ON auditoria.modulo_id = modulos.id_modulo

            INNER JOIN opciones
            ON auditoria.opcion_id = opciones.id_opcion

            INNER JOIN usuarios
            ON auditoria.usuario_id = usuarios.id_usu

            INNER JOIN roles
            ON usuarios.id_rol = roles.id_rol

            $where ";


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
        
    }
?>