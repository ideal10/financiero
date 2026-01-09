<?php
    class UsuariosModel extends Mysql{
        private $strNombre;
        private $intEstado;
        private $strImagen;
        private $intConsecutivo;
        private $intPerfil;
        private $strUsuario;
        private $strDocumento;
        private $strCorreo;
        private $strContrasena;

        function __construct(){
            parent::__construct();
        }

        public function selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strBuscar){
            $condicion ="";
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            if($_SESSION['id'] != 1){
                $condicion = "AND u.id_usu != 1";
            }

            $sql = "SELECT u.id_usu as id,
            u.nom_usu as nombre,
            u.usu_usu as usuario,
            u.cc_usu as documento,
            u.est_usu as estado, 
            u.foto_usu as img,
            r.nom_rol as perfil 
            FROM usuarios u
            INNER JOIN  roles r ON r.id_rol = u.id_rol
            WHERE u.id_usu LIKE '$intCodigo%' AND (u.nom_usu LIKE '$strBuscar%' OR r.nom_rol LIKE '$strBuscar%' 
            OR u.cc_usu LIKE '$strBuscar%' OR u.usu_usu LIKE '$strBuscar%') $condicion
            ORDER BY u.id_usu DESC $limit";

            $sqlTotal = "SELECT count(*) as total FROM usuarios u
            INNER JOIN  roles r ON r.id_rol = u.id_rol
            WHERE u.id_usu LIKE '$intCodigo%' AND (u.nom_usu LIKE '$strBuscar%' OR r.nom_rol LIKE '$strBuscar%' 
            OR u.cc_usu LIKE '$strBuscar%' OR u.usu_usu LIKE '$strBuscar%') $condicion
            ORDER BY u.id_usu";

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
            $sql = "SELECT id_usu as id,
            id_rol,
            nom_usu as nombre,
            usu_usu as usuario,
            cc_usu as documento,
            est_usu as estado, 
            foto_usu as img,
            correo,
            pass_usu as contrasena
            FROM usuarios WHERE id_usu = $this->intConsecutivo";
            $request = $this->select($sql);
            if($request['img'] ==""){ $request['img'] = "usuario_defecto.png";}
            return $request;
        }

        public function insertDatos($strNombre,$strUsuario,$strDocumento,$strCorreo,$intPerfil,$strImagen,$strContrasena,$intEstado){
            $this->strNombre = $strNombre;
            $this->strUsuario = $strUsuario;
            $this->strDocumento = $strDocumento;
            $this->strCorreo = $strCorreo;
            $this->intPerfil = $intPerfil;
            $this->strImagen = $strImagen;
            $this->strContrasena = $strContrasena;
            $this->intEstado = $intEstado;
            $sql = "SELECT * FROM usuarios WHERE cc_usu = '$this->strDocumento' OR correo = '$this->strCorreo'";
            $request = $this->select($sql);
            if(empty($request)){
                $sql = "INSERT INTO usuarios(nom_usu,usu_usu,cc_usu,correo,id_rol,foto_usu,pass_usu,est_usu) VALUES(?,?,?,?,?,?,?,?)";
                $arrData = [
                    $this->strNombre,
                    $this->strUsuario,
                    $this->strDocumento,
                    $this->strCorreo,
                    $this->intPerfil,
                    $this->strImagen,
                    $this->strContrasena,
                    $this->intEstado
                ];
                $request = $this->insert($sql,$arrData);
                $this->insertVigenciaUsuario();
            }else{
                $request = "existe";
            }
            return $request;
        }

        public function updateDatos($intConsecutivo,$strNombre,$strUsuario,$strDocumento,$strCorreo,$intPerfil,$strImagen,$strContrasena,$intEstado){
            $this->intConsecutivo = $intConsecutivo;
            $this->strNombre = $strNombre;
            $this->strUsuario = $strUsuario;
            $this->strDocumento = $strDocumento;
            $this->strCorreo = $strCorreo;
            $this->intPerfil = $intPerfil;
            $this->strImagen = $strImagen;
            $this->strContrasena = $strContrasena;
            $this->intEstado = $intEstado;

            $sql = "SELECT * FROM usuarios WHERE (cc_usu = '$this->strNombre' OR correo = '$this->strCorreo') AND id_usu != $this->intConsecutivo";
            $request = $this->select($sql); 
            if(empty($request)){
                $arrData = [
                    $this->strNombre,
                    $this->strUsuario,
                    $this->strDocumento,
                    $this->strCorreo,
                    $this->intPerfil,
                    $this->strImagen,
                    $this->intEstado,
                ];

                if($this->strContrasena ==""){
                    $sql = "UPDATE usuarios SET nom_usu=?,usu_usu=?,cc_usu=?,correo=?,id_rol=?,foto_usu=?,est_usu=?
                    WHERE id_usu = $this->intConsecutivo";
                }else{
                    $sql = "UPDATE usuarios SET nom_usu=?,usu_usu=?,cc_usu=?,correo=?,id_rol=?,foto_usu=?,est_usu=?,pass_usu=?
                    WHERE id_usu = $this->intConsecutivo";
                    array_push($arrData,$this->strContrasena);
                }
                
                $request = $this->update($sql,$arrData);
            }else{
                $request = "existe";
            }
            $this->updateSessionPerfil($this->intConsecutivo);
            return $request;
        }

        public function deleteDatos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "DELETE FROM usuarios WHERE id_usu = $this->intConsecutivo";
            $request = $this->delete($sql);
            return $request;
        }

        public function insertPermisos($intConsecutivo,$intPerfil,$arrData){
            $this->intConsecutivo = $intConsecutivo;
            $this->intPerfil = $intPerfil;
            $this->delete("DELETE FROM modulo_rol WHERE id_rol = $this->intPerfil AND usuario_id = $this->intConsecutivo;SET @autoid :=0; 
			UPDATE modulo_rol SET id = @autoid := (@autoid+1);
			ALTER TABLE modulo_rol Auto_Increment = 1");

            $this->delete("DELETE FROM modulos_niveles_permisos WHERE rol_id = $this->intPerfil AND usuario_id = $this->intConsecutivo;SET @autoid :=0; 
			UPDATE modulos_niveles_permisos SET id = @autoid := (@autoid+1);
			ALTER TABLE modulos_niveles_permisos Auto_Increment = 1");

            $this->delete("DELETE FROM modulos_secciones_permisos WHERE rol_id = $this->intPerfil AND usuario_id = $this->intConsecutivo;SET @autoid :=0; 
			UPDATE modulos_secciones_permisos SET id = @autoid := (@autoid+1);
			ALTER TABLE modulos_secciones_permisos Auto_Increment = 1");

            $this->delete("DELETE FROM rol_priv WHERE id_rol = $this->intPerfil AND usuario_id = $this->intConsecutivo;SET @autoid :=0; 
			UPDATE rol_priv SET id_rolpriv = @autoid := (@autoid+1);
			ALTER TABLE rol_priv Auto_Increment = 1");

            foreach ($arrData as $modulo) {
                $sql = "INSERT INTO modulo_rol(id_rol,id_modulo,r,w,u,d,usuario_id) VALUES(?,?,?,?,?,?,?)";
                $request = $this->insert($sql,[$this->intPerfil,$modulo['id'],intval($modulo['r']),intval($modulo['w']),intval($modulo['u']),intval($modulo['d']),$this->intConsecutivo]);

                if($request == 0){  
                    $request = ""; break;
                }

                foreach ($modulo['niveles']['data'] as $nivel) {
                    $sql = "INSERT INTO modulos_niveles_permisos(rol_id,nivel_id,r,w,u,d,usuario_id) VALUES(?,?,?,?,?,?,?)";
                    $request = $this->insert($sql,[$this->intPerfil,$nivel['id'],intval($nivel['r']),intval($nivel['w']),intval($nivel['u']),intval($nivel['d']),$this->intConsecutivo]);
                    
                    if($request == 0){  
                        $request = ""; break;
                    }
                    
                    foreach ($nivel['opciones']['data'] as $opcion) {
                        $sql = "INSERT INTO rol_priv(id_rol,id_opcion,r,w,u,d,usuario_id) VALUES(?,?,?,?,?,?,?)";
                        $request = $this->insert($sql,[$this->intPerfil,$opcion['id'],intval($opcion['r']),intval($opcion['w']),intval($opcion['u']),intval($opcion['d']),$this->intConsecutivo]);

                        if($request == 0){  
                            $request = ""; break;
                        }
                    }
                    foreach ($nivel['secciones']['data'] as $seccion) {
                        $sql = "INSERT INTO modulos_secciones_permisos(rol_id,seccion_id,r,w,u,d,usuario_id) VALUES(?,?,?,?,?,?,?)";
                        $request = $this->insert($sql,[$this->intPerfil,$seccion['id'],intval($seccion['r']),intval($seccion['w']),intval($seccion['u']),intval($seccion['d']),$this->intConsecutivo]);

                        if($request == 0){  
                            $request = ""; break;
                        }
    
                        foreach ($seccion['opciones']['data'] as $opcion) {
                            $sql = "INSERT INTO rol_priv(id_rol,id_opcion,r,w,u,d,usuario_id) VALUES(?,?,?,?,?,?,?)";
                            $request = $this->insert($sql,[$this->intPerfil,$opcion['id'],intval($opcion['r']),intval($opcion['w']),intval($opcion['u']),intval($opcion['d']),$this->intConsecutivo]);
                            if($request == 0){  
                                $request = ""; break;
                            }
                        }
                    }
                }
            }
            return $request;
        }

        private function insertVigenciaUsuario(){
            $fechaVigente = date_format(date_create("now"),"Y-m-d");
            $arrFecha = explode("-",$fechaVigente);
            $vigencia = $arrFecha[0];

            $sql = "INSERT INTO dominios(valor_inicial,valor_final,descripcion_valor,nombre_dominio,tipo,descripcion_dominio) VALUES (?,?,?,?,?,?)";
            $data = [
                $this->strDocumento,
                $fechaVigente,
                $this->strUsuario,
                "PERMISO_MODIFICA_DOC",
                $vigencia,
                "usuarios del sistema"
            ];
            $this->insert($sql,$data);
        }

        public function selectPermisos($intConsecutivo=0,$intPerfil=0){

            $this->intConsecutivo = $intConsecutivo;
            $this->intPerfil = $intPerfil;
            $sql = "SELECT id_modulo as id,nombre,img,descripcion, libre as ruta_temp FROM modulos WHERE estado = 1 ORDER BY orden";
            $arrModulos = $this->select_all($sql);
            foreach ($arrModulos as &$modulo) {
                $modulo['etiqueta'] = str_replace(" ","",$modulo['nombre']);
                $sql = "SELECT r,w,u,d FROM modulo_rol WHERE id_modulo = $modulo[id] AND id_rol = '$this->intPerfil' AND usuario_id = '$this->intConsecutivo'";
                $request = $this->select($sql);

                if(empty($request)){
                    $sql = "SELECT r,w,u,d FROM modulo_rol WHERE id_modulo = $modulo[id] AND id_rol = $this->intPerfil";
                    $request = $this->select($sql);
                }

                if(!empty($request)){
                    $modulo["r"] = boolval($request["r"]);
                    $modulo["w"] = boolval($request["w"]);
                    $modulo["u"] = boolval($request["u"]);
                    $modulo["d"] = boolval($request["d"]);
                }
                
                $sql = "SELECT id_nivel as id,id_modulo,nombre,orden FROM niveles WHERE id_modulo = $modulo[id] AND (estado = 1 OR estado = 'S') ORDER BY orden";
                $arrNiveles = $this->select_all($sql);

                foreach ($arrNiveles as &$nivel) {
                    $sql = "SELECT r,w,u,d FROM modulos_niveles_permisos WHERE nivel_id = $nivel[id] AND rol_id = $this->intPerfil AND usuario_id = '$this->intConsecutivo'";
                    $request = $this->select($sql);
                    if(empty($request)){
                        $sql = "SELECT r,w,u,d FROM modulos_niveles_permisos WHERE nivel_id = $nivel[id] AND rol_id = $this->intPerfil";
                        $request = $this->select($sql);
                    }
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
                    $sql = "SELECT id_opcion as id, nom_opcion as nombre 
                    FROM opciones 
                    WHERE menu_principal = $nivel[id] AND modulo = $modulo[id]  AND estado = 1 AND tipo = 2 ORDER BY orden";
                    $arrSecciones = $this->select_all($sql);

                    foreach ($arrSecciones as &$seccion) {
                        $seccion['etiqueta'] = str_replace(" ","",$seccion['nombre']);

                        $sql = "SELECT r,w,u,d FROM modulos_secciones_permisos 
                        WHERE seccion_id = $seccion[id] AND rol_id = '$this->intPerfil' AND usuario_id = '$this->intConsecutivo'";
                        $request = $this->select($sql);

                        if(empty($request)){
                            $sql = "SELECT r,w,u,d FROM modulos_secciones_permisos 
                            WHERE seccion_id = $seccion[id] AND rol_id = '$this->intPerfil'";
                            $request = $this->select($sql);
                        }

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
                        
                        $sql = "SELECT *,nom_opcion as nombre,ruta_opcion as ruta, id_opcion as id 
                        FROM opciones 
                        WHERE orden_sub_menu = $seccion[id] AND estado = 1 AND tipo = 1 AND modulo = $modulo[id] ORDER BY orden";
                        $arrOpciones = $this->select_all($sql);
                        foreach ($arrOpciones as &$opcion) {
                            $opcion['etiqueta'] = str_replace(" ","",$opcion['nombre']);

                            $sql = "SELECT r,w,u,d FROM rol_priv WHERE id_opcion = $opcion[id] AND id_rol = $this->intPerfil AND usuario_id = '$this->intConsecutivo'";
                            $request = $this->select($sql);

                            if(empty($request)){
                                $sql = "SELECT r,w,u,d FROM rol_priv WHERE id_opcion = $opcion[id] AND id_rol = $this->intPerfil";
                                $request = $this->select($sql);
                            }
                            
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
                        $seccion["r"]=array_any($arrOpciones,function($e){return $e['r'];});
                        $seccion["w"]=array_any($arrOpciones,function($e){return $e['w'];});
                        $seccion["u"]=array_any($arrOpciones,function($e){return $e['u'];});
                        $seccion["d"]=array_any($arrOpciones,function($e){return $e['d'];});
                    }

                    $sql = "SELECT *,nom_opcion as nombre,ruta_opcion as ruta, id_opcion as id 
                    FROM opciones 
                    WHERE niv_opcion = $nivel[id] AND modulo = $modulo[id] AND estado = 1 
                    AND orden_sub_menu = 0 AND tipo = 1 
                    ORDER BY orden";
                    $arrOpciones = $this->select_all($sql);

                    foreach ($arrOpciones as &$opcion) {
                        $opcion['etiqueta'] = str_replace(" ","",$opcion['nombre']);
                        $sql = "SELECT r,w,u,d FROM rol_priv WHERE id_opcion = $opcion[id] AND id_rol = $this->intPerfil AND usuario_id = '$this->intConsecutivo'";
                        $request = $this->select($sql);
                        
                        if(empty($request)){
                            $sql = "SELECT r,w,u,d FROM rol_priv WHERE id_opcion = $opcion[id] AND id_rol = $this->intPerfil";
                            $request = $this->select($sql);
                        }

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
                    $nivel['secciones']["r"]=array_any($arrSecciones,function($e){return $e['r'];});
                    $nivel['secciones']["w"]=array_any($arrSecciones,function($e){return $e['w'];});
                    $nivel['secciones']["u"]=array_any($arrSecciones,function($e){return $e['u'];});
                    $nivel['secciones']["d"]=array_any($arrSecciones,function($e){return $e['d'];});
    
                    $nivel['opciones']['data'] = $arrOpciones;
                    $nivel['opciones']["r"]=array_any($arrOpciones,function($e){return $e['r'];});
                    $nivel['opciones']["w"]=array_any($arrOpciones,function($e){return $e['w'];});
                    $nivel['opciones']["u"]=array_any($arrOpciones,function($e){return $e['u'];});
                    $nivel['opciones']["d"]=array_any($arrOpciones,function($e){return $e['d'];});
    
                    if(!empty($arrSecciones)){
                        $nivel["r"]=array_any($arrSecciones,function($e){return $e['r'];});
                        $nivel["w"]=array_any($arrSecciones,function($e){return $e['w'];});
                        $nivel["u"]=array_any($arrSecciones,function($e){return $e['u'];});
                        $nivel["d"]=array_any($arrSecciones,function($e){return $e['d'];});
                    }else{
                        $nivel["r"]=array_any($arrOpciones,function($e){return $e['r'];});
                        $nivel["w"]=array_any($arrOpciones,function($e){return $e['w'];});
                        $nivel["u"]=array_any($arrOpciones,function($e){return $e['u'];});
                        $nivel["d"]=array_any($arrOpciones,function($e){return $e['d'];});
                    }
                }

                $modulo['niveles']['data'] = $arrNiveles;
                $modulo['niveles']["r"]=array_any($arrNiveles,function($e){return $e['r'];});
                $modulo['niveles']["w"]=array_any($arrNiveles,function($e){return $e['w'];});
                $modulo['niveles']["u"]=array_any($arrNiveles,function($e){return $e['u'];});
                $modulo['niveles']["d"]=array_any($arrNiveles,function($e){return $e['d'];});

                $modulo["r"] = $modulo['niveles']["r"];
                $modulo["w"] = $modulo['niveles']["w"];
                $modulo["u"] = $modulo['niveles']["u"];
                $modulo["d"] = $modulo['niveles']["d"];
            }
            return $arrModulos;
        }

        public function selectPerfiles(){
            $sql = "SELECT id_rol as id,nom_rol as nombre, est_rol as estado 
            FROM roles WHERE est_rol = 1 ORDER BY id_rol DESC";
            $request = $this->select_all($sql);
            return $request;
        }

        public function updateDatosPerfil($intConsecutivo,$strNombre,$strUsuario,$strDocumento,$strCorreo,$strImagen,$strContrasena){
            $this->intConsecutivo = $intConsecutivo;
            $this->strNombre = $strNombre;
            $this->strUsuario = $strUsuario;
            $this->strDocumento = $strDocumento;
            $this->strCorreo = $strCorreo;
            $this->strImagen = $strImagen;
            $this->strContrasena = $strContrasena;

            $sql = "SELECT * FROM usuarios WHERE (cc_usu = '$this->strNombre' OR correo = '$this->strCorreo') AND id_usu != $this->intConsecutivo";
            $request = $this->select($sql); 
            if(empty($request)){
                $arrData = [
                    $this->strNombre,
                    $this->strUsuario,
                    $this->strDocumento,
                    $this->strCorreo,
                    $this->strImagen,
                ];

                if($this->strContrasena ==""){
                    $sql = "UPDATE usuarios SET nom_usu=?,usu_usu=?,cc_usu=?,correo=?,foto_usu=?
                    WHERE id_usu = $this->intConsecutivo";
                }else{
                    $sql = "UPDATE usuarios SET nom_usu=?,usu_usu=?,cc_usu=?,correo=?,foto_usu=?,pass_usu=?
                    WHERE id_usu = $this->intConsecutivo";
                    array_push($arrData,$this->strContrasena);
                }
                $request = $this->update($sql,$arrData);
            }else{
                $request = "existe";
            }
            $this->updateSessionPerfil($this->intConsecutivo);
            return $request;
        }
        
        private function updateSessionPerfil($id){
            $this->intConsecutivo = $id;
            $sql = "SELECT us.nom_usu as nombre,
            us.est_usu as estado,
            us.id_usu as id,
            us.id_rol,
            us.cc_usu as documento,
            us.usu_usu as usuario,
            us.foto_usu as foto,
            ro.nom_rol as rol
            FROM usuarios us
            INNER JOIN roles ro ON us.id_rol = ro.id_rol
            WHERE us.id_usu  = $this->intConsecutivo";
            $arrUsuario = $this->select($sql);
            $arrUsuario['foto'] = $arrUsuario['foto'] != "" ? $arrUsuario['foto'] : "usuario_defecto.png";
            $_SESSION['info'] = $arrUsuario;
        }

    }
?>