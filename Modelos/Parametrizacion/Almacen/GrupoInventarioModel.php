<?php

class GrupoInventarioModel extends Mysql
{
    private int $codigo;
    private string $nombre;
    private string $estado;
    private int $conceptoContable;

    public function __construct()
    {
        parent::__construct();
    }

    public function insertGrupoInventario(array $formGrupo)
    {
        $this->codigo = searchConsec("almgrupoinv", "codigo");
        $this->nombre = replaceChar(strClean($formGrupo['nombre']));
        $this->estado = "S";
        $this->conceptoContable = (int) $formGrupo['concepto_contable']['codigo'];

        try {
            $this->beginTransaction();

            $sqlGrupoInventario = "INSERT INTO almgrupoinv (codigo, nombre, estado, concepent) VALUES (?, ?, ?, ?)";
            $requestId = $this->insert($sqlGrupoInventario, [
               $this->codigo,
               $this->nombre,
               $this->estado,
               $this->conceptoContable
            ]);

            $this->commit();
            return ["status" => true, "msg" => "Grupo de inventario creado con exito!", "id" => $this->codigo];
        } catch (Exception $e) {
            $this->rollBack();
            return ["status" => false, "msg" => $e->getMessage(), "errores" => []];
        }
    }

    public function getAllGruposInventario(array $filtrosBusqueda, int $limitePagina, int $paginaActual)
    {
        $limit = $grupo = "";
        $inicio = ($paginaActual - 1) * $limitePagina;

        if ($limitePagina != 0) {
            $limit = "LIMIT $inicio, $limitePagina";
        }   

        $filtroCodigo = $filtrosBusqueda['codigo'] != "" ? " AND grupo.codigo = '$filtrosBusqueda[codigo]'" : "";
        $filtroNombre = $filtrosBusqueda['nombre'] != "" ? " AND grupo.nombre LIKE '%$filtrosBusqueda[nombre]%'" : "";

        $sqlGrupo = "
            SELECT
                grupo.codigo,
                grupo.nombre,
                grupo.concepent AS codigo_concepto,
                cc.nombre AS nombre_concepto,
                grupo.estado
            FROM
                almgrupoinv AS grupo
            INNER JOIN
                conceptoscontables AS cc ON cc.modulo = 5 AND cc.tipo = 'AE' AND cc.codigo = grupo.concepent
            WHERE
                grupo.codigo !=''
                $filtroCodigo
                $filtroNombre
            ORDER BY
                grupo.codigo DESC
            $limit
        ";
        $rowGrupo = $this->select_all($sqlGrupo);

        $sqlTotal = "
            SELECT
                COUNT(*) AS total
            FROM
                almgrupoinv AS grupo
            INNER JOIN
                conceptoscontables AS cc ON cc.modulo = 5 AND cc.tipo = 'AE' AND cc.codigo = grupo.concepent
            WHERE
                grupo.codigo !=''
                $filtroCodigo
                $filtroNombre
        ";
        $totalRegistros = $this->select($sqlTotal)["total"];
        $totalPaginas = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros / $limitePagina) : 0);
        $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;

        $paginaInicial = max(1, $paginaActual - floor(CANT_BTNS / 2));
        if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
            $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
        }
        $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas + 1);

        return ["data" => $rowGrupo, "start_page" => $paginaActual, "limit_page" => $limitePaginas, "total_pages" => $totalPaginas];
    }

    public function getGrupoInventarioByCodigo(int $codigo)
    {
        $sqlGrupo = "
            SELECT
                grupo.codigo,
                grupo.nombre,
                grupo.concepent AS codigo_concepto,
                cc.nombre AS nombre_concepto,
                grupo.estado
            FROM
                almgrupoinv AS grupo
            INNER JOIN
                conceptoscontables AS cc ON cc.modulo = 5 AND cc.tipo = 'AE' AND cc.codigo = grupo.concepent
            WHERE
                grupo.codigo = $codigo
        ";
        $rowGrupo = $this->select($sqlGrupo);
        return $rowGrupo;
    }

    public function updateGrupoInventario(array $formGrupo)
    {
        $this->codigo = $formGrupo['codigo'];
        $this->nombre = replaceChar(strClean($formGrupo['nombre']));
        $this->conceptoContable = (int) $formGrupo['concepto_contable']['codigo'];

        try {
            $this->beginTransaction();

            $sqlGrupoInventario = "UPDATE almgrupoinv  SET nombre = ?, concepent = ? WHERE codigo = $this->codigo";
            $requestId = $this->insert($sqlGrupoInventario, [
               $this->nombre,
               $this->conceptoContable
            ]);

            $this->commit();
            return ["status" => true, "msg" => "Grupo de inventario actualizado con exito!"];
        } catch (Exception $e) {
            $this->rollBack();
            return ["status" => false, "msg" => $e->getMessage(), "errores" => []];
        }
    }

    public function updateCambioEstado(int $codigo, string $estado)
    {
        $this->codigo = $codigo;
        $this->estado = $estado;

        try {
            $this->beginTransaction();

            $sqlGrupoInventario = "UPDATE almgrupoinv  SET estado = ? WHERE codigo = $this->codigo";
            $requestId = $this->insert($sqlGrupoInventario, [
               $this->estado
            ]);

            $this->commit();
            return ["status" => true, "msg" => "Cambio de estado realizado con exito!"];
        } catch (Exception $e) {
            $this->rollBack();
            return ["status" => false, "msg" => $e->getMessage(), "errores" => []];
        }
    }
}
