<?php
/**
 * RETIRED: Catálogo de cuentas NICSP (Buscar, Crear and Ver) runs on
 * Modules\Contabilidad\CatalogoCuentas; nothing calls these methods. The
 * Controllers base still instantiates the model while the file exists.
 */
class CatalogoCuentasModel extends Mysql
{
    public function __construct()
    {
        parent::__construct();
    }

    public function existeCuenta($cuenta)
    {
        $sql = "SELECT COUNT(*) AS total FROM cuentasnicsp WHERE cuenta = '$cuenta'";
        $total = $this->select($sql)['total'];
        return $total;
    }

    public function getNivelesCuentas()
    {
        $sql = "SELECT Id_nivel, digitos, posiciones FROM nivelesctasing WHERE estado = 'S'";
        $row = $this->select_all($sql);
        return $row;
    }

    public function insertCuentaContable(array $datos)
    {
        $sql = "INSERT INTO cuentasnicsp (cuenta, nombre, naturaleza, centrocosto, tercero, tipo, estado) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $values = [
            $datos['cuenta'],       //cuenta
            $datos['descripcion'],  //nombre
            $datos['naturaleza'],   //naturaleza
            'S',                    //centrocosto
            'S',                    //tercero
            $datos['tipo'],         //tipo
            'S'                     //estado
        ];

