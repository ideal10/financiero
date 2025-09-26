<?php
    class ArticuloModel extends Mysql {
        function __construct(){
            parent::__construct();
        }

        public function selectAllGrupo() {
            $sql = "SELECT id, codigo, nombre FROM alm_grupo ORDER BY codigo";
            $row = $this->select_all($sql);
            return $row;
        }

        public function selectAllUnidad() {
            $sql = "SELECT id, nombre FROM alm_unidad ORDER BY id";  
            $row = $this->select_all($sql);
            return $row;
        }

        public function selectCodArticulo($grupo) {
            $sql = "SELECT COALESCE(MAX(cod_art), 0) + 1 AS codigo FROM alm_articulo WHERE grupo = $grupo";
            $row = $this->select($sql);

            if ($row["codigo"] == 1) {
                $consecutivo = $row["codigo"];
                $consecutivo = str_pad($consecutivo, 5, "0", STR_PAD_LEFT);
                $codArticulo = $grupo . $consecutivo;
            } else {
                $codArticulo = $row["codigo"];
            }
            return $codArticulo;
        }

        public function selectAllCpc($txtSearch, $limitePagina, $paginaActual) {
            $limit = $search = $inicio = "";

            $inicio = ($paginaActual - 1) * $limitePagina;

            if ($limitePagina != "") {
                $limit = "LIMIT $inicio, $limitePagina";
            }

            if ($txtSearch != "") {
                $search = "AND grupo LIKE '$txtSearch%' OR titulo LIKE '%$txtSearch%'";
            }

            $sql = "SELECT grupo, titulo FROM ccpetbienestransportables WHERE LENGTH(grupo) >= 5 $search ORDER BY id ASC $limit";
            $row = $this->select_all($sql);

            $sqlTotal = "SELECT COUNT(*) AS total FROM ccpetbienestransportables WHERE LENGTH(grupo) >= 5 $search";
            $totalRegistros = $this->select($sqlTotal)["total"];
            $totalPages = intval($totalRegistros > 0 ? ceil($totalRegistros/$limitePagina) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            return array("data"=>$row,"total"=>$totalPages);
        }

        public function insertArticulo($params) {
            $sql = "INSERT INTO alm_articulo (grupo, cod_art, nombre, unidad_id, cpc) VALUES (?, ?, ?, ?, ?)";
            $arrData = [$params["grupo"], $params["cod_art"], $params["nombre"], $params["unidad_id"], $params["cpc"]];
            $request = $this->insert($sql, $arrData);
            return $request;
        }

        public function selectArticuloView($id) {
            $sql = "SELECT id, grupo, cod_art, nombre, unidad_id, cpc FROM alm_articulo WHERE id = $id";
            $row = $this->select($sql);

            $sql_cpc = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = '$row[cpc]'";
            $row_cpc = $this->select($sql_cpc);

            $row["cpc_nombre"] = $row_cpc["titulo"];

            return $row;
        }

        public function updateArticulo($params) {
            $sql = "UPDATE alm_articulo SET nombre = ?, unidad_id = ?, cpc = ? WHERE id = $params[id]";
            $arrData = [$params["nombre"], $params["unidad_id"], $params["cpc"]];
            $request = $this->update($sql, $arrData);
            return $request;
        }

        public function selectAllArticulos($data) {
            $limit = $searchCodigo = $searchNombre = $searchGrupo = $inicio = "";

            $inicio = ($data["paginaActual"] - 1) * $data["limitePagina"];

            if ($data["limitePagina"] != "") {
                $limit = "LIMIT $inicio, $data[limitePagina]";
            }

            if ($data["searchCodigo"] != "") {
                $searchCodigo = "AND articulo.cod_art LIKE '$data[searchCodigo]'";
            }

            if ($data["searchNombre"] != "") {
                $searchNombre = "AND articulo.nombre LIKE '$data[searchNombre]%'";
            }

            if ($data["searchGrupo"] != "") {
                $searchGrupo = "AND articulo.grupo LIKE '$data[searchGrupo]'";
            }

            $sql = "SELECT articulo.id, articulo.cod_art, articulo.nombre, grupo.nombre AS nombre_grupo, unidad.nombre AS nombre_unidad
            FROM alm_articulo AS articulo
            JOIN ccpetbienestransportables AS cpc ON cpc.grupo = articulo.cpc
            JOIN alm_grupo AS grupo ON grupo.codigo = articulo.grupo
            JOIN alm_unidad AS unidad ON unidad.id = articulo.unidad_id
            WHERE articulo.id > 0 $searchCodigo $searchNombre $searchGrupo
            ORDER BY articulo.id $limit";
            $row = $this->select_all($sql);

            $sql_total = "SELECT COUNT(*) AS total_row
            FROM alm_articulo AS articulo
            JOIN ccpetbienestransportables AS cpc ON cpc.grupo = articulo.cpc
            JOIN alm_grupo AS grupo ON grupo.codigo = articulo.grupo
            JOIN alm_unidad AS unidad ON unidad.id = articulo.unidad_id
            WHERE articulo.id > 0 $searchCodigo $searchNombre $searchGrupo";
            $totalRegistros = $this->select($sql_total)["total_row"];
            $totalPaginas = intval($totalRegistros > 0 ? ceil($totalRegistros/$data["limitePagina"]) : 0);
            $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;

            return array("data"=>$row,"total"=>$totalPaginas);
        }
    }
?>