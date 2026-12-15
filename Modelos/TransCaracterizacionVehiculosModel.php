<?php
    class TransCaracterizacionVehiculosModel extends Mysql{
        private $intConsecutivo;
        private $strNombre;
        private $strTabla;
        private $intMarca;
        private $intClase;
        private $intTipo;
        private $intLinea;
        private $strBuscar;
        private $intPaginas;
        private $intPaginaNow;
        private $intInicio;

        public function __construct(){
            parent::__construct();
        }
        public function selectTipos(){
            $sql = "SELECT * FROM trans_caracterizacion_tipo ORDER BY nombre ASC";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectClases(){
            $sql = "SELECT * FROM trans_caracterizacion_clase ORDER BY nombre";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectMarcas(){
            $sql = "SELECT * FROM trans_caracterizacion_marca WHERE estado = 'S' ORDER BY nombre";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectLineas(){
            $sql = "SELECT * FROM trans_caracterizacion_linea WHERE estado = 'S' ORDER BY nombre";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectSearch( $strTabla, $intTipoOpcion, $intPaginas, $intPaginaNow, $strBuscar, $intClase, $intMarca,$intTipo,$intLinea){
            $this->strTabla = $strTabla;
            $this->intPaginas = $intPaginas;
            $this->intPaginaNow = $intPaginaNow;
            $this->strBuscar = $strBuscar;
            $this->intMarca = $intMarca;
            $this->intClase = $intClase;
            $this->intTipo = $intTipo;
            $this->strBuscar = $strBuscar;
            $this->intLinea = $intLinea;
            $limit ="";
            $sql="";
            $sqlTotal="";
            $this->intInicio = ($this->intPaginaNow-1)*$this->intPaginas;
            if($this->intPaginas != 0){
                $limit = " LIMIT $this->intInicio,$this->intPaginas";
            }
            if($intTipoOpcion ==11){
                $sql = "SELECT li.*,
                li.nombre as linea,
                ma.nombre as marca,
                cl.nombre as clase,
                ti.nombre as tipo
                FROM $this->strTabla li
                INNER JOIN trans_caracterizacion_marca ma ON li.marca_id = ma.id
                INNER JOIN trans_caracterizacion_clase cl ON cl.id = ma.clase_id
                INNER JOIN trans_caracterizacion_tipo ti ON ti.id = cl.tipo_id
                WHERE cl.id LIKE '$this->intClase%' AND ma.id LIKE '$this->intMarca%' AND ti.id LIKE '$this->intTipo%' AND li.id LIKE '$this->intLinea%'
                AND (cl.nombre LIKE '$this->strBuscar%' OR ti.nombre LIKE '$this->strBuscar%' OR ma.nombre LIKE '$this->strBuscar%' OR li.nombre LIKE '$this->strBuscar%')
                ORDER BY li.id DESC $limit";

                $sqlTotal = "SELECT count(*) as total
                FROM $this->strTabla li
                INNER JOIN trans_caracterizacion_marca ma ON li.marca_id = ma.id
                INNER JOIN trans_caracterizacion_clase cl ON cl.id = ma.clase_id
                INNER JOIN trans_caracterizacion_tipo ti ON ti.id = cl.tipo_id
                WHERE cl.id LIKE '$this->intClase%' AND ma.id LIKE '$this->intMarca%' AND ti.id LIKE '$this->intTipo%' AND li.id LIKE '$this->intLinea%'
                AND (cl.nombre LIKE '$this->strBuscar%' OR ti.nombre LIKE '$this->strBuscar%' OR ma.nombre LIKE '$this->strBuscar%' OR li.nombre LIKE '$this->strBuscar%')";
            }else if($intTipoOpcion ==9){
                $sql = "SELECT ma.*,ma.nombre as marca,
                cl.nombre as clase,
                ti.nombre as tipo
                FROM $this->strTabla ma
                INNER JOIN trans_caracterizacion_clase cl ON cl.id = ma.clase_id
                INNER JOIN trans_caracterizacion_tipo ti ON ti.id = cl.tipo_id
                WHERE cl.id LIKE '$this->intClase%' AND ma.id LIKE '$this->intMarca%' AND ti.id LIKE '$this->intTipo%'
                AND (cl.nombre LIKE '$this->strBuscar%' OR ti.nombre LIKE '$this->strBuscar%' OR ma.nombre LIKE '$this->strBuscar%')
                ORDER BY ma.id DESC $limit";

                $sqlTotal = "SELECT count(*) as total
                FROM $this->strTabla ma
                INNER JOIN trans_caracterizacion_clase cl ON cl.id = ma.clase_id
                INNER JOIN trans_caracterizacion_tipo ti ON ti.id = cl.tipo_id
                WHERE cl.id LIKE '$this->intClase%' AND ma.id LIKE '$this->intMarca%' AND ti.id LIKE '$this->intTipo%'
                AND (cl.nombre LIKE '$this->strBuscar%' OR ti.nombre LIKE '$this->strBuscar%' OR ma.nombre LIKE '$this->strBuscar%')";
            }else{
                $sql = "SELECT * FROM $this->strTabla WHERE nombre LIKE '$this->strBuscar%' ORDER BY id DESC $limit";
                $sqlTotal = "SELECT count(*) as total FROM $this->strTabla ma WHERE nombre LIKE '$this->strBuscar%'";
            }
            $totalRecords = $this->select($sqlTotal)['total'];
            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            $request = $this->select_all($sql);
            $total =count(is_countable($request) ? $request : (array) $request);

            for ($i=0; $i < $total; $i++) {
                $request[$i]['is_status'] = $request[$i]['estado'] =="S"? 1 : 0;
                $request[$i]['estado'] = getEstado($request[$i]['estado']);
            }
            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {$startPage = max(1, $totalPages - CANT_BTNS + 1);}
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = [
                "data"=>$request,
                "start_page"=>$startPage,
                "limit_page"=>$limitPages,
                "total_pages"=>$totalPages,
                "total_records"=>$totalRecords,
                "estados"=>getFiltroEstados($this->strTabla)
            ];
            return $arrResponse;
        }
        public function insertData(string $strNombre,string $strTabla,string $intMarca,string $intClase,string $intTipo){
            $this->strTabla = $strTabla;
            $this->strNombre = $strNombre;
            $this->intMarca = $intMarca;
            $this->intClase = $intClase;
            $this->intTipo = $intTipo;
            $return = "";
            if($this->strTabla == "trans_caracterizacion_linea"){
                $sql = "SELECT * FROM $this->strTabla li
                INNER JOIN trans_caracterizacion_marca ma ON li.marca_id = ma.id
                INNER JOIN trans_caracterizacion_clase cl ON cl.id = ma.clase_id
                WHERE li.nombre = '$this->strNombre' AND ma.clase_id = $this->intClase
                AND cl.tipo_id = $this->intTipo AND li.marca_id = $this->intMarca";
                if(!empty($this->select_all($sql))){
                    $return = "existe";
                }else{
                    $sql="INSERT INTO $this->strTabla (nombre,estado,marca_id) VALUES(?,?,?)";
                    $return = $this->insert($sql,[$this->strNombre,"S",$this->intMarca]);
                }
            }else if($this->strTabla == "trans_caracterizacion_marca"){
                $sql = "SELECT * FROM $this->strTabla ma
                INNER JOIN trans_caracterizacion_clase cl ON cl.id = ma.clase_id
                WHERE ma.nombre = '$this->strNombre' AND ma.clase_id = $this->intClase AND cl.tipo_id = $this->intTipo";
                if(!empty($this->select_all($sql))){
                    $return = "existe";
                }else{
                    $sql="INSERT INTO $this->strTabla (nombre,estado,clase_id) VALUES(?,?,?)";
                    $return = $this->insert($sql,[$this->strNombre,"S",$this->intClase]);
                }
            }else{
                $sql = "SELECT * FROM $this->strTabla WHERE nombre = '$this->strNombre'";
                if(!empty($this->select_all($sql))){
                    $return = "existe";
                }else{
                    $sql="INSERT INTO $this->strTabla (nombre,estado) VALUES(?,?)";
                    $return = $this->insert($sql,[$this->strNombre,"S"]);
                }
            }
            return $return;
        }
        public function updateData(int $intConsecutivo,string $strNombre,string $strTabla,string $intMarca,string $intClase,string $intTipo){
            $this->strNombre = $strNombre;
            $this->intConsecutivo = $intConsecutivo;
            $this->strTabla = $strTabla;
            $this->intMarca = $intMarca;
            $this->intClase = $intClase;
            $this->intTipo = $intTipo;
            $return = "";
            if($this->strTabla == "trans_caracterizacion_linea"){
                $sql = "SELECT * FROM $this->strTabla li
                INNER JOIN trans_caracterizacion_marca ma ON li.marca_id = ma.id
                INNER JOIN trans_caracterizacion_clase cl ON cl.id = ma.clase_id
                WHERE li.nombre = '$this->strNombre' AND ma.clase_id = $this->intClase
                AND cl.tipo_id = $this->intTipo AND li.marca_id = $this->intMarca AND li.id != $this->intConsecutivo";
                if(!empty($this->select_all($sql))){
                    $return = "existe";
                }else{
                    $sql="UPDATE $this->strTabla SET nombre=?,estado=?,marca_id=? WHERE id = $this->intConsecutivo";
                    $return = $this->update($sql,[$this->strNombre,"S",$this->intMarca]);
                }
            }else if($this->strTabla == "trans_caracterizacion_marca"){
                $sql = "SELECT * FROM $this->strTabla ma
                INNER JOIN trans_caracterizacion_clase cl ON cl.id = ma.clase_id
                WHERE ma.nombre = '$this->strNombre' AND ma.clase_id = $this->intClase
                AND cl.tipo_id = $this->intTipo AND ma.id != $this->intConsecutivo";

                if(!empty($this->select_all($sql))){
                    $return = "existe";
                }else{
                    $sql="UPDATE $this->strTabla SET nombre=?,estado=?,clase_id=? WHERE id = $this->intConsecutivo";
                    $return = $this->update($sql,[$this->strNombre,"S",$this->intClase]);
                }
            }else{
                $sql = "SELECT * FROM $this->strTabla WHERE nombre = '$this->strNombre' AND id != $this->intConsecutivo";
                if(!empty($this->select_all($sql))){
                    $return = "existe";
                }else{
                    $sql="UPDATE $this->strTabla SET nombre=?,estado=? WHERE id = $this->intConsecutivo";
                    $return = $this->update($sql,[$this->strNombre,"S"]);
                }
            }
            return $return;
        }
        public function selectEdit($intConsecutivo,$strTabla){
            $this->intConsecutivo = $intConsecutivo;
            $this->strTabla = $strTabla;
            if($this->strTabla == "trans_caracterizacion_marca"){
                $sql = "SELECT ma.*,cl.tipo_id
                FROM $this->strTabla ma
                INNER JOIN trans_caracterizacion_clase cl ON cl.id = ma.clase_id
                WHERE ma.id = $this->intConsecutivo";
            }else if($this->strTabla == "trans_caracterizacion_linea"){
                $sql = "SELECT li.*,cl.tipo_id,ma.clase_id
                FROM $this->strTabla li
                INNER JOIN trans_caracterizacion_marca ma ON li.marca_id = ma.id
                INNER JOIN trans_caracterizacion_clase cl ON cl.id = ma.clase_id
                WHERE li.id = $this->intConsecutivo";
            }else{
                $sql = "SELECT * FROM $this->strTabla WHERE id = $this->intConsecutivo";
            }
            $request = $this->select($sql);
            return $request;
        }
        public function updateStatus(int $intConsecutivo,string $estado,string $strTabla){
            $this->intConsecutivo = $intConsecutivo;
            $this->strTabla = $strTabla;
            $sql = "UPDATE $this->strTabla SET estado = '$estado' WHERE id = $this->intConsecutivo";
            $request = $this->update($sql,[$estado]);
            return $request;
        }
    }
?>
