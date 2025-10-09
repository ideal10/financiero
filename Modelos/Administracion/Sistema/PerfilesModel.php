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
        public function insertPermisos($intId,$arrData){
            $this->intId = $intId;
            $this->delete("DELETE FROM module_permissions WHERE role_id = $this->intId;SET @autoid :=0; 
			UPDATE module_permissions SET id = @autoid := (@autoid+1);
			ALTER TABLE module_permissions Auto_Increment = 1");

            $this->delete("DELETE FROM module_sections_permissions WHERE role_id = $this->intId;SET @autoid :=0; 
			UPDATE module_sections_permissions SET id = @autoid := (@autoid+1);
			ALTER TABLE module_sections_permissions Auto_Increment = 1");

            $this->delete("DELETE FROM module_options_permissions WHERE role_id = $this->intId;SET @autoid :=0; 
			UPDATE module_options_permissions SET id = @autoid := (@autoid+1);
			ALTER TABLE module_options_permissions Auto_Increment = 1");
            foreach ($arrData as $modulo) {
                $sql = "INSERT INTO module_permissions(role_id,module_id,r,w,u,d) VALUES(?,?,?,?,?,?)";
                $request = $this->insert($sql,[$this->intId,$modulo['id'],$modulo['r'],$modulo['w'],$modulo['u'],$modulo['d']]);
                if($request == 0){  $request = ""; break;}
                foreach ($modulo['options'] as $option) {
                    $sql = "INSERT INTO module_options_permissions(role_id,option_id,r,w,u,d) VALUES(?,?,?,?,?,?)";
                    $request = $this->insert($sql,[$this->intId,$option['id'],$option['r'],$option['w'],$option['u'],$option['d']]);
                    if($request == 0){  $request = ""; break;}
                }
                foreach ($modulo['sections'] as $section) {
                    $sql = "INSERT INTO module_sections_permissions(role_id,section_id,r,w,u,d) VALUES(?,?,?,?,?,?)";
                    $request = $this->insert($sql,[$this->intId,$section['id'],$section['r'],$section['w'],$section['u'],$section['d']]);
                    if($request == 0){  $request = ""; break;}

                    foreach ($section['options'] as $option) {
                        $sql = "INSERT INTO module_options_permissions(role_id,option_id,r,w,u,d) VALUES(?,?,?,?,?,?)";
                        $request = $this->insert($sql,[$this->intId,$option['id'],$option['r'],$option['w'],$option['u'],$option['d']]);
                        if($request == 0){  $request = ""; break;}
                    }
                }
            }
            return $request;
        }
        public function selectPermisos($intId){
            $this->intId = $intId;
            $sql = "SELECT idmodule as id,name FROM module";
            $arrModules = $this->select_all($sql);
            foreach ($arrModules as &$module) {
                $sql = "SELECT r,w,u,d FROM module_permissions WHERE module_id = $module[id] AND role_id = $this->intId";
                $request = $this->select($sql);
                if(!empty($request)){
                    $module["r"] = boolval($request["r"]);
                    $module["w"] = boolval($request["w"]);
                    $module["u"] = boolval($request["u"]);
                    $module["d"] = boolval($request["d"]);
                }else{
                    $module["r"] = false;
                    $module["w"] = false;
                    $module["u"] = false;
                    $module["d"] = false;
                }
                
                $sql = "SELECT * FROM module_sections WHERE module_id = $module[id]";
                $arrSections = $this->select_all($sql);
                foreach ($arrSections as &$section) {
                    $sql = "SELECT r,w,u,d FROM module_sections_permissions WHERE section_id = $section[id] AND role_id = $this->intId";
                    $request = $this->select($sql);
                    if(!empty($request)){
                        $section["r"] = boolval($request["r"]);
                        $section["w"] = boolval($request["w"]);
                        $section["u"] = boolval($request["u"]);
                        $section["d"] = boolval($request["d"]);
                    }else{
                        $section["r"] = false;
                        $section["w"] = false;
                        $section["u"] = false;
                        $section["d"] = false;
                    }
                    $sql = "SELECT * FROM module_options WHERE section_id = $section[id]";
                    $arrOptionsSection = $this->select_all($sql);
                    foreach ($arrOptionsSection as &$optionSection) {
                        $sql = "SELECT r,w,u,d FROM module_options_permissions WHERE option_id = $optionSection[id] AND role_id = $this->intId";
                        $request = $this->select($sql);
                        if(!empty($request)){
                            $optionSection["r"] = boolval($request["r"]);
                            $optionSection["w"] = boolval($request["w"]);
                            $optionSection["u"] = boolval($request["u"]);
                            $optionSection["d"] = boolval($request["d"]);
                        }else{
                            $optionSection["r"] = false;
                            $optionSection["w"] = false;
                            $optionSection["u"] = false;
                            $optionSection["d"] = false;
                        }
                    }
                    $section['options'] = $arrOptionsSection;
                }
                $sql = "SELECT * FROM module_options WHERE module_id = $module[id] AND section_id = 0";
                $arrOptions = $this->select_all($sql);
                foreach ($arrOptions as &$option) {
                    $sql = "SELECT r,w,u,d FROM module_options_permissions WHERE option_id = $option[id] AND role_id = $this->intId";
                    $request = $this->select($sql);
                    if(!empty($request)){
                        $option["r"] = boolval($request["r"]);
                        $option["w"] = boolval($request["w"]);
                        $option["u"] = boolval($request["u"]);
                        $option["d"] = boolval($request["d"]);
                    }else{
                        $option["r"] = false;
                        $option["w"] = false;
                        $option["u"] = false;
                        $option["d"] = false;
                    }
                }
                $module['options'] = $arrOptions;
                $module['sections'] = $arrSections;
            }
            return $arrModules;
        }
    }
?>