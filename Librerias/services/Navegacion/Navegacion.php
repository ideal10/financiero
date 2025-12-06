<?php
    require_once BASE_URL.'/Librerias/core/Helpers.php';
    require_once BASE_URL."/Librerias/core/Mysql.php";
    require_once BASE_URL.'/Librerias/services/Navegacion/Utiles/Variables.php';

    class Navegacion{

        public function __construct($con){
            $this->con = $con;
        }
        public function update(){
            $excepciones = ["id","menu"];
            foreach (MODULOS as $modulo) {
                $arrKeys = array_keys($modulo);
                $arrColumnas = [];
                $arrValores = [];

                foreach ($arrKeys as $key) {
                    if(isset($modulo[$key]) && !in_array($key,$excepciones)){
                        array_push($arrColumnas,$key);
                        array_push($arrValores,$modulo[$key]);
                    }
                }

                $strColumnas = implode("=?,",$arrColumnas)."=?";
                $sql = "SELECT * FROM modulos WHERE id_modulo = {$modulo['id']} OR nombre = '{$modulo['nombre']}'";
                $request = $this->con->select($sql);
                
                if(!empty($request)){
                    $sql = "UPDATE modulos SET $strColumnas WHERE id_modulo = {$modulo['id']}";
                    $this->con->update($sql,$arrValores);
                }

                if(isset($modulo['menu'])){
                    $this->updateMenu($modulo);
                }
            }
        }

        private function updateMenu(array $data){
            $arrMenu = $data['menu'];
            $arrModulo = $data;
            $excepciones = ["id","secciones","opciones"];
            foreach ($arrMenu as $menu) {
                $arrKeys = array_keys($menu);
                $arrColumnas = [];
                $arrValores = [];

                foreach ($arrKeys as $key) {
                    if(isset($menu[$key]) && !in_array($key,$excepciones)){
                        array_push($arrColumnas,$key);
                        array_push($arrValores,$menu[$key]);
                    }
                }

                array_push($arrValores,$arrModulo['id']);
                $sql = "SELECT * FROM niveles 
                WHERE nombre = '{$menu['nombre']}' AND id_modulo = {$arrModulo['id']}";
                $request = $this->con->select($sql);
                $id = $request['id_nivel'];
                
                if(!empty($request)){
                    $strColumnas = implode("=?,",$arrColumnas)."=?";
                    $sql = "UPDATE niveles SET $strColumnas,id_modulo =? WHERE nombre = '{$menu['nombre']}' AND id_modulo = {$arrModulo['id']}";
                    $this->con->update($sql,$arrValores);
                }else{
                    $strColumnas = implode(",",$arrColumnas).",id_modulo";
                    $strValores = implode(",",array_fill(0,count($arrColumnas),"?")).",?";
                    $sql = "INSERT INTO niveles ($strColumnas) VALUES($strValores)";
                    $id = $this->con->insert($sql,$arrValores);
                    $this->con->update("UPDATE niveles SET id_nivel = ? WHERE id = $id",[$id]);
                }

                $menu['id'] = $id;
                if(isset($menu['secciones'])){
                    $this->updateSeccion($arrModulo['id'],$menu);
                }

                if(isset($menu['opciones'])){
                    $idMenu = $menu['id'];
                    $menu['id'] = 0;
                    $this->updateOpcion($arrModulo['id'],$idMenu,$menu);
                }
            }
        }

        private function updateSeccion($intIdModulo,array $data){
            $arrSeccion = $data['secciones'];
            $arrMenu = $data;

            foreach ($arrSeccion as $seccion) {
                $sql = "SELECT * FROM opciones 
                WHERE nom_opcion = '{$seccion['nombre']}' AND modulo = {$intIdModulo} AND menu_principal = {$arrMenu['id']} AND tipo = 2";
                $request = $this->con->select($sql);
                $id = $request['id_opcion'];

                if(!empty($request)){
                    $sql = "UPDATE opciones SET nom_opcion =?,orden=?,estado=?,modulo=?,menu_principal=?,tipo=? 
                    WHERE menu_principal = {$arrMenu['id']} AND nom_opcion = '{$seccion['nombre']}' AND modulo = $intIdModulo AND tipo = 2";
                    $this->con->update($sql,[
                        $seccion['nombre'],
                        $seccion['orden'],
                        $seccion['estado'],
                        $intIdModulo,
                        $arrMenu['id'],
                        2
                    ]);
                }else{
                    $sql = "INSERT INTO opciones(nom_opcion,orden,estado,modulo,menu_principal,tipo) VALUES(?,?,?,?,?,?)";
                    $id = $this->con->insert($sql,[
                        $seccion['nombre'],
                        $seccion['orden'],
                        $seccion['estado'],
                        $intIdModulo,
                        $arrMenu['id'],
                        2
                    ]);
                }

                $seccion['id'] = $id;
                if(isset($seccion['opciones'])){
                    $this->updateOpcion($intIdModulo,$arrMenu['id'],$seccion);
                }
            }
        }

        private function updateOpcion($intIdModulo,$intIdMenu,array $data){
            $intIdModulo = $intIdModulo;
            $arrOpcion = $data['opciones'];
            $arrSeccion = $data;

            foreach ($arrOpcion as $opcion) {
                $sql = "SELECT * FROM opciones 
                WHERE nom_opcion = '{$opcion['nombre']}' AND modulo = {$intIdModulo} AND tipo = 1";
                $request = $this->con->select($sql);
                if(!empty($request)){
                    $sql = "UPDATE opciones SET nom_opcion =?,orden=?,estado=?,modulo=?,menu_principal=?,orden_sub_menu=?,ruta_opcion=?,comando=?,tipo=?,niv_opcion=?
                    WHERE  modulo = $intIdModulo AND nom_opcion = '{$opcion['nombre']}' AND tipo = 1";
                    $this->con->update($sql,[
                        $opcion['nombre'],
                        $opcion['orden'],
                        $opcion['estado'],
                        $intIdModulo,
                        $intIdMenu,
                        $arrSeccion['id'],
                        $opcion['ruta'],
                        $opcion['comando'],
                        1,
                        $intIdMenu,
                    ]);
                }else{
                    $sql = "INSERT INTO opciones(nom_opcion,orden,estado,modulo,menu_principal,orden_sub_menu,ruta_opcion,comando,tipo,niv_opcion) VALUES(?,?,?,?,?,?,?,?,?,?)";
                    $this->con->insert($sql,[
                        $opcion['nombre'],
                        $opcion['orden'],
                        $opcion['estado'],
                        $intIdModulo,
                        $intIdMenu,
                        $arrSeccion['id'],
                        $opcion['ruta'],
                        $opcion['comando'],
                        1,
                        $intIdMenu,
                    ]);
                }
            }
        }
    }
?>