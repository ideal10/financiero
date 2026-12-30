<?php
    require_once BASE_URL.'/Librerias/core/Helpers.php';
    require_once BASE_URL."/Librerias/core/Mysql.php";
    require_once BASE_URL.'/Librerias/services/Navegacion/Utiles/Variables.php';

    /**
     * Sincroniza modulos, menus (niveles), secciones y opciones con lo definido en Variables.php.
     *
     * Cada elemento se identifica UNICAMENTE por su "llave" (columna `llave`), por lo que cambiar
     * nombre, orden, ruta, etc. actualiza el registro existente en lugar de crear uno nuevo.
     *
     * Vinculacion inicial: si un registro aun no tiene llave en la base de datos (llave vacia),
     * se busca una sola vez por el criterio anterior (id/nombre) y se le asigna la llave.
     * A partir de ese momento solo se identifica por la llave.
     */
    class Navegacion{
        private $llavesProcesadas = [];

        public function __construct(private $con)
        {
        }

        public function update(){
            $excepciones = ["id","menu"];
            foreach (MODULOS as $modulo) {
                if(!$this->validarLlave($modulo,"modulo")){
                    continue;
                }
                $arrColumnas = [];
                $arrValores = [];

                foreach (array_keys($modulo) as $key) {
                    if(isset($modulo[$key]) && !in_array($key,$excepciones)){
                        array_push($arrColumnas,$key);
                        array_push($arrValores,$modulo[$key]);
                    }
                }

                $request = $this->con->select("SELECT id_modulo FROM modulos WHERE llave = ?",[$modulo['llave']]);
                if(empty($request)){
                    //Vinculación inicial de registros que aún no tienen llave
                    $request = $this->con->select(
                        "SELECT id_modulo FROM modulos WHERE id_modulo = ? AND (llave = '' OR llave IS NULL)",
                        [$modulo['id']]
                    );
                }

                if(!empty($request)){
                    $intIdModulo = $request['id_modulo'];
                    $strColumnas = implode("=?,",$arrColumnas)."=?";
                    array_push($arrValores,$intIdModulo);
                    $this->con->update("UPDATE modulos SET $strColumnas WHERE id_modulo = ?",$arrValores);
                    $modulo['id'] = $intIdModulo;
                }

                if(isset($modulo['menu'])){
                    $this->updateMenu($modulo);
                }
            }
            (new \Modules\Almacen\Inventario\Corte(\App\Database::connection()))->ajustarMenu();
        }

        private function updateMenu(array $data){
            $arrMenu = $data['menu'];
            $arrModulo = $data;
            $excepciones = ["id","secciones","opciones"];
            foreach ($arrMenu as $menu) {
                if(!$this->validarLlave($menu,"menu")){
                    continue;
                }
                $arrColumnas = [];
                $arrValores = [];

                foreach (array_keys($menu) as $key) {
                    if(isset($menu[$key]) && !in_array($key,$excepciones)){
                        array_push($arrColumnas,$key);
                        array_push($arrValores,$menu[$key]);
                    }
                }
                array_push($arrValores,$arrModulo['id']);

                $request = $this->con->select("SELECT id,id_nivel FROM niveles WHERE llave = ?",[$menu['llave']]);
                if(empty($request)){
                    //Vinculación inicial de registros que aún no tienen llave
                    $request = $this->con->select(
                        "SELECT id,id_nivel FROM niveles WHERE nombre = ? AND id_modulo = ? AND (llave = '' OR llave IS NULL)",
                        [$menu['nombre'],$arrModulo['id']]
                    );
                }

                if(!empty($request)){
                    $id = $request['id_nivel'];
                    $strColumnas = implode("=?,",$arrColumnas)."=?";
                    array_push($arrValores,$request['id']);
                    $sql = "UPDATE niveles SET $strColumnas,id_modulo =? WHERE id = ?";
                    $this->con->update($sql,$arrValores);
                }else{
                    $strColumnas = implode(",",$arrColumnas).",id_modulo";
                    $strValores = implode(",",array_fill(0,count($arrColumnas),"?")).",?";
                    $sql = "INSERT INTO niveles ($strColumnas) VALUES($strValores)";
                    $id = $this->con->insert($sql,$arrValores);
                    $this->con->update("UPDATE niveles SET id_nivel = ? WHERE id = ?",[$id,$id]);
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
                if(!$this->validarLlave($seccion,"seccion")){
                    continue;
                }
                $request = $this->con->select(
                    "SELECT id_opcion FROM opciones WHERE llave = ? AND tipo = 2",
                    [$seccion['llave']]
                );
                if(empty($request)){
                    //Vinculación inicial de registros que aún no tienen llave
                    $request = $this->con->select(
                        "SELECT id_opcion FROM opciones
                        WHERE nom_opcion = ? AND modulo = ? AND menu_principal = ? AND tipo = 2 AND (llave = '' OR llave IS NULL)",
                        [$seccion['nombre'],$intIdModulo,$arrMenu['id']]
                    );
                }

                $arrValores = [
                    $seccion['llave'],
                    $seccion['nombre'],
                    $seccion['orden'],
                    $seccion['estado'],
                    $intIdModulo,
                    $arrMenu['id'],
                    2
                ];
                if(!empty($request)){
                    $id = $request['id_opcion'];
                    array_push($arrValores,$id);
                    $sql = "UPDATE opciones SET llave=?,nom_opcion =?,orden=?,estado=?,modulo=?,menu_principal=?,tipo=?
                    WHERE id_opcion = ?";
                    $this->con->update($sql,$arrValores);
                }else{
                    $sql = "INSERT INTO opciones(llave,nom_opcion,orden,estado,modulo,menu_principal,tipo) VALUES(?,?,?,?,?,?,?)";
                    $id = $this->con->insert($sql,$arrValores);
                }

                $seccion['id'] = $id;
                if(isset($seccion['opciones'])){
                    $this->updateOpcion($intIdModulo,$arrMenu['id'],$seccion);
                }
            }
        }

        private function updateOpcion($intIdModulo,$intIdMenu,array $data){
            $arrOpcion = $data['opciones'];
            $arrSeccion = $data;

            foreach ($arrOpcion as $opcion) {
                if(!$this->validarLlave($opcion,"opcion")){
                    continue;
                }
                $request = $this->con->select(
                    "SELECT id_opcion FROM opciones WHERE llave = ? AND tipo = 1",
                    [$opcion['llave']]
                );
                if(empty($request)){
                    //Vinculación inicial de registros que aún no tienen llave
                    $request = $this->con->select(
                        "SELECT id_opcion FROM opciones
                        WHERE nom_opcion = ? AND modulo = ? AND tipo = 1 AND (llave = '' OR llave IS NULL)",
                        [$opcion['nombre'],$intIdModulo]
                    );
                }

                $arrValores = [
                    $opcion['llave'],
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
                ];
                if(!empty($request)){
                    array_push($arrValores,$request['id_opcion']);
                    $sql = "UPDATE opciones SET llave=?,nom_opcion =?,orden=?,estado=?,modulo=?,menu_principal=?,orden_sub_menu=?,ruta_opcion=?,comando=?,tipo=?,niv_opcion=?
                    WHERE id_opcion = ?";
                    $this->con->update($sql,$arrValores);
                }else{
                    $sql = "INSERT INTO opciones(llave,nom_opcion,orden,estado,modulo,menu_principal,orden_sub_menu,ruta_opcion,comando,tipo,niv_opcion) VALUES(?,?,?,?,?,?,?,?,?,?,?)";
                    $this->con->insert($sql,$arrValores);
                }
            }
        }

        /**
         * Valida que el elemento tenga llave y que no esté repetida en Variables.php.
         * Los elementos inválidos se omiten para no crear ni sobrescribir registros por error.
         */
        private function validarLlave(array $item,string $tipo) : bool{
            $nombre = $item['nombre'] ?? '';
            if(empty($item['llave'])){
                error_log("Navegacion: $tipo '$nombre' no tiene llave asignada en Variables.php, se omite.");
                return false;
            }
            if(isset($this->llavesProcesadas[$item['llave']])){
                error_log("Navegacion: la llave '{$item['llave']}' ($tipo '$nombre') está repetida en Variables.php, se omite.");
                return false;
            }
            $this->llavesProcesadas[$item['llave']] = true;
            return true;
        }
    }
?>