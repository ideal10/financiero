<?php
    class InveTipoMovimientoModel extends Mysql {
        function __construct(){
            parent::__construct();
        }

        public function selectAllTipoComprobantes($categoria) {
            $sql = "SELECT codigo, nombre FROM tipo_comprobante WHERE id_cat = '$categoria' AND codigo < 2000 AND estado = 'S' ORDER BY codigo";
            $row = $this->select_all($sql);
            return $row;
        }

        public function selectAllTipoComprobantesRev($categoria) {
            $sql = "SELECT codigo, nombre FROM tipo_comprobante WHERE id_cat = '$categoria' AND codigo > 2000 AND estado = 'S' ORDER BY codigo";
            $row = $this->select_all($sql);
            return $row;
        }

        public function selectCodigoTipoMovimiento($tipoMovimiento) {
            $sql = "SELECT COALESCE(MAX(codigo), 0) + 1 AS codigo FROM alm_tipo_movimiento WHERE tipo_mov LIKE '$tipoMovimiento%'";
            $codigo = $this->select($sql)["codigo"];

            if ($codigo == 1) {
                if ($tipoMovimiento == 1) {
                    $codigo = $codigo + 100;
                } else {
                    $codigo = $codigo + 200;
                }
            } 

            $codigoRev = $codigo + 200;

            return array("codigo"=>$codigo,"codigo_rev"=>$codigoRev);
        }

        public function insertTipoMovimiento($params) {
            $sql = "INSERT INTO alm_tipo_movimiento (tipo_mov, codigo, nombre, tipo_comp) VALUES (?, ?, ?, ?)";
            $arrData = [$params["tipo_mov"], $params["codigo"], $params["nombre"], $params["tipo_comp"]];
            $request = $this->insert($sql, $arrData);
            return $request;
        }

        public function selectTipoMovimientoView($id) {
            $sql = "SELECT id, tipo_mov, codigo, nombre, tipo_comp FROM alm_tipo_movimiento WHERE id = $id";
            $row = $this->select($sql);
            return $row;
        }

        public function selectTipoMovimientoRev($codigo) {
            $sql = "SELECT id, tipo_mov, codigo, nombre, tipo_comp FROM alm_tipo_movimiento WHERE codigo = $codigo";
            $row = $this->select($sql);
            return $row;
        }

        public function updateTipoMovimiento($params) {
            $sql = "UPDATE alm_tipo_movimiento SET nombre = ?, tipo_comp = ? WHERE codigo = $params[codigo]";
            $arrData = [$params["nombre"], $params["tipo_comp"]];
            $request = $this->update($sql, $arrData);
            return $request;
        }

        public function selectAllTipoMovimientos() {
            $sql = "SELECT movimiento.id, movimiento.tipo_mov, movimiento.codigo, movimiento.nombre, movimiento.tipo_comp, comprobante.nombre AS nombre_comprobante
            FROM alm_tipo_movimiento AS movimiento
            INNER JOIN tipo_comprobante AS comprobante ON movimiento.tipo_comp = comprobante.codigo
            WHERE movimiento.tipo_mov = 1 OR movimiento.tipo_mov = 2
            ORDER BY movimiento.codigo";
            $row = $this->select_all($sql);

            foreach ($row as $key => $value) {
                switch ($value["tipo_mov"]) {
                    case '1':
                        $row[$key]["nombre_movimiento"] = "Entrada";
                        break;

                    case '2':
                        $row[$key]["nombre_movimiento"] = "Salida";
                        break;

                    case '3':
                        $row[$key]["nombre_movimiento"] = "Rev. entrada";
                        break;

                    case '4':
                        $row[$key]["nombre_movimiento"] = "Rev. salida";
                        break;
        
                    default:
                        $row[$key]["nombre_movimiento"] = "No aplica";
                        break;
                }
            }

            return $row;
        }
    }
?>
