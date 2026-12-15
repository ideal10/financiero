<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class paaModel extends Mysql {
        /* Read data */
        public function get_modalidades() {
            $sql = "SELECT codigo, nombre FROM plan_modalidad_seleccion ORDER BY CONVERT(codigo, SIGNED INTEGER)";
            $data = $this->select_all($sql);
            return $data;
        }

        public function get_fuentes() {
            $sql = "SELECT codigo, nombre FROM plan_fuentes_paa ORDER BY CONVERT(codigo, SIGNED INTEGER)";
            $data = $this->select_all($sql);
            return $data;
        }

        public function get_producto($codigo) {
            $sql = "SELECT nombre FROM productospaa WHERE estado = 'S' AND codigo = $codigo";
            $data = $this->select($sql);
            return $data["nombre"];
        }

        public function existe_producto($codigo) {
            $sql = "SELECT COUNT(*) as total_row FROM productospaa WHERE tipo >= 4 AND estado = 'S' AND codigo = $codigo";
            $data = $this->select($sql);
            return $data["total_row"];
        }

        private function search_consec_paa($vigencia) {
            $sql = "SELECT MAX(CONVERT(codplan, SIGNED INTEGER)) AS cod FROM contraplancompras WHERE vigencia = '$vigencia'";
            $resp = $this->select($sql);
            $consecutivo = $resp["cod"] == "" ? 1 : $resp["cod"] + 1;
            return $consecutivo;
        }

        public function getPaginacionCodigosUnspsc($campoBusqueda, $paginaActual, $limitePagina) {
            $limit = $search = $inicio = "";

            $inicio = ($paginaActual - 1) * $limitePagina;

            if ($limitePagina != "") {
                $limit = "LIMIT $inicio, $limitePagina";
            }

            if ($campoBusqueda != "") {
                $search = "AND codigo LIKE '$campoBusqueda%' OR nombre LIKE '%$campoBusqueda%'";
            }

            $sql = "
                SELECT 
                    tipo, 
                    codigo, 
                    nombre, 
                    padre 
                FROM 
                    productospaa 
                WHERE 
                    tipo = 5
                    AND estado = 'S'
                    $search
                ORDER BY 
                    codigo ASC
                $limit
            ";
            $row = $this->select_all($sql);

            $sqlTotal = "
                SELECT 
                    COUNT(*) AS total
                FROM 
                    productospaa 
                WHERE 
                    tipo = 5
                    AND estado = 'S'
                    $search
            ";
            $totalRegistros = $this->select($sqlTotal)['total'];
            $totalPaginas = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros/$limitePagina) : 0);
            $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;

            $startPage = max(1, $paginaActual - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPaginas) {
                $startPage = max(1, $totalPaginas - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPaginas+1);

            return [
                "data" => $row,
                "start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPaginas
            ];
        }

        public function get_ids() {
            $sql = "SELECT id FROM contraplancompras ORDER BY id ASC";
            $data = $this->select_all($sql);
            return $data;
        }

        public function get_data_edit($id) {
            $productos = [];
            $sql = "SELECT fecharegistro, codelaboradopor, codigosunspsc, descripcion, fechaestinicio, duracionest,dias, modalidad, fuente, valortotalest, valorestvigactual, requierevigfut, estadovigfut, contacto_respon, codplan FROM contraplancompras WHERE id = $id";
            $data = $this->select($sql);
            $arrProductos = explode("-", $data["codigosunspsc"]);
            foreach ($arrProductos as $product) {
                $temp = ["codigo" => $product, "nombre" => $this->get_producto($product)];
                array_push($productos, $temp);
            }
            $arrResponsable = explode("-", $data["contacto_respon"]);
            $dataEdit = [
                "fechaCreacion" => $data["fecharegistro"],
                "fechaInicio" => $data["fechaestinicio"],
                "duracion" => $data["duracionest"],
                "dias" => $data["dias"],
                "modalidad" => $data["modalidad"],
                "fuente" => $data["fuente"],
                "descripcion" => $data["descripcion"],
                "valorEstimado" => $data["valortotalest"],
                "valorVigencia" => $data["valorestvigactual"],
                "vigenciaFuturas" => $data["requierevigfut"],
                "statusVigFuturas" => $data["estadovigfut"],
                "responsableName" => $arrResponsable[0],
                "responsableCargo" => $arrResponsable[1],
                "codigos" => $productos,
                "consecutivo" => $data["codplan"]
            ];
            return $dataEdit;
        }

        /* Create data */
        public function insert_paa(array $data) {
            $cedula = $_SESSION["cedulausu"];
            $vigencia = getVigenciaUsuario($cedula);
            $codplan = $this->search_consec_paa($vigencia);

            $sql = "INSERT INTO contraplancompras (codplan, vigencia, fecharegistro, codelaboradopor, codigosunspsc, descripcion, fechaestinicio, duracionest, modalidad, fuente, valortotalest, valorestvigactual, requierevigfut, estadovigfut, estado, contacto_respon,dias) VALUES (?,?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $data_insert = [
                $codplan, $vigencia, "$data[fechaCreacion]", "$cedula", "$data[codigos]", "$data[descripcion]", "$data[fechaInicio]", $data["duracion"], $data["modalidad"], $data["fuente"], $data["valorEstimado"], $data["valorVigencia"], "$data[vigenciaFuturas]", "$data[statusVigFuturas]", "S", "$data[responsable]","$data[dias]"
            ];

            $resp = $this->insert($sql, $data_insert);
            return $resp;
        }
        /* Update data */
        public function update_paa(array $data, int $id) {
            $sql = "UPDATE contraplancompras SET fecharegistro = ?, codigosunspsc = ?, descripcion = ?, fechaestinicio = ?, duracionest = ?, modalidad = ?, fuente = ?, valortotalest = ?, valorestvigactual = ?, requierevigfut = ?, estadovigfut = ?, contacto_respon = ?, dias=? WHERE id = $id";
            $data_update = [
                "$data[fechaCreacion]", "$data[codigos]", "$data[descripcion]", "$data[fechaInicio]", $data["duracion"], $data["modalidad"], $data["fuente"], $data["valorEstimado"], $data["valorVigencia"], "$data[vigenciaFuturas]", "$data[statusVigFuturas]", "$data[responsable]","$data[dias]"
            ];
            $resp = $this->update($sql, $data_update);
            return $resp;
        }
        /* Delate data */

    }
?>
