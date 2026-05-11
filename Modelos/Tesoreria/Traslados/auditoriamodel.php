<?php
    class auditoriamodel extends Mysql{
        function __construct(){
            parent::__construct();
        }

        public function reporteauditoria($intPaginas,$intPaginaNow,$strBuscar, array $Filtros){
            $strFechaInicial = $Filtros['fechainicial'];
            $strFechaFinal = $Filtros['fechafinal'];
            $modulo = $Filtros['modulo'];
            $rol = $Filtros['rol'];
            $usuario = $Filtros['usuario'];
            $accion = $Filtros['accion'];
          

            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
           
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            } 
            
            $where = "WHERE auditoria.fecha 
            BETWEEN '$strFechaInicial' AND '$strFechaFinal'";

            if($modulo !=""){
                $where .= " AND auditoria.modulo_id='$modulo'";
            }

            if($rol !=""){
                $where .= " AND usuarios.id_rol='$rol'";
            }

            if($usuario !=""){
                $where .= " AND auditoria.usuario_id='$usuario'";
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
            auditoria.consecutivo,
            auditoria.fecha,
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
            ORDER BY auditoria.id DESC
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
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);

            //calcular las paginas
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

             
            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = array(
                "data"=>$request,
                "start_page"=>$startPage,
                "limit_page"=>$limitPages,
                "total_pages"=>$totalPages
            );

            return $arrResponse;
        }

        public function getModulos(){
            $sql= " SELECT id_modulo, nombre
            FROM modulos
            ORDER BY nombre ASC ";

            return $this->select_all($sql);
        }

        public function getUsuarios(){
            $sql= " SELECT id_usu, nom_usu
            FROM usuarios
            ORDER BY nom_usu ASC ";

            return $this->select_all($sql);
        }
        public function getRoles(){
            $sql= " SELECT id_rol,nom_rol
            FROM roles
            ORDER BY nom_rol ASC ";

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
        
    }
?>