        $this->insert($sql, $values);
        return true;
    }

    /**
     * RETIRED: Catálogo de cuentas › Buscar uses Modules\Contabilidad\CatalogoCuentas\ChartOfAccountsRepository::natures() instead.
     */
    public function getNaturalezas()
    {
        $sql = "SELECT DISTINCT naturaleza FROM cuentasnicsp";
        $row = $this->select_all($sql);
        return $row;
    }

    /**
     * RETIRED: Catálogo de cuentas › Buscar uses Modules\Contabilidad\CatalogoCuentas\ChartOfAccountsRepository::statuses() instead.
     */
    public function getEstados()
    {
        $sql = "SELECT DISTINCT estado FROM cuentasnicsp";
        $row = $this->select_all($sql);

        foreach ($row as $key => $value) {
            $row[$key]['nombre'] = ($value['estado'] == 'S') ? 'Activo' : 'Inactivo';
        }
        return $row;
    }

    /**
     * RETIRED: Catálogo de cuentas › Buscar uses Modules\Contabilidad\CatalogoCuentas\ChartOfAccountsRepository::search(), which gives the same rows without the quadratic self-join instead.
     */
    public function getAllCuentas($cuenta, $descripcion, $naturaleza, $estado, $tipoCatalogo, $limitePagina, $paginaActual)
    {
        $limit = $inicio = $searchCuenta = $searchDescripcion = $searchNaturaleza = $searchEstado = "";

        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "";
        }

        if (!empty($cuenta)) {
            $searchCuenta = "AND tabla.cuenta LIKE '%$cuenta%'";
        }

        if (!empty($descripcion)) {
            $searchDescripcion = "AND tabla.nombre LIKE '%$descripcion%'";
        }

        if (!empty($naturaleza)) {
            $searchNaturaleza = "AND tabla.naturaleza = '$naturaleza'";
        }

        if (!empty($estado)) {
            $searchEstado = "AND tabla.estado = '$estado'";
        }

        if ($tipoCatalogo == '1') {
            $sql = "SELECT cuenta, nombre, naturaleza, tipo, estado
                FROM (
                    -- Cuentas de tipo Mayor que tienen hijas Auxiliar
                    SELECT DISTINCT cn1.cuenta, cn1.nombre, cn1.naturaleza, cn1.tipo, cn1.estado
                    FROM cuentasnicsp AS cn1
                    JOIN cuentasnicsp AS cn2 ON cn2.tipo = 'Auxiliar' AND cn2.cuenta LIKE CONCAT(cn1.cuenta, '%')
                    WHERE cn1.tipo = 'Mayor'
                    UNION ALL
                    -- Todas las cuentas Auxiliar directamente
                    SELECT cuenta, nombre, naturaleza, tipo, estado
                    FROM cuentasnicsp
                    WHERE tipo = 'Auxiliar'
                ) AS tabla WHERE tabla.cuenta != '' $searchCuenta $searchDescripcion $searchNaturaleza $searchEstado
                ORDER BY cuenta $limit";

            $sqlTotal = "SELECT COUNT(*) AS total
                FROM (
                    -- Cuentas de tipo Mayor que tienen hijas Auxiliar
                    SELECT DISTINCT cn1.cuenta, cn1.nombre, cn1.naturaleza, cn1.centrocosto, cn1.tercero, cn1.tipo, cn1.estado
                    FROM cuentasnicsp AS cn1
                    JOIN cuentasnicsp AS cn2 ON cn2.tipo = 'Auxiliar' AND cn2.cuenta LIKE CONCAT(cn1.cuenta, '%')
                    WHERE cn1.tipo = 'Mayor'
                    UNION ALL
                    -- Todas las cuentas Auxiliar directamente
                    SELECT cuenta, nombre, naturaleza, centrocosto, tercero, tipo, estado
                    FROM cuentasnicsp
                    WHERE tipo = 'Auxiliar'
                ) AS tabla WHERE tabla.cuenta != '' $searchCuenta $searchDescripcion $searchNaturaleza $searchEstado";
        } else {
            $sql = "
                    SELECT
                        tabla.cuenta, tabla.nombre, tabla.naturaleza, tabla.tipo, tabla.estado
                    FROM
                        cuentasnicsp as tabla
                    WHERE
                        tabla.cuenta != '' $searchCuenta $searchDescripcion $searchNaturaleza $searchEstado
                    ORDER BY
                        tabla.cuenta ASC
                ";

            $sqlTotal = "
                    SELECT
                        COUNT(*) AS total
                    FROM
                        cuentasnicsp as tabla
                    WHERE
                        tabla.cuenta != '' $searchCuenta $searchDescripcion $searchNaturaleza $searchEstado
                ";
        }


        $row = $this->select_all($sql);
        $totalRegistros = $this->select($sqlTotal)["total"];
        $totalPages = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros / $limitePagina) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;

        return ["data" => $row, "total" => $totalPages];
    }

    /**
     * RETIRED: Catálogo de cuentas › Buscar uses Modules\Contabilidad\CatalogoCuentas\ChartOfAccountsRepository::deactivate() instead.
     */
    public function cambiarEstado($cuenta)
    {
        $sql = "UPDATE cuentasnicsp SET estado = ? WHERE cuenta = $cuenta";
        $request = $this->update($sql, ['N']);
        return $request;
    }

    /**
     * RETIRED: Catálogo de cuentas › Buscar uses Modules\Contabilidad\CatalogoCuentas\ChartOfAccountsRepository::delete() instead.
     */
    public function eliminarCuenta($cuenta)
    {
        $sql = "SELECT COUNT(*) AS total FROM comprobante_det WHERE cuenta = '$cuenta'";
        $totalComprobanteDet = (int) $this->select($sql)['total'];

        $sql = "SELECT COUNT(*) AS total FROM conceptoscontables_det WHERE cuenta = '$cuenta'";
        $totalConceptosContables = (int) $this->select($sql)['total'];

        if ($totalComprobanteDet == 0 && $totalConceptosContables == 0) {
            $sqlDelete = "DELETE FROM cuentasnicsp WHERE cuenta = '$cuenta'";
            $this->delete($sqlDelete);
            return true;
        } else {
            return false;
        }
    }

    public function getViewCuentaContable($cuenta)
    {
        $sql = "SELECT nombre, naturaleza, tipo FROM cuentasnicsp WHERE cuenta = '$cuenta'";
        $row = $this->select($sql);
        return $row;
    }

    public function updateCuentaContable(array $datos)
    {
        $sql = "UPDATE cuentasnicsp SET nombre = ?, naturaleza = ? WHERE cuenta = $datos[cuenta]";
        $values = [
            $datos['descripcion'],  //nombre
            $datos['naturaleza']    //naturaleza
        ];
        $this->update($sql, $values);
        return true;
    }
}
