<?php

class SeleccionCuentasIngresosModel extends Mysql {
    private $versionCatalogoIngresos;

    function __construct(){
        parent::__construct();
        $this->versionCatalogoIngresos = ultimaVersionCatalogoIngresos();
    }

    public function getCuentasIngresos(string $codigoDependencia, $filtroBusqueda) {
        if(!empty($filtroBusqueda)) $filtro = " AND (CONCAT(id, ' ', nombre, ' ', id_cc) LIKE '%$filtroBusqueda%')";

        $sql = "
            SELECT 
                CASE WHEN codigo_auxiliar IS NULL OR codigo_auxiliar = '' THEN codigo ELSE CONCAT(codigo, '-', codigo_auxiliar) END AS rubro, 
                CASE WHEN codigo_auxiliar IS NULL OR codigo_auxiliar = '' THEN nombre ELSE CONCAT(nombre, ' - ', nombre_auxiliar) END AS nombre, 
                tipo, 
                nivel, 
                codigo_auxiliar, 
                nombre_auxiliar,
                dependencia
            FROM 
                cuentasingresosccpet
            WHERE 
                version = $this->versionCatalogoIngresos
                AND (
                    codigo_auxiliar IS NULL 
                    OR dependencia = '$codigoDependencia'
                )
                $filtro
            ORDER BY 
                rubro ASC
        ";
        $row = $this->select_all($sql);
        
        foreach ($row as $key => $cuenta) {
            $requestExisteCuentaSeleccionada = $this->getExisteCuentaSeleccionada($cuenta['rubro']);
            
            if ($requestExisteCuentaSeleccionada == 0) {
                $row[$key]['checkCuenta'] = false;
            } else {
                $row[$key]['checkCuenta'] = true;
            }
        }

        return $row;
    }

    public function getExisteCuentaSeleccionada($rubro) {
        $sql = "
            SELECT
                COUNT(*) AS total_row
            FROM
                cuentasingresosccpetseleccionadas
            WHERE
                codigo = '$rubro'
        ";
        return $this->select($sql)['total_row'];
    }

    public function getCuentasIngresosAuxiliaresByRubro($rubro, $codigoDependencia) {
        $sql = "
            SELECT
                CASE WHEN codigo_auxiliar IS NULL OR codigo_auxiliar = '' THEN codigo ELSE CONCAT(codigo, '-', codigo_auxiliar) END AS rubro, 
                CASE WHEN codigo_auxiliar IS NULL OR codigo_auxiliar = '' THEN nombre ELSE CONCAT(nombre, ' - ', nombre_auxiliar) END AS nombre 
            FROM
                cuentasingresosccpet
            WHERE
                codigo = '$rubro'
                AND codigo_auxiliar != ''
                AND dependencia = '$codigoDependencia'
        ";
        $row = $this->select_all($sql);
        return $row;
    }
}