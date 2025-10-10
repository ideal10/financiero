<?php
    class PerfilesModel extends Mysql{
        private $strNombre;
        private $strDescripcion;
        private $intOrden;
        private $intEstado;
        private $strImagen;
        private $intConsecutivo;
        function __construct(){
            parent::__construct();
        }
        public function selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strBuscar){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }
            $sql = "SELECT id_rol as id,
            nom_rol as nombre,
            est_rol as estado, 
            desc_rol as descripcion 
            FROM roles
            WHERE id_rol LIKE '$intCodigo%' AND nom_rol LIKE '$strBuscar%'
            ORDER BY id_rol DESC $limit";

            $sqlTotal = "SELECT count(*) as total FROM modulos
            WHERE id_rol LIKE '$intCodigo%' AND nom_rol LIKE '$strBuscar%'";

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
        public function selectDatos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM modulos WHERE id = $this->intConsecutivo";
            $request = $this->select($sql);
            if($request['img'] ==""){ $request['img'] = "imagen_defecto.png";}
            return $request;
        }
        public function insertDatos($strNombre,$strDescripcion,$intOrden,$intEstado,$strImagen){
            $this->strNombre = $strNombre;
            $this->strDescripcion = $strDescripcion;
            $this->intOrden = $intOrden;
            $this->intEstado = $intEstado;
            $this->strImagen = $strImagen;
            $sql = "SELECT * FROM modulos WHERE nombre = '$this->strNombre'";
            $request = $this->select($sql);
            if(empty($request)){
                $sql = "INSERT INTO modulos(nombre,orden,estado,descripcion,img) VALUES(?,?,?,?,?)";
                $request = $this->insert($sql,[$this->strNombre,$this->intOrden, $this->intEstado,$this->strDescripcion,$this->strImagen]);
                $this->update("UPDATE modulos SET id_modulo =? WHERE id = $request",[$request]);
            }else{
                $request = "existe";
            }
            return $request;
        }
        public function updateDatos($intConsecutivo,$strNombre,$strDescripcion,$intOrden,$intEstado,$strImagen){
            $this->strNombre = $strNombre;
            $this->strDescripcion = $strDescripcion;
            $this->intOrden = $intOrden;
            $this->intEstado = $intEstado;
            $this->strImagen = $strImagen;
            $this->intConsecutivo = $intConsecutivo;

            $sql = "SELECT * FROM modulos WHERE nombre = '$this->strNombre' AND id != $this->intConsecutivo";
            $request = $this->select($sql); 
            if(empty($request)){
                $sql = "UPDATE modulos SET nombre =?,orden=?,estado=?,descripcion=?,img=? WHERE id = $this->intConsecutivo";
                $arrData = [$this->strNombre,$this->intOrden,$this->intEstado,$this->strDescripcion,$this->strImagen];
                if($strImagen == ""){
                    $sql = "UPDATE modulos SET nombre =?,orden=?,estado=?,descripcion=? WHERE id = $this->intConsecutivo";
                    $arrData = [$this->strNombre,$this->intOrden,$this->intEstado,$this->strDescripcion];
                }
                $request = $this->update($sql,$arrData);
            }else{
                $request = "existe";
            }
            return $request;
        }
        public function deleteDatos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "DELETE FROM modulos WHERE id = $this->intConsecutivo";
            $request = $this->delete($sql);
            return $request;
        }
        public function insertPermisos($intConsecutivo,$arrData){
            $this->intConsecutivo = $intConsecutivo;
            $this->delete("DELETE FROM modulo_permissions WHERE role_id = $this->intConsecutivo;SET @autoid :=0; 
			UPDATE modulo_permissions SET id = @autoid := (@autoid+1);
			ALTER TABLE modulo_permissions Auto_Increment = 1");

            $this->delete("DELETE FROM modulo_sections_permissions WHERE role_id = $this->intConsecutivo;SET @autoid :=0; 
			UPDATE modulo_sections_permissions SET id = @autoid := (@autoid+1);
			ALTER TABLE modulo_sections_permissions Auto_Increment = 1");

            $this->delete("DELETE FROM modulo_options_permissions WHERE role_id = $this->intConsecutivo;SET @autoid :=0; 
			UPDATE modulo_options_permissions SET id = @autoid := (@autoid+1);
			ALTER TABLE modulo_options_permissions Auto_Increment = 1");
            foreach ($arrData as $modulo) {
                $sql = "INSERT INTO modulo_permissions(role_id,modulo_id,r,w,u,d) VALUES(?,?,?,?,?,?)";
                $request = $this->insert($sql,[$this->intConsecutivo,$modulo['id'],$modulo['r'],$modulo['w'],$modulo['u'],$modulo['d']]);
                if($request == 0){  $request = ""; break;}
                foreach ($modulo['options'] as $option) {
                    $sql = "INSERT INTO modulo_options_permissions(role_id,option_id,r,w,u,d) VALUES(?,?,?,?,?,?)";
                    $request = $this->insert($sql,[$this->intConsecutivo,$option['id'],$option['r'],$option['w'],$option['u'],$option['d']]);
                    if($request == 0){  $request = ""; break;}
                }
                foreach ($modulo['sections'] as $section) {
                    $sql = "INSERT INTO modulo_sections_permissions(role_id,section_id,r,w,u,d) VALUES(?,?,?,?,?,?)";
                    $request = $this->insert($sql,[$this->intConsecutivo,$section['id'],$section['r'],$section['w'],$section['u'],$section['d']]);
                    if($request == 0){  $request = ""; break;}

                    foreach ($section['options'] as $option) {
                        $sql = "INSERT INTO modulo_options_permissions(role_id,option_id,r,w,u,d) VALUES(?,?,?,?,?,?)";
                        $request = $this->insert($sql,[$this->intConsecutivo,$option['id'],$option['r'],$option['w'],$option['u'],$option['d']]);
                        if($request == 0){  $request = ""; break;}
                    }
                }
            }
            return $request;
        }
        public function selectPermisos($intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT id_modulo as id,nombre FROM modulos ORDER BY orden";
            $arrModulos = $this->select_all($sql);
            foreach ($arrModulos as &$modulo) {
                $sql = "SELECT r,w,u,d FROM modulo_rol WHERE id_modulo = $modulo[id] AND id_rol = $this->intConsecutivo";
                $request = $this->select($sql);
                $modulo['etiqueta'] = str_replace(" ","",$modulo['nombre']);
                if(!empty($request)){
                    $modulo["r"] = boolval($request["r"]);
                    $modulo["w"] = boolval($request["w"]);
                    $modulo["u"] = boolval($request["u"]);
                    $modulo["d"] = boolval($request["d"]);
                }else{
                    $modulo["r"] = false;
                    $modulo["w"] = false;
                    $modulo["u"] = false;
                    $modulo["d"] = false;
                }
                
                $sql = "SELECT id_nivel as id,id_modulo,nombre,orden FROM niveles WHERE id_modulo = $modulo[id] AND estado = 1 ORDER BY orden";
                $arrNiveles = $this->select_all($sql);
                foreach ($arrNiveles as &$nivel) {
                    $sql = "SELECT r,w,u,d FROM modulos_niveles_permisos WHERE nivel_id = $nivel[id] AND rol_id = $this->intConsecutivo";
                    $request = $this->select($sql);
                    $nivel['etiqueta'] = str_replace(" ","",$nivel['nombre']);
                    if(!empty($request)){
                        $nivel["r"] = boolval($request["r"]);
                        $nivel["w"] = boolval($request["w"]);
                        $nivel["u"] = boolval($request["u"]);
                        $nivel["d"] = boolval($request["d"]);
                    }else{
                        $nivel["r"] = false;
                        $nivel["w"] = false;
                        $nivel["u"] = false;
                        $nivel["d"] = false;
                    }
                    $sql = "SELECT * FROM modulos_secciones WHERE menu_id = $nivel[id] AND modulo_id = $modulo[id]  AND estado = 1 ORDER BY orden";
                    $arrSecciones = $this->select_all($sql);
                    foreach ($arrSecciones as &$seccion) {
                        $sql = "SELECT r,w,u,d FROM modulos_secciones_permisos WHERE seccion_id = $seccion[id] AND rol_id = $this->intConsecutivo";
                        $request = $this->select($sql);
                        $seccion['etiqueta'] = str_replace(" ","",$seccion['nombre']);
                        if(!empty($request)){
                            $seccion["r"] = boolval($request["r"]);
                            $seccion["w"] = boolval($request["w"]);
                            $seccion["u"] = boolval($request["u"]);
                            $seccion["d"] = boolval($request["d"]);
                        }else{
                            $seccion["r"] = false;
                            $seccion["w"] = false;
                            $seccion["u"] = false;
                            $seccion["d"] = false;
                        }
                        $sql = "SELECT *,nom_opcion as nombre, id_opcion as id 
                        FROM opciones 
                        WHERE orden_sub_menu = $seccion[id] AND estado = 1 ORDER BY orden";
                        $arrOpciones = $this->select_all($sql);
                        foreach ($arrOpciones as &$opcion) {
                            $sql = "SELECT r,w,u,d FROM rol_priv WHERE id_opcion = $opcion[id] AND id_rol = $this->intConsecutivo";
                            $request = $this->select($sql);
                            $opcion['etiqueta'] = str_replace(" ","",$opcion['nombre']);
                            if(!empty($request)){
                                $opcion["r"] = boolval($request["r"]);
                                $opcion["w"] = boolval($request["w"]);
                                $opcion["u"] = boolval($request["u"]);
                                $opcion["d"] = boolval($request["d"]);
                            }else{
                                $opcion["r"] = false;
                                $opcion["w"] = false;
                                $opcion["u"] = false;
                                $opcion["d"] = false;
                            }
                        }
                        unset($opcion);
                        $seccion['opciones']['data'] = $arrOpciones;
                        $seccion['opciones']["r"]=!empty(array_filter($arrOpciones,function($e){return $e['r'];}));
                        $seccion['opciones']["w"]=!empty(array_filter($arrOpciones,function($e){return $e['w'];}));
                        $seccion['opciones']["u"]=!empty(array_filter($arrOpciones,function($e){return $e['u'];}));
                        $seccion['opciones']["d"]=!empty(array_filter($arrOpciones,function($e){return $e['d'];}));
                    }
                    $sql = "SELECT *,nom_opcion as nombre, id_opcion as id 
                    FROM opciones 
                    WHERE niv_opcion = $nivel[id] AND modulo = $modulo[id] AND estado = 1 ORDER BY orden";
                    $arrOpciones = $this->select_all($sql);
                    foreach ($arrOpciones as &$opcion) {
                        $sql = "SELECT r,w,u,d FROM rol_priv WHERE id_opcion = $opcion[id] AND id_rol = $this->intConsecutivo";
                        $request = $this->select($sql);
                        $opcion['etiqueta'] = str_replace(" ","",$opcion['nombre']);
                        if(!empty($request)){
                            $opcion["r"] = boolval($request["r"]);
                            $opcion["w"] = boolval($request["w"]);
                            $opcion["u"] = boolval($request["u"]);
                            $opcion["d"] = boolval($request["d"]);
                        }else{
                            $opcion["r"] = false;
                            $opcion["w"] = false;
                            $opcion["u"] = false;
                            $opcion["d"] = false;
                        }
                    }
                    unset($opcion);
                    $nivel['secciones']['data'] = $arrSecciones;
                    $nivel['secciones']["r"]=!empty(array_filter($arrSecciones,function($e){return $e['r'];}));
                    $nivel['secciones']["w"]=!empty(array_filter($arrSecciones,function($e){return $e['w'];}));
                    $nivel['secciones']["u"]=!empty(array_filter($arrSecciones,function($e){return $e['u'];}));
                    $nivel['secciones']["d"]=!empty(array_filter($arrSecciones,function($e){return $e['d'];}));

                    $nivel['opciones']['data'] = $arrOpciones;
                    $nivel['opciones']["r"]=!empty(array_filter($arrOpciones,function($e){return $e['r'];}));
                    $nivel['opciones']["w"]=!empty(array_filter($arrOpciones,function($e){return $e['w'];}));
                    $nivel['opciones']["u"]=!empty(array_filter($arrOpciones,function($e){return $e['u'];}));
                    $nivel['opciones']["d"]=!empty(array_filter($arrOpciones,function($e){return $e['d'];}));
                }
                $modulo['niveles']['data'] = $arrNiveles;
                $modulo['niveles']["r"]=!empty(array_filter($arrNiveles,function($e){return $e['r'];}));
                $modulo['niveles']["w"]=!empty(array_filter($arrNiveles,function($e){return $e['w'];}));
                $modulo['niveles']["u"]=!empty(array_filter($arrNiveles,function($e){return $e['u'];}));
                $modulo['niveles']["d"]=!empty(array_filter($arrNiveles,function($e){return $e['d'];}));
            }
            return $arrModulos;
        }
    }
?>